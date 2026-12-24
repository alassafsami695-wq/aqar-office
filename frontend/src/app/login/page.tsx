import { redirect } from "next/navigation";
import { officeAdminUrl } from "@/lib/office-url";

export default async function Login() {
  redirect((await officeAdminUrl()) + "/login?office=1");
}
