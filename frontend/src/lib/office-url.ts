import { storefront } from "./agency";
import { headers } from "next/headers";
import { adminUrl } from "./api";

// Keep the session cookie on the same hostname across local frontend and PHP ports.
export async function officeAdminUrl() {
  if (process.env.PLATFORM_SHARED_MYSQL === "true") return (await storefront()).prefix + "/admin";
  const base = adminUrl();
  if (base.startsWith("/")) return base;
  const url = new URL(base);
  const host = (await headers()).get("host")?.split(":")[0];
  const local = ["localhost", "127.0.0.1"];
  if (host && local.includes(host) && local.includes(url.hostname)) url.hostname = host;
  return url.toString().replace(/\/+$/, "");
}
