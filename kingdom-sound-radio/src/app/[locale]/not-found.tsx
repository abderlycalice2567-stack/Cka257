import Link from "next/link";
import { headers } from "next/headers";
import { getDictionary } from "@/lib/i18n";
import { defaultLocale, isLocale } from "@/lib/i18n/config";

export default async function NotFound() {
  // not-found pages receive no route params; the proxy passes the request path.
  const seg = ((await headers()).get("x-pathname") ?? "").split("/")[1];
  const locale = isLocale(seg) ? seg : defaultLocale;
  const t = getDictionary(locale);
  return (
    <div className="container flex min-h-[50vh] flex-col items-center justify-center py-20 text-center">
      <p className="eyebrow">404</p>
      <h1 className="mt-3 text-3xl font-bold">{t.common.notFound}</h1>
      <Link href={`/${locale}`} className="btn-gold mt-8">The Kingdom Sound Radio</Link>
    </div>
  );
}
