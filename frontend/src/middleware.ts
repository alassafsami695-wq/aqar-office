import { NextRequest, NextResponse } from "next/server";

export function middleware(req: NextRequest) {
  const headers = new Headers(req.headers);
  headers.delete("x-store-prefix");
  headers.delete("x-store-demo");
  const main = process.env.PLATFORM_DOMAIN;
  const host = headers.get("host")?.split(":")[0].toLowerCase();
  const url = new URL(req.url);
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
