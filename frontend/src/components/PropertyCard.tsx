"use client";

import Link from "@/components/StoreLink";
import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import {
  MapPin,
  Ruler,
  BedDouble,
  Bath,
  ShieldCheck,
  Camera,
  Plane,
  MessageCircle,
  ArrowLeft,
  ImageOff,
  Star,
  Sparkles,
} from "lucide-react";
import type { PropertyCardData, Settings } from "@/lib/types";
import { formatInt, propertyWhatsAppHref, cn } from "@/lib/utils";
import { FavoriteButton, CompareButton } from "./AppProviders";
import { WhatsAppIcon } from "./icons";

/** بطاقة عرض العقار — تُستخدم في الرئيسية، القوائم، المفضلة، والمشابهة */
export function PropertyCard({
  property: p,
  settings,
  className,
}: {
  property: PropertyCardData;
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
    // البطاقات الظاهرة عند تحميل الصفحة تبقى كما هي (بدون وميض)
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

  const href = `/property/${p.code}`;
  const cover = p.cover?.thumb || p.cover?.large;
  const isRent = p.listing_type === "rent";
  const location = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  const hidden = p.price_hidden || !p.price_formatted;

  if (settings.design === "luxury" || settings.design === "modern") {
    const luxury=settings.design==="luxury";
    const price=hidden?"السعر عند الطلب":p.price_formatted;
    return <article className={cn("listing-design",className)}>
      <div className="listing-photo">
        <Link href={href} aria-label={p.title}>
          {cover?<Image fill src={cover} alt={p.title} sizes="(max-width:760px) 100vw, 35vw" className="object-cover"/>:<ImageOff/>}
        </Link>
        <div><FavoriteButton id={p.id} title={p.title}/><CompareButton id={p.id} title={p.title}/></div>
        {!luxury&&<strong>{price} {p.price_period_label}</strong>}
      </div>
      <div className="listing-info">
        <small>{p.listing_type_label} / {location||p.code}</small>
        <Link href={href}><h3>{p.title}</h3></Link>
        <div>{p.area_sqm&&<span><Ruler size={16}/> {p.area_sqm} م&sup2;</span>}
          {!!p.bedrooms&&<span><BedDouble size={16}/> {p.bedrooms} غرف</span>}
          {!!p.bathrooms&&<span><Bath size={16}/> {p.bathrooms} حمام</span>}</div>
        {luxury&&<strong>{price} {p.price_period_label}</strong>}
        <footer><Link href={href}>عرض التفاصيل &larr;</Link>
        {settings.whatsapp_number&&<a href={propertyWhatsAppHref(settings,p,hidden?"price":"inquiry")} target="_blank" rel="noopener noreferrer" aria-label="واتساب"><WhatsAppIcon className="size-5"/></a>}</footer>
      </div>
    </article>;
  }

  const specs = [
    p.area_sqm !== null ? { icon: Ruler, text: `${formatInt(p.area_sqm)} م²` } : null,
    p.bedrooms ? { icon: BedDouble, text: `${p.bedrooms} غرف نوم` } : null,
    p.bathrooms ? { icon: Bath, text: `${p.bathrooms} حمام` } : null,
  ].filter(Boolean) as { icon: typeof Ruler; text: string }[];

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
        <Link href={href} aria-label={p.title} className="absolute inset-0 block">
          {cover ? (
            <Image
              src={cover}
              alt={p.title}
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
          <span
            className={cn(
              "chip text-white shadow-sm",
              isRent ? "bg-accent" : "bg-brand",
            )}
          >
            {isRent ? "للإيجار" : "للبيع"}
          </span>
          {p.is_featured && (
            <span className="chip bg-white/95 text-accent-dark shadow-sm">
              <Star className="size-3 fill-current" />
              مميز
            </span>
          )}
          {p.status === "reserved" && !p.is_sold && (
            <span className="chip bg-amber-500 text-white shadow-sm">محجوز</span>
          )}
          {p.is_sold && <span className="chip bg-ink/85 text-white shadow-sm">مباع</span>}
        </div>

        {/* أزرار المفضلة والمقارنة أعلى اليسار */}
        <div className="absolute left-3 top-3 flex flex-col gap-2">
          <FavoriteButton id={p.id} title={p.title} />
          <CompareButton id={p.id} title={p.title} />
        </div>

        {/* معلومات أسفل الصورة */}
        <div className="pointer-events-none absolute inset-x-3 bottom-3 flex items-end justify-between">
          {p.suitable_for_diaspora ? (
            <span className="chip bg-white/95 text-brand-dark shadow-sm">
              <Plane className="size-3" />
              مناسب للمغتربين
            </span>
          ) : (
            <span />
          )}
          {p.images_count > 1 && (
            <span className="chip bg-ink/70 text-white backdrop-blur-sm">
              <Camera className="size-3" />
              {p.images_count} صور
            </span>
          )}
        </div>
      </div>

      {/* المحتوى */}
      <div className="flex flex-1 flex-col p-4">
        <div className="flex items-center justify-between gap-2 text-xs">
          <span className="font-bold text-brand">{p.property_type?.name_ar || "عقار"}</span>
          <span className="font-mono text-[11px] tracking-wide text-ink/45" dir="ltr">
            {p.code}
          </span>
        </div>

        <Link href={href}>
          <h3 className="mt-1.5 line-clamp-2 text-[15.5px] font-extrabold leading-[1.7] text-ink transition-colors group-hover:text-brand">
            {p.title}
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

        {/* نوع الملكية */}
        {p.ownership_type_label && (
          <div className="mt-3 flex flex-wrap items-center gap-1.5">
            <span className="inline-flex items-center gap-1 rounded-lg bg-brand-soft px-2 py-1 text-[11.5px] font-bold text-brand-dark">
              <ShieldCheck className="size-3.5" />
              {p.ownership_type_label}
            </span>
            {p.finishing_label && (
              <span className="inline-flex items-center rounded-lg bg-sand px-2 py-1 text-[11.5px] font-semibold text-ink/65">
                {p.finishing_label}
              </span>
            )}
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
              <div className="truncate text-[17px] font-extrabold text-brand-dark">{p.price_formatted}</div>
              {p.payment_method_label && (
                <p className="mt-0.5 text-[11.5px] text-ink/50">طريقة الدفع: {p.payment_method_label}</p>
              )}
            </div>
          )}

          <a
            href={propertyWhatsAppHref(settings, p, hidden ? "price" : "inquiry")}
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
        <div className="flex items-center gap-3.5">
          <FavoriteButton id={p.id} title={p.title} variant="inline" />
          <CompareButton id={p.id} title={p.title} variant="inline" />
        </div>
        <Link href={href} className="link-arrow text-[13px]">
          التفاصيل
          <ArrowLeft className="size-4" />
        </Link>
      </div>
    </article>
  );
}

/** بطاقة مصغّرة أفقية (تُستخدم في القوائم الجانبية مثل المشابهة) */
export function PropertyMiniCard({ property: p }: { property: PropertyCardData }) {
  const cover = p.cover?.thumb || p.cover?.large;

  return (
    <Link
      href={`/property/${p.code}`}
      className="group flex items-center gap-3 rounded-2xl border border-line/70 bg-white p-2.5 transition-all hover:border-brand/40 hover:shadow-soft"
    >
      <span className="relative block size-20 shrink-0 overflow-hidden rounded-xl bg-brand-tint">
        {cover ? (
          <Image src={cover} alt={p.title} fill sizes="80px" className="object-cover transition-transform duration-300 group-hover:scale-105" />
        ) : (
          <span className="grid h-full place-items-center text-brand-muted">
            <MessageCircle className="size-5" />
          </span>
        )}
      </span>
      <span className="min-w-0 flex-1">
        <span className="block text-[11px] font-bold text-brand">{p.property_type?.name_ar}</span>
        <span className="mt-0.5 line-clamp-2 block text-[13px] font-bold leading-6 text-ink group-hover:text-brand">
          {p.title}
        </span>
        <span className="mt-1 block text-[12.5px] font-extrabold text-brand-dark">
          {p.price_hidden ? "السعر عند التواصل" : p.price_formatted}
        </span>
      </span>
    </Link>
  );
}
