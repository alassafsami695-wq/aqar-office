"use client";

import Link from "@/components/StoreLink";
import { usePathname } from "@/components/StoreLink";
import { Scale, X } from "lucide-react";
import { MAX_COMPARE, useApp } from "./AppProviders";

/** شريط عائم يظهر أسفل الشاشة عند اختيار عقارات للمقارنة */
export function CompareBar() {
  const pathname = usePathname() || "/";
  const { compare, clearCompare, ready } = useApp();

  if (!ready || compare.length === 0 || pathname === "/compare") return null;

  return (
    <div className="fixed inset-x-0 bottom-4 z-[840] flex justify-center px-4">
      <div className="animate-toast flex items-center gap-2 rounded-2xl border border-white/10 bg-ink/95 py-2 pe-2 ps-4 text-white shadow-[0_20px_50px_-15px_rgb(0_0_0/0.6)] backdrop-blur">
        <Scale className="size-4 shrink-0 text-accent" />
        <span className="text-xs font-bold sm:text-sm">
          المقارنة <span className="text-accent">({compare.length}/{MAX_COMPARE})</span>
        </span>
        <Link href="/compare" className="btn btn-accent btn-sm mr-1">
          عرض المقارنة
        </Link>
        <button
          type="button"
          onClick={clearCompare}
          aria-label="مسح المقارنة"
          title="مسح المقارنة"
          className="grid size-8 place-items-center rounded-lg text-white/60 transition-colors hover:bg-white/10 hover:text-white"
        >
          <X className="size-4" />
        </button>
      </div>
    </div>
  );
}
