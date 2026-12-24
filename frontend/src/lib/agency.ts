import { headers } from "next/headers";
import { siteUrl } from "./utils";

export async function storefront() {
  if (!process.env.PLATFORM_DOMAIN) return {demo:"",prefix:""};
  const request = await headers();
  if (request.get("host")?.split(":")[0].toLowerCase() !== process.env.PLATFORM_DOMAIN) return {demo:"",prefix:""};
  const demo = request.get("x-store-demo") || "";
  const prefix = request.get("x-store-prefix") || "";
  return {demo,prefix:demo && demo!=="platform" ? "/preview/"+demo : prefix};
}

export async function agencyHeaders(): Promise<Record<string, string>> {
  const key = process.env.PLATFORM_PROXY_KEY;
  if (!key) return {};
  const host = (await headers()).get("host")?.split(":")[0].toLowerCase();
  if (!host || !/^[a-z0-9.-]+$/.test(host)) throw new Error("Invalid agency host");
  const {prefix,demo}=await storefront();
  if(demo) return {};
  return { "X-Agency": host+prefix, "X-Platform-Key": key };
}

export async function agencyUrl() {
  const {demo,prefix}=await storefront();
  if(demo) return "https://"+process.env.PLATFORM_DOMAIN+prefix;
  const host = (await agencyHeaders())["X-Agency"];
  return host ? "https://" + host : siteUrl();
}
