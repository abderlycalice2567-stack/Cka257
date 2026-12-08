// TEMPORARY: shows which client-IP headers the hosting proxy forwards. Remove after checking.
const TOKEN = "3ll90dvwT267VON6vk0_J4MT";
const KEYS = ["x-forwarded-for", "x-real-ip", "cf-connecting-ip", "true-client-ip", "x-forwarded-proto", "x-forwarded-host", "content-length", "transfer-encoding"];
function echo(req: Request) {
  if (new URL(req.url).searchParams.get("t") !== TOKEN) return new Response("Not found", { status: 404 });
  return Response.json(Object.fromEntries(KEYS.map((k) => [k, req.headers.get(k)])), { headers: { "Cache-Control": "no-store" } });
}
export const GET = echo;
export const POST = echo;
