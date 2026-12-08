/**
 * Client IP for rate limiting and audit logs.
 *
 * On Render the site sits behind Cloudflare, which overwrites `CF-Connecting-IP` with the real
 * visitor address (requests that try to set it are rejected at the edge). `X-Forwarded-For` keeps
 * whatever the visitor sent at the front, so its first entry must never be trusted.
 * Fallback: the entry Render's edge appended (second from the right).
 * Override with CLIENT_IP_HEADER if the hosting changes.
 */
export function clientIpFromHeaders(h: Headers): string {
  const trusted = h.get(process.env.CLIENT_IP_HEADER || "cf-connecting-ip")?.trim();
  if (trusted) return trusted;
  const chain = (h.get("x-forwarded-for") ?? "").split(",").map((s) => s.trim()).filter(Boolean);
  if (chain.length >= 2) return chain[chain.length - 2]!;
  return chain[0] ?? "unknown";
}
