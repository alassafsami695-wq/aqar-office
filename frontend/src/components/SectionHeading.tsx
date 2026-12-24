import Link from "@/components/StoreLink";
import type { ReactNode } from "react";
import { ArrowLeft } from "lucide-react";

export function SectionHeading({
  eyebrow,
  title,
  description,
  href,
  linkLabel = "عرض الكل",
  align = "start",
  light = false,
}: {
  eyebrow?: string;
  title: string;
  description?: string;
  href?: string;
  linkLabel?: string;
  align?: "start" | "center";
  light?: boolean;
}) {
  return (
    <div
      className={
        align === "center"
          ? "mx-auto mb-10 max-w-2xl text-center"
          : "mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
      }
    >
      <div className={align === "center" ? "" : "max-w-2xl"}>
        {eyebrow && <span className={`eyebrow ${align === "center" ? "justify-center" : ""}`}>{eyebrow}</span>}
        <h2 className={`mt-2 text-2xl font-extrabold leading-snug sm:text-[32px] ${light ? "text-white" : "text-ink"}`}>
          {title}
        </h2>
        {description && (
          <p className={`mt-3 text-[15px] leading-8 ${light ? "text-white/70" : "text-ink/60"}`}>{description}</p>
        )}
      </div>
      {href && align !== "center" && (
        <Link href={href} className={`link-arrow shrink-0 ${light ? "!text-accent hover:!text-white" : ""}`}>
          {linkLabel}
          <ArrowLeft className="size-4" />
        </Link>
      )}
      {href && align === "center" && (
        <div className="mt-6">
          <Link href={href} className="btn btn-outline">
            {linkLabel}
            <ArrowLeft className="size-4" />
          </Link>
        </div>
      )}
    </div>
  );
}

/** فاصل زخرفي صغير */
export function WaveDivider({ className = "" }: { className?: string }) {
  return (
    <div className={`h-1 w-16 rounded-full bg-gradient-to-l from-accent to-brand ${className}`} aria-hidden="true" />
  );
}

/** حالة فارغة أنيقة */
export function EmptyState({
  icon,
  title,
  description,
  action,
}: {
  icon: ReactNode;
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="card flex flex-col items-center justify-center px-6 py-14 text-center">
      <div className="grid size-16 place-items-center rounded-2xl bg-brand-soft text-brand">{icon}</div>
      <h3 className="mt-4 text-lg font-extrabold text-ink">{title}</h3>
      {description && <p className="mt-2 max-w-md text-sm leading-7 text-ink/60">{description}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  );
}
