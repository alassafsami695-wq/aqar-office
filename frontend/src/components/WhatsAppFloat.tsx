"use client";

import { waLink, GENERAL_MESSAGE, cn } from "@/lib/utils";
import type { Settings } from "@/lib/types";
import { useApp } from "./AppProviders";
import { WhatsAppIcon } from "./icons";

/** زر واتساب عائم ثابت أسفل الشاشة للتواصل السريع من أي صفحة */
export function WhatsAppFloat({ settings }: { settings: Settings }) {
  const { compare, ready } = useApp();
  const hasCompareBar = ready && compare.length > 0;

  return (
    <a
      href={waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings))}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="تواصل معنا عبر واتساب"
      title="تواصل معنا عبر واتساب"
      className={cn(
        "group fixed left-4 z-[850] flex items-center gap-2.5 transition-[bottom] duration-200 sm:bottom-6 sm:left-6",
        hasCompareBar ? "bottom-[4.6rem] sm:bottom-6" : "bottom-5",
      )}
    >
      <span className="relative grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-[0_14px_30px_-8px_rgb(37_211_102/0.8)] transition-transform duration-200 group-hover:scale-105">
        <span className="absolute inset-0 -z-10 animate-ping rounded-full bg-[#25D366]/40 [animation-duration:2.4s]" />
        <WhatsAppIcon className="size-7" />
      </span>
      <span className="pointer-events-none hidden translate-x-2 rounded-xl bg-ink px-3 py-2 text-xs font-bold text-white opacity-0 shadow-lg transition-all duration-200 group-hover:translate-x-0 group-hover:opacity-100 lg:block">
        استفسر الآن عبر واتساب
      </span>
    </a>
  );
}
