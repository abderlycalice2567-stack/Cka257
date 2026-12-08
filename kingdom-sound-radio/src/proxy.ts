import { NextResponse, type NextRequest } from "next/server";
import { buildCsp } from "@/lib/csp";
import { isLocale, negotiateLocale } from "@/lib/i18n/config";
import { isStaffSessionToken } from "@/lib/auth/staff-gate";

/** Public forms are tiny; only signed-in staff in the admin may send large bodies (audio/image uploads). */
const MAX_PUBLIC_BODY = 1_000_000;

const LOCALE_FREE = /^\/(admin|api|feeds|media|sw\.js|manifest\.webmanifest|robots\.txt|sitemap\.xml|icon|apple-icon|favicon)/;

export async function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;

  // Reject oversized bodies before Next reads them (the server-action limit is 100 MB for admin uploads).
  if (request.method !== "GET" && request.method !== "HEAD") {
    const declared = request.headers.get("content-length");
    const big = declared === null ? request.headers.has("transfer-encoding") : Number(declared) > MAX_PUBLIC_BODY;
    if (big && !(pathname.startsWith("/admin") && (await isStaffSessionToken(request.cookies.get("ksr_session")?.value)))) {
      return new NextResponse("Payload too large", { status: 413 });
    }
  }

  // Locale routing: "/" and any un-prefixed public path get a language prefix.
  const first = pathname.split("/")[1];
  if (!LOCALE_FREE.test(pathname) && !isLocale(first)) {
    const cookieLocale = request.cookies.get("ksr_locale")?.value;
    const locale = isLocale(cookieLocale) ? cookieLocale : negotiateLocale(request.headers.get("accept-language"));
    const url = request.nextUrl.clone();
    url.pathname = `/${locale}${pathname === "/" ? "" : pathname}`;
    url.search = search;
    return NextResponse.redirect(url);
  }

  const nonce = btoa(crypto.randomUUID());
  const csp = buildCsp(nonce, { dev: process.env.NODE_ENV !== "production" });

  const requestHeaders = new Headers(request.headers);
  requestHeaders.set("x-nonce", nonce);
  requestHeaders.set("content-security-policy", csp);
  requestHeaders.set("x-pathname", pathname);

  const response = NextResponse.next({ request: { headers: requestHeaders } });
  response.headers.set("Content-Security-Policy", csp);
  if (process.env.NODE_ENV === "production") {
    response.headers.set("Strict-Transport-Security", "max-age=31536000; includeSubDomains");
  }
  if (process.env.ALLOW_INDEXING !== "true" || pathname.startsWith("/admin") || pathname.startsWith("/api")) {
    response.headers.set("X-Robots-Tag", "noindex, nofollow");
  }
  if (pathname.startsWith("/admin") || pathname.includes("/account")) {
    response.headers.set("Cache-Control", "private, no-store");
  }
  return response;
}

export const config = {
  matcher: [
    {
      source: "/((?!_next/static|_next/image|.*\\.(?:png|jpg|svg|ico|webp|mp3|woff2)$).*)",
      missing: [
        { type: "header", key: "next-router-prefetch" },
        { type: "header", key: "purpose", value: "prefetch" },
      ],
    },
  ],
};
