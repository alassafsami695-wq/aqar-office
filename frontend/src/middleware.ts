import { NextRequest, NextResponse } from "next/server";

export function middleware(req: NextRequest) {
  const headers = new Headers(req.headers);
  headers.delete("x-store-prefix");
  headers.delete("x-store-demo");
  headers.delete("x-agency");
  headers.delete("x-platform-key");
  headers.delete("x-panel-route");
  const main = process.env.PLATFORM_DOMAIN;
  const host = headers.get("host")?.split(":")[0].toLowerCase();
  const url = new URL(req.url);
  // The local installation runs the platform panel on its own Laravel host.
  // Never redirect a configured tenant or forward credentials across origins.
  const localPanel = process.env.LOCAL_SUPER_ADMIN_URL;
  if (!main && !process.env.PLATFORM_PROXY_KEY && localPanel &&
      (host === "localhost" || host === "127.0.0.1" || headers.get("host")?.startsWith("[::1]")) &&
      (req.method === "GET" || req.method === "HEAD") &&
      ["/", "/dashboard", "/super"].includes(url.pathname)) {
    const response = NextResponse.redirect(new URL(localPanel), 307);
    response.headers.set("Cache-Control", "private, no-store");
    return response;
  }
  if (main && process.env.PLATFORM_SHARED_MYSQL === "true") {
    if (!process.env.PLATFORM_PROXY_KEY) return new NextResponse(null, { status: 503 });
    const deny = () => new NextResponse(null, { status: 404 });
    const forward = (path: string) => {
      url.pathname = "/gateway/" + path;
      return NextResponse.rewrite(url, { request: { headers } });
    };
    let route = url.pathname.slice(1);
    if (host === main) {
      if (["", "dashboard", "super"].includes(route)) {
        headers.set("x-panel-route", route || "root");
        return forward("super");
      }
      if (/^platform\/[a-zA-Z0-9._-]+\.(css|js|webp)$/.test(route)) return forward(route);
      const [slug, ...rest] = route.split("/");
      if (slug === "preview" && ["classic", "luxury", "modern"].includes(rest[0])) {
        headers.set("x-store-demo", rest.shift()!);
      } else {
        if (!/^[a-z0-9](?:[a-z0-9-]{0,52}[a-z0-9])?$/.test(slug) ||
            ["preview","platform","dashboard","gateway","bridge","super","login","office","admin","api","storage","office-api"].includes(slug)) return deny();
        headers.set("x-store-prefix", "/" + slug);
      }
      route = rest.join("/");
    }
    if (/^(gateway|bridge|super|dashboard|platform)(\/|$)/.test(route)) return deny();
    if (/^(office-api|admin|livewire|support-login|api\/v1|storage|css|js|fonts)(\/|$)/.test(route)) {
      if (headers.has("x-store-demo")) return deny();
      return forward(route);
    }
    if (host !== main) return NextResponse.next({ request: { headers } });
    if (headers.has("x-store-demo") && /^(office|login)(\/|$)/.test(route)) return deny();
    url.pathname = "/" + route;
    return NextResponse.rewrite(url, { request: { headers } });
  }
  if (main && host === main) {
    const [,slug,...rest] = url.pathname.split("/");
    if (slug === "preview" && ["classic","luxury","modern"].includes(rest[0])) {
      headers.set("x-store-demo",rest.shift()!);
    } else if (slug && !["robots.txt","sitemap.xml"].includes(slug)) {
      if (!/^[a-z0-9][a-z0-9-]{0,53}$/.test(slug)) return new NextResponse(null,{status:404});
      if (!process.env.PLATFORM_PROXY_KEY) return new NextResponse(null,{status:503});
      headers.set("x-store-prefix","/"+slug);
    } else {
      headers.set("x-store-demo","platform");
      return NextResponse.next({request:{headers}});
    }
    const route = rest.join("/");
    if (/^(login|admin|office|office-api|bridge)(\/|$)/.test(route)) return new NextResponse(null,{status:404});
    url.pathname = (/^(api\/v1|storage)\//.test(route) ? "/bridge/" : "/") + route;
    return NextResponse.rewrite(url,{request:{headers}});
  }
  return NextResponse.next({request:{headers}});
}

export const config = { matcher: ["/((?!_next/|designs/|favicon.ico).*)"] };
