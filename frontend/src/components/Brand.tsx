import Image from "next/image";
import type { Settings } from "@/lib/types";
import { cn } from "@/lib/utils";

/**
 * شعار المكتب: يعرض الصورة المرفوعة من لوحة التحكم إن وُجدت، وإلا يعرض شعاراً متجهياً أنيقاً
 * بألوان الهوية البصرية مع اسم المكتب.
 */
export function Brand({
  settings,
  light = false,
  compact = false,
  className,
}: {
  settings: Settings;
  light?: boolean;
  compact?: boolean;
  className?: string;
}) {
  const logo = settings.office_logo;

  return (
    <span className={cn("flex items-center gap-2.5", className)}>
      {logo ? (
        <span className="relative block h-11 w-12 shrink-0 overflow-hidden rounded-xl bg-white/95 shadow-sm ring-1 ring-black/5">
          <Image src={logo} alt={settings.office_name} fill sizes="48px" className="object-contain p-1" />
        </span>
      ) : (
        <span
          className={cn(
            "relative grid size-11 shrink-0 place-items-center rounded-xl shadow-md",
            light ? "bg-white/12 ring-1 ring-white/20" : "bg-brand",
          )}
          aria-hidden="true"
        >
          <svg viewBox="0 0 32 32" className="size-7" fill="none">
            <path d="M4 27V14.5L16 5l12 9.5V27h-7.5v-7.5h-9V27H4Z" fill={light ? "#fff" : "#fff"} fillOpacity="0.95" />
            <path d="M12.5 27v-6.2h7V27" fill="var(--accent)" />
            <circle cx="16" cy="13.3" r="2.1" fill="var(--accent)" />
          </svg>
          <span className="absolute -bottom-1 -left-1 size-3.5 rounded-full bg-accent ring-2 ring-white" />
        </span>
      )}

      <span className="flex min-w-0 flex-col leading-tight">
        <span className={cn("truncate text-[15px] font-extrabold sm:text-base", light ? "text-white" : "text-ink")}>
          {settings.office_name}
        </span>
        {!compact && settings.office_tagline && (
          <span className={cn("truncate text-[11px] font-semibold", light ? "text-white/70" : "text-ink/55")}>
            {settings.office_tagline}
          </span>
        )}
      </span>
    </span>
  );
}
