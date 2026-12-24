import { CatalogCard } from "./CatalogCard";
import Link from "@/components/StoreLink";
import Image from "next/image";
import {
  MapPin,
  CalendarClock,
  ArrowLeft,
  Building2,
  ImageOff,
  BadgeCheck,
} from "lucide-react";
import type { ProjectCardData, Settings } from "@/lib/types";
import { projectWhatsAppHref, cn } from "@/lib/utils";
import { WhatsAppIcon } from "./icons";

export function ProgressBar({ value, className }: { value: number; className?: string }) {
  const pct = Math.max(0, Math.min(100, value));

  return (
    <div className={cn("progress-track", className)} role="progressbar" aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100}>
      <div className="progress-bar" style={{ width: `${pct}%` }} />
    </div>
  );
}

export function ProjectCard({ project: p, settings }: { project: ProjectCardData; settings: Settings }) {
  const cover = p.cover?.thumb || p.cover?.large;
  const location = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  if(settings.design==="luxury"||settings.design==="modern") return <CatalogCard
    design={settings.design} href={"/projects/"+p.slug} cover={cover} title={p.title}
    status={p.status_label} location={location} price={p.price_from_formatted||"السعر عند التواصل"}
    facts={["إنجاز "+p.completion_percentage+"%",p.delivery_date_label||"",p.developer||"",p.installment_months?p.installment_months+" شهر تقسيط":""].filter(Boolean)}
    progress={p.completion_percentage} contact={settings.whatsapp_number?projectWhatsAppHref(settings,p):""}/>;
  const completed = p.status === "completed";

  return (
    <article className="group card flex flex-col overflow-hidden transition-all duration-300 ease-out hover:-translate-y-2.5 hover:scale-[1.02] hover:shadow-[0_24px_60px_-18px_rgba(11,93,78,0.28)] hover:border-brand/25">
      <div className="relative aspect-[16/10] overflow-hidden bg-brand-tint">
        <Link href={`/projects/${p.slug}`} aria-label={p.title} className="absolute inset-0 block">
          {cover ? (
            <Image
              src={cover}
              alt={p.title}
              fill
              sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
              className="object-cover transition-transform duration-500 group-hover:scale-[1.06]"
            />
          ) : (
            <span className="flex h-full items-center justify-center bg-gradient-to-br from-brand-soft to-brand-tint text-brand-muted">
              <Building2 className="size-12" />
            </span>
          )}
          <span className="absolute inset-0 bg-gradient-to-t from-ink/70 via-ink/10 to-transparent" />
        </Link>

        <div className="pointer-events-none absolute right-3 top-3 flex flex-wrap gap-1.5">
          <span className={cn("chip text-white shadow-sm", completed ? "bg-emerald-600" : "bg-brand")}>
            {completed ? <BadgeCheck className="size-3.5" /> : <Building2 className="size-3.5" />}
            {p.status_label}
          </span>
          {p.is_featured && <span className="chip bg-accent text-white shadow-sm">مشروع مميز</span>}
        </div>

        {/* نسبة الإنجاز فوق الصورة */}
        <div className="absolute inset-x-3 bottom-3">
          <div className="flex items-center justify-between text-[11.5px] font-bold text-white">
            <span>نسبة الإنجاز</span>
            <span dir="ltr">{p.completion_percentage}%</span>
          </div>
          <div className="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-white/25 backdrop-blur">
            <div
              className={cn("h-full rounded-full transition-all", completed ? "bg-emerald-400" : "bg-accent")}
              style={{ width: `${Math.max(4, Math.min(100, p.completion_percentage))}%` }}
            />
          </div>
        </div>
      </div>

      <div className="flex flex-1 flex-col p-4">
        <h3 className="line-clamp-1 text-[16px] font-extrabold text-ink transition-colors group-hover:text-brand">
          <Link href={`/projects/${p.slug}`}>{p.title}</Link>
        </h3>

        <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12.5px] text-ink/60">
          {location && (
            <span className="inline-flex items-center gap-1">
              <MapPin className="size-3.5 text-accent" />
              {location}
            </span>
          )}
          {p.delivery_date_label && (
            <span className="inline-flex items-center gap-1">
              <CalendarClock className="size-3.5 text-accent" />
              التسليم: {p.delivery_date_label}
            </span>
          )}
        </div>

        {p.developer && <p className="mt-2 text-[12px] text-ink/50">المطور: {p.developer}</p>}

        <div className="mt-auto flex items-end justify-between gap-2 border-t border-dashed border-line pt-3.5 mt-4">
          <div>
            <div className="text-[11px] font-semibold text-ink/50">الأسعار تبدأ من</div>
            <div className="mt-0.5 text-[16px] font-extrabold text-brand-dark">
              {p.price_from_formatted ?? "السعر عند التواصل"}
            </div>
            {p.installment_months && (
              <div className="mt-0.5 text-[11.5px] text-ink/55">تقسيط حتى {p.installment_months} شهراً</div>
            )}
          </div>
          <div className="flex items-center gap-1.5">
            <a
              href={projectWhatsAppHref(settings, p)}
              target="_blank"
              rel="noopener noreferrer"
              aria-label="استفسر عن المشروع عبر واتساب"
              title="استفسر عبر واتساب"
              className="grid size-9 place-items-center rounded-xl bg-[#25D366]/12 text-[#188c49] transition-all hover:bg-[#25D366] hover:text-white"
            >
              <WhatsAppIcon className="size-4" />
            </a>
            <Link href={`/projects/${p.slug}`} className="btn btn-primary btn-sm">
              التفاصيل
              <ArrowLeft className="size-3.5" />
            </Link>
          </div>
        </div>
      </div>
    </article>
  );
}

export { ImageOff };
