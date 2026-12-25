import { NextRequest } from "next/server";
import { agencyHeaders } from "@/lib/agency";
import { API_URL } from "@/lib/api";

export const dynamic = "force-dynamic";

async function gateway(req: NextRequest, ctx: { params: Promise<{ path: string[] }> }) {
  const missing = () => new Response(null, { status: 404 });
  if (process.env.PLATFORM_SHARED_MYSQL !== "true") return missing();
  const { path } = await ctx.params;
  if (path.some(p => !p || p === "." || p === ".." || /[\\/%\x00]/.test(p))) return missing();
  const endpoint = path.map(encodeURIComponent).join("/");
  const tenant = await agencyHeaders();
  const address = tenant["X-Agency"];
  const main = address === process.env.PLATFORM_DOMAIN;
  const panel = req.headers.get("x-panel-route");
  const asset = /^(platform|css|js|fonts)\//.test(endpoint);
  if (!address || (main
    ? !(endpoint === "super" && panel) && !/^platform\/[\w.-]+\.(js|css|webp)$/.test(endpoint)
    : !/^(office-api|admin|livewire|support-login|api\/v1|storage|css|js|fonts)(\/|$)/.test(endpoint))) return missing();
  if (asset && (req.method !== "GET" || !/\.(css|js|webp|woff2?|ttf|svg)$/.test(endpoint))) return missing();
  const headers = new Headers(tenant);
  if (panel) headers.set("X-Panel-Route", panel);
  for (const key of ["accept","content-type","x-csrf-token","x-xsrf-token","x-livewire","x-requested-with","cookie"]) {
    const value = req.headers.get(key);
    if (value && !asset) headers.set(key, value);
  }
  const response = await fetch(API_URL + "/" + endpoint + req.nextUrl.search, {
    method: req.method, headers, cache: "no-store", redirect: "manual",
    body: ["GET", "HEAD"].includes(req.method) ? undefined : await req.arrayBuffer(),
  });
  const outgoing = new Headers({ "Cache-Control": "private, no-store", "X-Content-Type-Options": "nosniff" });
  for (const key of ["content-type", "content-disposition", "content-security-policy", "retry-after"]) {
    const value = response.headers.get(key);
    if (value) outgoing.set(key, value);
  }
  for (const cookie of response.headers.getSetCookie()) outgoing.append("Set-Cookie", cookie);
  const location = response.headers.get("location");
  if (location) {
    const dest = new URL(location, API_URL);
    if (![new URL(API_URL).hostname, address.split("/")[0]].includes(dest.hostname) || dest.pathname.startsWith("//")) return missing();
    outgoing.set("Location", dest.pathname + dest.search + dest.hash);
  }
  return new Response(response.body, { status: response.status, headers: outgoing });
}

export { gateway as GET, gateway as POST, gateway as PATCH, gateway as PUT, gateway as DELETE };
