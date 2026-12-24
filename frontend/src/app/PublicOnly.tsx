"use client";

import { usePathname } from "@/components/StoreLink";
import type { ReactNode } from "react";

export default function PublicOnly({ children }: { children: ReactNode }) {
  return ["office", "login"].includes(usePathname().split("/")[1]) ? null : children;
}
