import { agencyHeaders } from "@/lib/agency";
import { API_URL } from "@/lib/api";
import { NextRequest } from "next/server";

async function proxy(req: NextRequest,{params}:{params:Promise<{path:string[]}>}) {
  const tenant = await agencyHeaders();
  const parts = (await params).path;
  const path = parts.map(encodeURIComponent).join("/");
  if (!tenant["X-Agency"]?.includes("/") || parts.some(p=>p===".." || p==="." || /[\\/]/.test(p))
    || !/^(api\/v1|storage)\//.test(path)) return new Response(null,{status:404});
  const result = await fetch(API_URL+"/"+path+req.nextUrl.search,{
    method:req.method, headers:{...tenant, "Content-Type":"application/json","Accept":"application/json"},
    body:req.method==="POST" ? await req.text() : undefined, redirect:"error",cache:"no-store"
  });
  const headers = new Headers({"Cache-Control":"private, no-store","X-Content-Type-Options":"nosniff","Content-Security-Policy":"default-src 'none'; sandbox"});
  for(const name of ["content-type","content-disposition"]) {
    const value=result.headers.get(name);
    if(value) headers.set(name,value);
  }
  return new Response(result.body,{headers,status:result.status});
}
export {proxy as GET,proxy as POST};
