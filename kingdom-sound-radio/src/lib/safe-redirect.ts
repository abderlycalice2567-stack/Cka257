const BASE = "http://local.invalid";

/**
 * Returns `next` only if it is a same-site path; otherwise `fallback`.
 * Parsing with the URL API catches tricks like "/\evil.com", "/%09/evil.com" and "/.//evil.com"
 * that string-prefix checks miss.
 */
export function safeRedirectPath(next: unknown, fallback: string): string {
  if (typeof next !== "string" || !next.startsWith("/")) return fallback;
  try {
    const u = new URL(next, BASE);
    if (u.origin !== BASE) return fallback;
    const out = u.pathname + u.search + u.hash;
    return out.startsWith("//") || out.startsWith("/\\") ? fallback : out;
  } catch {
    return fallback;
  }
}
