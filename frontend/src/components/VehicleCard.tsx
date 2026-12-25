"use client";

import { CatalogCard } from "./CatalogCard";
import Link from "@/components/StoreLink";
import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import {
  MapPin,
  Gauge,
  CalendarDays,
  Settings2,
  Fuel,
  Camera,
  ArrowLeft,
  ImageOff,
  Star,
  Sparkles,
  Banknote,
  BadgeCheck,
} from "lucide-react";
import type { Settings, VehicleCardData } from "@/lib/types";
import { formatInt, vehicleWhatsAppHref, cn } from "@/lib/utils";
import { WhatsAppIcon } from "./icons";

/** بطاقة عرض سيارة للبيع (جديد/مستعمل — كاش فقط) */
export function VehicleCard({
  vehicle: v,
  settings,
  className,
}: {
  vehicle: VehicleCardData;
  settings: Settings;
  className?: string;
}) {
  const ref = useRef<HTMLElement>(null);
  const [reveal, setReveal] = useState<"ssr" | "pending" | "shown" | "done">("ssr");

  useEffect(() => {
    const el = ref.current;
    if (!el) return;

    const rect = el.getBoundingClientRect();
    const inView = rect.top < window.innerHeight + 40 && rect.bottom > -40;
    if (inView) return;

    setReveal("pending");
    const obs = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setReveal("shown");
          obs.disconnect();
        }
      },
      { threshold: 0.12, rootMargin: "0px 0px -30px 0px" },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  const href = `/car/${v.code}`;
  const cover = v.cover?.thumb || v.cover?.large;
  const location = [v.area?.name_ar, v.governorate?.name_ar].filter(Boolean).join("، ");
  const hidden = v.price_hidden || !v.price_formatted;
  const isNew = v.condition === "new";

  const specs = [
    v.year ? { icon: CalendarDays, text: String(v.year) } : null,
    v.mileage !== null ? { icon: Gauge, text: v.mileage === 0 ? "0 كم" : `${formatInt(v.mileage)} كم` } : null,
    v.transmission_label ? { icon: Settings2, text: v.transmission_label } : null,
    v.fuel_type_label ? { icon: Fuel, text: v.fuel_type_label } : null,
  ].filter(Boolean) as { icon: typeof MapPin; text: string }[];

  if(settings.design==="luxury"||settings.design==="modern") return <CatalogCard
    design={settings.design} href={href} cover={cover} title={v.title}
    status={v.is_sold?"مباعة":v.status==="reserved"?"محجوزة":v.listing_type==="rent"?"للإيجار":v.condition_label||"للبيع"} location={location}
    price={hidden?"السعر عند التواصل":v.price_formatted||""}
    facts={specs.map(spec=>spec.text)}
    contact={settings.whatsapp_number?vehicleWhatsAppHref(settings,v,hidden?"price":"inquiry"):""}/>;
  return (
    <article
      ref={ref}
      onAnimationEnd={() => {
        if (reveal === "shown") setReveal("done");
      }}
      className={cn(
        "group card flex flex-col overflow-hidden transition-all duration-300 ease-out hover:-translate-y-2.5 hover:scale-[1.02] hover:shadow-[0_24px_60px_-18px_rgba(11,93,78,0.28)] hover:border-brand/25",
        reveal === "pending" && "card-reveal-pending",
        reveal === "shown" && "card-pop-in",
        className,
      )}
    >
      {/* الصورة */}
      <div className="relative aspect-[4/3] overflow-hidden bg-brand-tint">
        <Link href={href} aria-label={v.title} className="absolute inset-0 block">
          {cover ? (
            <Image
              src={cover}
              alt={v.title}
              fill
              sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
              className="object-cover transition-transform duration-500 group-hover:scale-[1.06]"
            />
          ) : (
            <span className="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-soft to-brand-tint text-brand-muted">
              <ImageOff className="size-10" />
            </span>
          )}
          <span className="absolute inset-0 bg-gradient-to-t from-ink/55 via-transparent to-ink/10" />
        </Link>

        {/* الشارات أعلى اليمين */}
        <div className="pointer-events-none absolute right-3 top-3 flex flex-wrap gap-1.5">
          <span className={cn("chip text-white shadow-sm", isNew ? "bg-brand" : "bg-accent")}>
            {v.condition_label || (isNew ? "جديد" : "مستعمل")}
          </span>
          {v.is_featured && (
            <span className="chip bg-white/95 text-accent-dark shadow-sm">
              <Star className="size-3 fill-current" />
              مميزة
            </span>
          )}
          {v.status === "reserved" && !v.is_sold && (
            <span className="chip bg-amber-500 text-white shadow-sm">محجوزة</span>
          )}
          {v.is_sold && <span className="chip bg-ink/85 text-white shadow-sm">مباعة</span>}
        </div>

        {/* معلومات أسفل الصورة */}
        <div className="pointer-events-none absolute inset-x-3 bottom-3 flex items-end justify-between">
          {v.body_type_label ? (
            <span className="chip bg-white/95 text-brand-dark shadow-sm">{v.body_type_label}</span>
          ) : (
            <span />
          )}
          {v.images_count > 1 && (
            <span className="chip bg-ink/70 text-white backdrop-blur-sm">
              <Camera className="size-3" />
              {v.images_count} صور
            </span>
          )}
        </div>
      </div>

      {/* المحتوى */}
      <div className="flex flex-1 flex-col p-4">
        <div className="flex items-center justify-between gap-2 text-xs">
          <span className="truncate font-bold text-brand">
            {[v.brand?.name_ar, v.vehicle_model?.name_ar].filter(Boolean).join(" ") || "سيارة"}
          </span>
          <span className="shrink-0 font-mono text-[11px] tracking-wide text-ink/45" dir="ltr">
            {v.code}
          </span>
        </div>

        <Link href={href}>
          <h3 className="mt-1.5 line-clamp-2 text-[15.5px] font-extrabold leading-[1.7] text-ink transition-colors group-hover:text-brand">
            {v.title}
          </h3>
        </Link>

        {location && (
          <p className="mt-1.5 flex items-center gap-1 text-[12.5px] text-ink/55">
            <MapPin className="size-3.5 shrink-0 text-accent" />
            <span className="truncate">{location}</span>
          </p>
        )}

        {specs.length > 0 && (
          <div className="mt-3 flex flex-wrap items-center gap-x-3.5 gap-y-1.5 border-t border-dashed border-line pt-3 text-[12.5px] font-semibold text-ink/70">
            {specs.map(({ icon: Icon, text }) => (
              <span key={text} className="inline-flex items-center gap-1.5">
                <Icon className="size-3.5 text-ink/40" />
                {text}
              </span>
            ))}
          </div>
        )}

        {/* السعر */}
        <div className="mt-auto flex items-end justify-between gap-2 pt-4">
          {hidden ? (
            <div className="min-w-0">
              <div className="flex items-center gap-1 text-[15px] font-extrabold text-accent-dark">
                <Sparkles className="size-4" />
                السعر عند التواصل
              </div>
              <p className="mt-0.5 text-[11.5px] text-ink/50">تواصل عبر واتساب لمعرفة السعر</p>
            </div>
          ) : (
            <div className="min-w-0">
              <div className="truncate text-[17px] font-extrabold text-brand-dark">{v.price_formatted}</div>
              <p className="mt-0.5 flex flex-wrap items-center gap-x-2 text-[11.5px] text-ink/50">
                <span className="inline-flex items-center gap-1 font-bold text-emerald-700">
                  <Banknote className="size-3.5" />
                  {v.listing_type === "rent" ? "للإيجار" : "الدفع كاش"}
                </span>
                {v.negotiable && <span className="font-bold text-accent-dark">قابل للتفاوض</span>}
              </p>
            </div>
          )}

          <a
            href={vehicleWhatsAppHref(settings, v, hidden ? "price" : "inquiry")}
            target="_blank"
            rel="noopener noreferrer"
            aria-label={hidden ? "تواصل عبر واتساب لمعرفة السعر" : "استفسر عبر واتساب"}
            title={hidden ? "تواصل عبر واتساب لمعرفة السعر" : "استفسر عبر واتساب"}
            className="grid size-10 shrink-0 place-items-center rounded-xl bg-[#25D366]/12 text-[#188c49] transition-all hover:bg-[#25D366] hover:text-white"
          >
            <WhatsAppIcon className="size-5" />
          </a>
        </div>
      </div>

      {/* التذييل */}
      <div className="flex items-center justify-between border-t border-line/70 bg-sand/50 px-4 py-2.5">
        <span className="inline-flex items-center gap-1.5 text-[11.5px] font-bold text-ink/50">
          <BadgeCheck className="size-4 text-brand" />
          {v.listing_type === "rent" ? "للإيجار" : "كاش فقط — بدون أقساط"}
        </span>
        <Link href={href} className="link-arrow text-[13px]">
          التفاصيل
          <ArrowLeft className="size-4" />
        </Link>
      </div>
    </article>
  );
}
