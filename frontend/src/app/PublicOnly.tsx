"use client";

import { usePathname } from "next/navigation";
import type { ReactNode } from "react";

export default function PublicOnly({ children }: { children: ReactNode }) {
  return ["office", "login"].includes(usePathname().split("/")[1]) ? null : children;
}
