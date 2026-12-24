import { agencyUrl } from "@/lib/agency";
import type { Metadata } from "next";
import type { ReactNode } from "react";
import { notFound } from "next/navigation";
import Image from "next/image";
import {
  MapPin,
  ShieldCheck,
  Ruler,
  BedDouble,
  Bath,
  Layers,
  Paintbrush,
  Compass,
  ArrowUpDown,
  Sofa,
  Zap,
  Droplets,
  Waves,
  Wallet,
  Eye,
  CalendarDays,
  PlayCircle,
  FileImage,
  Rotate3d,
  Sparkles,
  BadgeCheck,
  Plane,
  type LucideIcon,
} from "lucide-react";
import { getProperty, getSite } from "@/lib/api";
import {
  paragraphs,
  propertyWhatsAppHref,
  formatArea,
  formatFloor,
  formatInt,
  jsonLd,
  truncate,
  cn,
} from "@/lib/utils";
import { Breadcrumbs } from "@/components/Breadcrumbs";
import { PropertyGallery } from "@/components/PropertyGallery";
import { PropertyActions } from "@/components/PropertyActions";
import { PropertyCard } from "@/components/PropertyCard";
import { PropertyMap } from "@/components/PropertyMap";
import { LeadForm } from "@/components/LeadForm";
import { TrackView } from "@/components/TrackView";
import { SectionHeading } from "@/components/SectionHeading";
import { WhatsAppIcon } from "@/components/icons";
import type { PropertyDetailData } from "@/lib/types";

interface PageProps {
  params: Promise<{ code: string }>;
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { code } = await params;
  const p = await getProperty(code);

  if (!p) {
    return { title: "العقار غير موجود" };
  }

  const location = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  const desc = truncate(
    p.description ||
      `${p.title} — ${p.property_type?.name_ar || "عقار"} ${p.listing_type_label} في ${location}. ${
        p.price_hidden ? "السعر عند التواصل." : `السعر: ${p.price_formatted}.`
      } نوع الملكية: ${p.ownership_type_label || "غير محدد"}.`,
    160,
  );
  const img = p.cover?.large || p.images[0]?.url || undefined;

  return {
    title: p.title,
    description: desc,
    alternates: { canonical: `/property/${p.code}` },
    openGraph: {
      type: "website",
      url: `/property/${p.code}`,
      title: p.title,
      description: desc,
      images: img ? [{ url: img, width: 1600, height: 1067, alt: p.title }] : undefined,
    },
    twitter: {
      card: "summary_large_image",
      title: p.title,
      description: desc,
      images: img ? [img] : undefined,
    },
  };
}

function Fact({
  icon: Icon,
  label,
  children,
  highlight = false,
}: {
  icon: LucideIcon;
  label: string;
  children: ReactNode;
  highlight?: boolean;
}) {
  return (
    <div
      className={cn(
        "flex items-start gap-3 rounded-2xl border p-3.5",
        highlight ? "border-brand/25 bg-brand-soft/70" : "border-line/70 bg-white",
      )}
    >
      <span
        className={cn(
          "grid size-10 shrink-0 place-items-center rounded-xl",
          highlight ? "bg-brand text-white" : "bg-brand-soft text-brand",
        )}
      >
        <Icon className="size-5" />
      </span>
      <span className="min-w-0">
        <span className="block text-[11.5px] font-semibold text-ink/50">{label}</span>
        <span className="mt-0.5 block text-[13.5px] font-extrabold leading-6 text-ink">{children}</span>
      </span>
    </div>
  );
}

function formatDate(value: string | null): string | null {
  if (!value) return null;
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return null;

  return new Intl.DateTimeFormat("ar-SY", { year: "numeric", month: "long", day: "numeric" }).format(d);
}

function buildJsonLd(p: PropertyDetailData, shareUrl: string, officeName: string, phone: string | null) {
  const location = [p.area?.name_ar, p.governorate?.name_ar, p.address].filter(Boolean).join("، ");

  const additionalProperty = [
    p.ownership_type_label && { "@type": "PropertyValue", name: "نوع الملكية", value: p.ownership_type_label },
    p.finishing_label && { "@type": "PropertyValue", name: "الإكساء", value: p.finishing_label },
    p.orientation_label && { "@type": "PropertyValue", name: "الاتجاه", value: p.orientation_label },
    p.elevator_label && { "@type": "PropertyValue", name: "المصعد", value: p.elevator_label },
    p.area_sqm !== null && { "@type": "PropertyValue", name: "المساحة", value: `${formatInt(p.area_sqm)} م²` },
    { "@type": "PropertyValue", name: "مفروش", value: p.furnished ? "نعم" : "لا" },
    { "@type": "PropertyValue", name: "طاقة شمسية", value: p.has_solar ? `نعم${p.solar_amps ? ` — ${p.solar_amps} أمبير` : ""}` : "لا" },
    { "@type": "PropertyValue", name: "بئر ماء", value: p.has_water_well ? "نعم" : "لا" },
    { "@type": "PropertyValue", name: "مياه الشبكة", value: p.has_mains_water ? "نعم" : "لا" },
    { "@type": "PropertyValue", name: "كود العقار", value: p.code },
  ].filter(Boolean);

  return {
    "@context": "https://schema.org",
    "@type": "RealEstateListing",
    name: p.title,
    description: p.description || truncate(p.title, 160),
    url: shareUrl,
    image: p.images.map((i) => i.url).filter(Boolean),
    datePosted: p.published_at || undefined,
    ...(location ? { contentLocation: { "@type": "Place", name: location } } : {}),
    ...(p.latitude !== null && p.longitude !== null
      ? { geo: { "@type": "GeoCoordinates", latitude: p.latitude, longitude: p.longitude } }
      : {}),
    provider: {
      "@type": "RealEstateAgent",
      name: officeName,
      ...(phone ? { telephone: phone } : {}),
    },
    offers: {
      "@type": "Offer",
      url: shareUrl,
      ...(p.price !== null ? { price: p.price } : {}),
      priceCurrency: p.currency || "USD",
      availability: p.is_sold
        ? "https://schema.org/SoldOut"
        : p.status === "reserved"
          ? "https://schema.org/LimitedAvailability"
          : "https://schema.org/InStock",
    },
    additionalProperty,
  };
}

export default async function PropertyPage({ params }: PageProps) {
  const { code } = await params;
  const [p, site] = await Promise.all([getProperty(code), getSite()]);

  if (!p) notFound();

  const { settings } = site;
  const hidden = p.price_hidden || !p.price_formatted;
  const locationText = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  const waHref = propertyWhatsAppHref(settings, p, hidden ? "price" : "inquiry");
  const shareUrl = `${await agencyUrl()}/property/${p.code}`;
  const descParas = paragraphs(p.description);
  const publishedLabel = formatDate(p.published_at || p.created_at);
  const hasGeo = typeof p.latitude === "number" && typeof p.longitude === "number";
  const videos = p.videos.filter((v) => Boolean(v.url));
  const blueprints = p.blueprints.filter((b) => Boolean(b.url));
  const tours = p.tours.filter((t) => Boolean(t.url));

  const floorValue = formatFloor(p.floor);
  const floorFull = floorValue ? `${floorValue}${p.floors_count ? ` من ${p.floors_count}` : ""}` : null;
  const solarValue = p.has_solar ? `نعم${p.solar_amps ? ` — ${p.solar_amps} أمبير` : ""}` : "لا";

  return (
    <>
      <TrackView propertyCode={p.code} />
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(buildJsonLd(p, shareUrl, settings.office_name, settings.phone_primary)) }} />

      {/* شريط علوي */}
      <div className="border-b border-line/70 bg-white/70">
        <div className="container-app py-3.5">
          <Breadcrumbs
            items={[
              { label: "العقارات", href: "/properties" },
              { label: p.code },
            ]}
          />
        </div>
      </div>

      {settings.design==="luxury"&&<div className="salon-show">
        <div><h1>{p.title}</h1><p>{locationText}</p></div>
        <PropertyGallery images={p.images} title={p.title} />
      </div>}
      {settings.design==="modern"&&<div className="market-show"><h1>{p.title}</h1><p>{locationText}</p></div>}
      <section className="detail-frame container-app grid items-start gap-6 py-6 lg:grid-cols-12 lg:py-8">
        {/* ===================== العمود الرئيسي ===================== */}
        <div className="min-w-0 space-y-6 lg:col-span-8">
          {settings.design!=="luxury"&&<PropertyGallery images={p.images} title={p.title} />}

          {/* وصف العقار */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <Sparkles className="size-5 text-accent" />
              وصف العقار
            </h2>
            {descParas.length > 0 ? (
              <div className="prose-ar mt-3 text-[14.5px]">
                {descParas.map((para, i) => (
                  <p key={i}>{para}</p>
                ))}
              </div>
            ) : (
              <p className="mt-3 text-sm leading-8 text-ink/55">
                لم يُضف وصف تفصيلي لهذا العقار بعد. تصفّح المواصفات أدناه أو تواصل معنا عبر واتساب لمعرفة المزيد.
              </p>
            )}

            {/* وسوم سريعة */}
            <div className="mt-4 flex flex-wrap gap-2 border-t border-dashed border-line pt-4">
              {p.suitable_for_diaspora && (
                <span className="chip bg-brand-soft text-brand-dark">
                  <Plane className="size-3.5" /> مناسب للمغتربين — شراء عن بُعد
                </span>
              )}
              {p.is_featured && (
                <span className="chip bg-accent-soft text-accent-dark">
                  <Sparkles className="size-3.5" /> عقار مميز
                </span>
              )}
              {p.payment_method_label && (
                <span className="chip bg-sand text-ink/70">
                  <Wallet className="size-3.5" /> {p.payment_method_label}
                </span>
              )}
              {p.furnished && (
                <span className="chip bg-sand text-ink/70">
                  <Sofa className="size-3.5" /> مفروش
                </span>
              )}
            </div>
          </div>

          {/* المواصفات والتفاصيل */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <BadgeCheck className="size-5 text-brand" />
              المواصفات والتفاصيل
            </h2>

            {/* نوع الملكية — معلومة أساسية */}
            <div className="mt-4 flex flex-col gap-3 rounded-2xl bg-brand-soft p-4 sm:flex-row sm:items-center">
              <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand text-white">
                <ShieldCheck className="size-6" />
              </span>
              <div className="min-w-0 flex-1">
                <div className="text-[12px] font-semibold text-brand-dark/70">نوع الملكية (الفراغ)</div>
                <div className="mt-0.5 text-[17px] font-black text-brand-darker">{p.ownership_type_label || "غير محدد"}</div>
              </div>
              <p className="max-w-xs text-[11.5px] leading-6 text-brand-dark/70">
                نوع الملكية معلن من قبل المكتب؛ يُنصح بالتحقق من الوثائق لدى كاتب العدل قبل إتمام أي التزام.
              </p>
            </div>

            <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
              {p.area_sqm !== null && (
                <Fact icon={Ruler} label="المساحة">
                  {formatArea(p.area_sqm)}
                </Fact>
              )}
              {p.bedrooms !== null && (
                <Fact icon={BedDouble} label="غرف النوم">
                  {p.bedrooms}
                </Fact>
              )}
              {p.bathrooms !== null && (
                <Fact icon={Bath} label="الحمامات">
                  {p.bathrooms}
                </Fact>
              )}
              {floorFull && (
                <Fact icon={Layers} label="الطابق">
                  {floorFull}
                </Fact>
              )}
              {p.finishing_label && (
                <Fact icon={Paintbrush} label="حالة الإكساء">
                  {p.finishing_label}
                </Fact>
              )}
              {p.orientation_label && (
                <Fact icon={Compass} label="اتجاه العقار">
                  {p.orientation_label}
                </Fact>
              )}
              {p.elevator_label && (
                <Fact icon={ArrowUpDown} label="المصعد">
                  {p.elevator_label}
                </Fact>
              )}
              <Fact icon={Sofa} label="مفروش">
                {p.furnished ? "نعم — مفروش" : "غير مفروش"}
              </Fact>
              <Fact icon={Zap} label="الطاقة الشمسية" highlight={p.has_solar}>
                {solarValue}
              </Fact>
              <Fact icon={Droplets} label="بئر ماء" highlight={p.has_water_well}>
                {p.has_water_well ? "نعم — يوجد بئر" : "لا يوجد"}
              </Fact>
              <Fact icon={Waves} label="مياه الشبكة (نظامية)" highlight={p.has_mains_water}>
                {p.has_mains_water ? "نعم — متصلة" : "لا"}
              </Fact>
              {p.payment_method_label && (
                <Fact icon={Wallet} label="طريقة الدفع">
                  {p.payment_method_label}
                </Fact>
              )}
            </div>

            {/* بيانات إضافية */}
            <dl className="mt-5 grid gap-x-8 gap-y-3 border-t border-dashed border-line pt-4 text-[13px] sm:grid-cols-2">
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">نوع العرض</dt>
                <dd className="font-bold text-ink">{p.listing_type_label}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">نوع العقار</dt>
                <dd className="font-bold text-ink">{p.property_type?.name_ar || "—"}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">المحافظة</dt>
                <dd className="font-bold text-ink">{p.governorate?.name_ar || "—"}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">المنطقة</dt>
                <dd className="font-bold text-ink">{p.area?.name_ar || "—"}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="flex items-center gap-1.5 text-ink/50">
                  <Eye className="size-3.5" /> المشاهدات
                </dt>
                <dd className="font-bold text-ink" dir="ltr">
                  {p.views_count.toLocaleString("en-US")}
                </dd>
              </div>
              {publishedLabel && (
                <div className="flex items-center justify-between gap-3">
                  <dt className="flex items-center gap-1.5 text-ink/50">
                    <CalendarDays className="size-3.5" /> تاريخ النشر
                  </dt>
                  <dd className="font-bold text-ink">{publishedLabel}</dd>
                </div>
              )}
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">كود العقار</dt>
                <dd className="font-mono font-bold text-ink" dir="ltr">
                  {p.code}
                </dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">الحالة</dt>
                <dd
                  className={cn(
                    "chip",
                    p.is_sold
                      ? "bg-ink/85 text-white"
                      : p.status === "reserved"
                        ? "bg-amber-500 text-white"
                        : "bg-emerald-50 text-emerald-700",
                  )}
                >
                  {p.status_label}
                </dd>
              </div>
            </dl>
          </div>

          {/* وسائط إضافية: فيديو، مخططات، جولة افتراضية */}
          {(videos.length > 0 || blueprints.length > 0 || tours.length > 0) && (
            <div className="card p-5 sm:p-6">
              <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
                <PlayCircle className="size-5 text-brand" />
                وسائط إضافية
              </h2>

              {videos.length > 0 && (
                <div className="mt-4 space-y-4">
                  <h3 className="text-[13px] font-extrabold text-ink/60">فيديو العقار</h3>
                  {videos.map((v) => (
                    <video
                      key={v.id}
                      controls
                      playsInline
                      preload="none"
                      poster={v.thumb || undefined}
                      className="aspect-video w-full rounded-2xl bg-black shadow-soft"
                    >
                      <source src={v.url || ""} type={v.mime || undefined} />
                      متصفحك لا يدعم تشغيل الفيديو.
                    </video>
                  ))}
                </div>
              )}

              {blueprints.length > 0 && (
                <div className="mt-5">
                  <h3 className="flex items-center gap-1.5 text-[13px] font-extrabold text-ink/60">
                    <FileImage className="size-4" /> المخطط الهندسي
                  </h3>
                  <div className="mt-3 grid gap-3 sm:grid-cols-2">
                    {blueprints.map((b) => (
                      <a
                        key={b.id}
                        href={b.url || "#"}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="group relative block aspect-[4/3] overflow-hidden rounded-2xl border border-line bg-brand-soft"
                        title="فتح المخطط بحجم كامل"
                      >
                        {b.thumb || b.url ? (
                          <Image
                            src={(b.thumb || b.url) as string}
                            alt={`المخطط الهندسي - ${p.title}`}
                            fill
                            sizes="(max-width: 640px) 100vw, 360px"
                            className="object-contain p-2 transition-transform duration-300 group-hover:scale-[1.03]"
                          />
                        ) : null}
                        <span className="absolute bottom-2 right-2 chip bg-ink/75 text-white">عرض المخطط ⤢</span>
                      </a>
                    ))}
                  </div>
                </div>
              )}

              {tours.length > 0 && (
                <div className="mt-5">
                  <h3 className="flex items-center gap-1.5 text-[13px] font-extrabold text-ink/60">
                    <Rotate3d className="size-4" /> الجولة الافتراضية
                  </h3>
                  <div className="mt-3 flex flex-wrap gap-2.5">
                    {tours.map((t) => (
                      <a
                        key={t.id}
                        href={t.url || "#"}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="btn btn-dark"
                      >
                        <Rotate3d className="size-4 text-accent" />
                        ابدأ الجولة الافتراضية 360°
                      </a>
                    ))}
                  </div>
                </div>
              )}
            </div>
          )}

          {/* الموقع على الخريطة + الخدمات القريبة */}
          {hasGeo && (
            <div>
              <h2 className="mb-3 flex items-center gap-2 text-lg font-extrabold text-ink">
                <MapPin className="size-5 text-accent" />
                موقع العقار والخدمات القريبة
              </h2>
              <PropertyMap lat={p.latitude as number} lng={p.longitude as number} title={p.title} address={p.address} />
            </div>
          )}

          {/* نموذج الاستفسار */}
          <div id="inquiry">
            <LeadForm
              source="property_inquiry"
              propertyCode={p.code}
              title={`استفسر عن العقار ${p.code}`}
              subtitle="اترك بياناتك وسيتواصل معك فريق المكتب للإجابة عن استفساراتك أو ترتيب موعد معاينة."
              defaultMessage={`مرحباً، أرغب بمعرفة المزيد من التفاصيل عن العقار ${p.code} (${p.title}).`}
              submitLabel="أرسل الاستفسار"
            />
          </div>
        </div>

        {/* ===================== الشريط الجانبي ===================== */}
        <aside className="lg:col-span-4 lg:sticky lg:top-24">
          <div className="card overflow-hidden">
            <div className="space-y-4 p-5">
              {/* الشارات */}
              <div className="flex flex-wrap items-center gap-1.5">
                <span className={cn("chip text-white", p.listing_type === "rent" ? "bg-accent" : "bg-brand")}>
                  {p.listing_type_label}
                </span>
                {p.property_type && <span className="chip bg-brand-soft text-brand-dark">{p.property_type.name_ar}</span>}
                {p.is_featured && (
                  <span className="chip bg-accent-soft text-accent-dark">
                    <Sparkles className="size-3" /> مميز
                  </span>
                )}
                <span
                  className={cn(
                    "chip",
                    p.is_sold
                      ? "bg-ink/85 text-white"
                      : p.status === "reserved"
                        ? "bg-amber-500 text-white"
                        : "bg-emerald-50 text-emerald-700",
                  )}
                >
                  {p.status_label}
                </span>
              </div>

              {settings.design!=="luxury"&&settings.design!=="modern"&&<h1 className="text-xl font-black leading-[1.6] text-ink sm:text-[24px]">{p.title}</h1>}

              {(locationText || p.address) && (
                <p className="flex items-start gap-1.5 text-[13px] leading-7 text-ink/60">
                  <MapPin className="mt-1 size-4 shrink-0 text-accent" />
                  <span>
                    {[locationText, p.address].filter(Boolean).join(" — ")}
                  </span>
                </p>
              )}

              {/* السعر */}
              <div className="rounded-2xl bg-brand-soft p-4">
                {hidden ? (
                  <>
                    <div className="flex items-center gap-1.5 text-[12px] font-bold text-brand-dark/70">
                      <Sparkles className="size-3.5" /> السعر
                    </div>
                    <div className="mt-1 text-[22px] font-black text-accent-dark">السعر عند التواصل</div>
                    <p className="mt-1.5 text-[12px] leading-6 text-ink/55">
                      تواصل عبر واتساب أو الهاتف لمعرفة السعر وتفاصيل الدفع.
                    </p>
                  </>
                ) : (
                  <>
                    <div className="text-[12px] font-bold text-brand-dark/70">السعر المطلوب</div>
                    <div className="mt-1 flex flex-wrap items-baseline gap-2">
                      <span className="text-[26px] font-black leading-tight text-brand-darker">{p.price_formatted}</span>
                    </div>
                    <div className="mt-1.5 flex flex-wrap items-center gap-2 text-[12px] text-ink/55">
                      {p.payment_method_label && (
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2 py-0.5 font-bold text-brand-dark">
                          <Wallet className="size-3.5" /> {p.payment_method_label}
                        </span>
                      )}
                      {p.currency_label && <span>العملة: {p.currency_label}</span>}
                    </div>
                  </>
                )}
              </div>

              {/* أبرز المواصفات */}
              <div className="grid grid-cols-3 gap-2">
                {[
                  { label: "المساحة", value: p.area_sqm !== null ? `${formatInt(p.area_sqm)} م²` : "—" },
                  { label: "غرف النوم", value: p.bedrooms !== null ? String(p.bedrooms) : "—" },
                  { label: "الحمامات", value: p.bathrooms !== null ? String(p.bathrooms) : "—" },
                ].map((item) => (
                  <div key={item.label} className="rounded-xl border border-line/80 bg-sand/50 px-2 py-2.5 text-center">
                    <div className="text-[10.5px] font-semibold text-ink/50">{item.label}</div>
                    <div className="mt-0.5 text-[13.5px] font-extrabold text-ink">{item.value}</div>
                  </div>
                ))}
              </div>

              {/* أزرار التواصل والمشاركة (عميل) */}
              <PropertyActions settings={settings} property={p} shareUrl={shareUrl} />

              {/* معلومات المكتب */}
              <div className="flex items-center gap-3 rounded-2xl border border-line/80 bg-sand/50 p-3">
                <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-[#25D366]/15 text-[#128C4A]">
                  <WhatsAppIcon className="size-5" />
                </span>
                <div className="min-w-0 text-[12px] leading-6">
                  <div className="font-extrabold text-ink">{settings.office_name}</div>
                  <div className="text-ink/55">نرد عادة خلال دقائق ضمن أوقات الدوام</div>
                </div>
              </div>

              {/* رابط واتساب بديل (مباشر بدون تتبع) */}
              <p className="text-center text-[11px] text-ink/40">
                كود العقار:{" "}
                <span className="font-mono font-bold text-ink/60" dir="ltr">
                  {p.code}
                </span>{" "}
                —{" "}
                <a
                  href={waHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="font-bold text-brand hover:underline"
                >
                  فتح المحادثة في واتساب
                </a>
              </p>
            </div>
          </div>
        </aside>
      </section>

      {/* ===================== عقارات مشابهة ===================== */}
      {p.similar.length > 0 && (
        <section className="border-t border-line/70 bg-white/50">
          <div className="container-app section">
            <SectionHeading
              eyebrow="قد يعجبك أيضاً"
              title="عقارات مشابهة"
              description={`عقارات أخرى ${p.listing_type_label === "للإيجار" ? "للإيجار" : "للبيع"} في ${p.governorate?.name_ar || "نفس المنطقة"}.`}
              href={`/properties?governorate=${p.governorate?.slug || ""}&listing_type=${p.listing_type}`}
              linkLabel="عرض المزيد"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {p.similar.map((item) => (
                <PropertyCard key={item.id} property={item} settings={settings} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
