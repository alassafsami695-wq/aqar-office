import { agencyHeaders } from "@/lib/agency";
import { API_URL, getSite } from "@/lib/api";
import { officeAdminUrl } from "@/lib/office-url";
import { headers } from "next/headers";
import { redirect } from "next/navigation";
import Dashboard from "./Dashboard";

export const metadata = { title: "لوحة المكتب", robots: { index: false, follow: false } };
export const dynamic = "force-dynamic";

export default async function OfficePage() {
  const cookie = (await headers()).get("cookie");
  if (!cookie) redirect("/login");
  const response = await fetch(`${API_URL}/office-api/session`, {
    headers: { ...(await agencyHeaders()), cookie, Accept: "application/json" }, cache: "no-store", redirect: "error",
  }).catch(() => null);
  const session = response?.ok ? await response.json() : null;
  if (!session?.name) redirect("/login");
  const { settings: { background_color, dark_background_color } } = await getSite();
  return <Dashboard filament={await officeAdminUrl()} session={session} colors={{ background_color, dark_background_color }} />;
}
