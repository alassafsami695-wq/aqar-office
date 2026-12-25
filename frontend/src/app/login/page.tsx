import { getSite } from "@/lib/api";
import { officeAdminUrl } from "@/lib/office-url";
import LoginForm from "./LoginForm";

export const metadata = { title: "دخول المكتب", robots: { index: false, follow: false } };
export const dynamic = "force-dynamic";

export default async function Login() {
  const { settings } = await getSite();
  return <LoginForm office={settings.office_name} admin={await officeAdminUrl()} />;
}
