import { agencyUrl } from "@/lib/agency";
import type { Metadata } from "next";
import type { ReactNode } from "react";
import { notFound } from "next/navigation";
import {
  MapPin,
  CalendarDays,
  Gauge,
  Settings2,
  Fuel,
  Palette,
  Car,
  Banknote,
  BadgeCheck,
  Eye,
  Sparkles,
  ShieldCheck,
  type LucideIcon,
} from "lucide-react";
import { getVehicle, getSite } from "@/lib/api";
import {
  paragraphs,
  formatMileage,
  formatEngineCc,
  formatInt,
  jsonLd,
  truncate,
  cn,
} from "@/lib/utils";
import { Breadcrumbs } from "@/components/Breadcrumbs";
import { PropertyGallery } from "@/components/PropertyGallery";
import { VehicleActions } from "@/components/VehicleActions";
import { VehicleCard } from "@/components/VehicleCard";
import { LeadForm } from "@/components/LeadForm";
import { TrackView } from "@/components/TrackView";
import { SectionHeading } from "@/components/SectionHeading";
import { WhatsAppIcon } from "@/components/icons";
import type { VehicleDetailData } from "@/lib/types";

interface PageProps {
  params: Promise<{ code: string }>;
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { code } = await params;
  const v = await getVehicle(code);

  if (!v) {
    return { title: "السيارة غير موجودة" };
  }

  const brandModel = [v.brand?.name_ar, v.vehicle_model?.name_ar].filter(Boolean).join(" ");
  const location = [v.area?.name_ar, v.governorate?.name_ar].filter(Boolean).join("، ");
  const desc = truncate(
    v.description ||
      `${v.title}${brandModel ? ` — ${brandModel}` : ""}${v.year ? ` ${v.year}` : ""} ${v.listing_type === "rent" ? "للإيجار" : "للبيع"} ${
        v.condition_label || ""
      }${location ? ` في ${location}` : ""}. ${
        v.price_hidden || !v.price_formatted ? "السعر عند التواصل." : `السعر: ${v.price_formatted}.`
      }`,
    160,
  );
  const img = v.cover?.large || v.images[0]?.url || undefined;

  return {
    title: v.title,
    description: desc,
    alternates: { canonical: `/car/${v.code}` },
    openGraph: {
      type: "website",
      url: `/car/${v.code}`,
      title: v.title,
      description: desc,
      images: img ? [{ url: img, width: 1600, height: 1067, alt: v.title }] : undefined,
    },
    twitter: {
      card: "summary_large_image",
      title: v.title,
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

function buildVehicleJsonLd(v: VehicleDetailData, shareUrl: string, officeName: string, phone: string | null) {
  const brandModel = [v.brand?.name_ar, v.vehicle_model?.name_ar].filter(Boolean).join(" ");
  const hidden = v.price_hidden || !v.price_formatted;

  const offers: Record<string, unknown> = {
    "@type": "Offer",
    url: shareUrl,
    priceCurrency: v.currency || "USD",
    availability: v.is_sold
      ? "https://schema.org/SoldOut"
      : v.status === "reserved"
        ? "https://schema.org/LimitedAvailability"
        : "https://schema.org/InStock",
    itemCondition:
      v.condition === "new" ? "https://schema.org/NewCondition" : "https://schema.org/UsedCondition",
    seller: {
      "@type": "AutoDealer",
      name: officeName,
      ...(phone ? { telephone: phone } : {}),
    },
  };

  if (!hidden && v.price !== null) {
    offers.price = v.price_decimal ?? v.price;
    if (v.listing_type === "rent" && v.rent_period) {
      offers.businessFunction = "http://purl.org/goodrelations/v1#LeaseOut";
      offers.priceSpecification = {
        "@type": "UnitPriceSpecification", price: offers.price, priceCurrency: v.currency,
        unitCode: { hour: "HUR", day: "DAY", week: "WEE", month: "MON", year: "ANN" }[v.rent_period],
      };
    }
  } else {
    offers.description = "السعر عند التواصل";
  }

  return {
    "@context": "https://schema.org",
    "@type": "Car",
    name: v.title,
    description: v.description || truncate(v.title, 160),
    url: shareUrl,
    sku: v.code,
    image: v.images.map((i) => i.url).filter(Boolean),
    datePosted: v.published_at || undefined,
    ...(v.brand ? { brand: { "@type": "Brand", name: v.brand.name_ar } } : {}),
    ...(brandModel ? { model: v.vehicle_model?.name_ar || brandModel } : {}),
    ...(v.year ? { vehicleModelDate: String(v.year) } : {}),
    ...(v.body_type_label ? { bodyType: v.body_type_label } : {}),
    ...(v.fuel_type_label ? { fuelType: v.fuel_type_label } : {}),
    ...(v.transmission_label ? { vehicleTransmission: v.transmission_label } : {}),
    ...(v.color ? { color: v.color } : {}),
    ...(v.mileage !== null
      ? {
          mileageFromOdometer: {
            "@type": "QuantitativeValue",
            value: v.mileage,
            unitCode: "KMT",
          },
        }
      : {}),
    ...(v.engine_capacity
      ? {
          vehicleEngine: {
            "@type": "EngineSpecification",
            engineDisplacement: {
              "@type": "QuantitativeValue",
              value: v.engine_capacity,
              unitCode: "CMQ",
            },
          },
        }
      : {}),
    itemCondition: v.condition === "new" ? "https://schema.org/NewCondition" : "https://schema.org/UsedCondition",
    offers,
  };
}

function buildBreadcrumbJsonLd(v: VehicleDetailData, shareUrl: string) {
  const base = new URL(shareUrl).origin;

  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: [
      { "@type": "ListItem", position: 1, name: "الرئيسية", item: `${base}/` },
      { "@type": "ListItem", position: 2, name: "السيارات", item: `${base}/cars` },
      { "@type": "ListItem", position: 3, name: v.title, item: shareUrl },
    ],
  };
}

export default async function VehiclePage({ params }: PageProps) {
  const { code } = await params;
  const [v, site] = await Promise.all([getVehicle(code), getSite()]);

  if (!v) notFound();

  const { settings } = site;
  const hidden = v.price_hidden || !v.price_formatted;
  const locationText = [v.area?.name_ar, v.governorate?.name_ar].filter(Boolean).join("، ");
  const shareUrl = `${await agencyUrl()}/car/${v.code}`;
  const descParas = paragraphs(v.description);
  const publishedLabel = formatDate(v.published_at || v.created_at);
  const brandModel = [v.brand?.name_ar, v.vehicle_model?.name_ar].filter(Boolean).join(" ");
  const engineText = formatEngineCc(v.engine_capacity);

  return (
    <>
      <TrackView vehicleCode={v.code} />
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{
          __html: jsonLd(buildVehicleJsonLd(v, shareUrl, settings.office_name, settings.phone_primary)),
        }}
      />
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: jsonLd(buildBreadcrumbJsonLd(v, shareUrl)) }}
      />

      {/* شريط علوي */}
      <div className="border-b border-line/70 bg-white/70">
        <div className="container-app py-3.5">
          <Breadcrumbs
            items={[{ label: "السيارات", href: "/cars" }, { label: v.code }]}
          />
        </div>
      </div>

      {settings.design==="luxury"&&<div className="salon-show">
        <div><h1>{v.title}</h1><p>{locationText}</p></div>
        <PropertyGallery images={v.images} title={v.title} kindLabel="السيارة" />
      </div>}
      {settings.design==="modern"&&<div className="market-show"><h1>{v.title}</h1><p>{locationText}</p></div>}
      <section className="detail-frame container-app grid items-start gap-6 py-6 lg:grid-cols-12 lg:py-8">
        {/* ===================== العمود الرئيسي ===================== */}
        <div className="min-w-0 space-y-6 lg:col-span-8">
          {settings.design!=="luxury"&&<PropertyGallery images={v.images} title={v.title} kindLabel="السيارة" />}

          {/* وصف السيارة */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <Sparkles className="size-5 text-accent" />
              وصف السيارة
            </h2>
            {descParas.length > 0 ? (
              <div className="prose-ar mt-3 text-[14.5px]">
                {descParas.map((para, i) => (
                  <p key={i}>{para}</p>
                ))}
              </div>
            ) : (
              <p className="mt-3 text-sm leading-8 text-ink/55">
                لم يُضف وصف تفصيلي لهذه السيارة بعد. تصفّح المواصفات أدناه أو تواصل معنا عبر واتساب لمعرفة المزيد.
              </p>
            )}

            <div className="mt-4 flex flex-wrap gap-2 border-t border-dashed border-line pt-4">
              {v.condition_label && (
                <span
                  className={cn(
                    "chip text-white",
                    v.condition === "new" ? "bg-brand" : "bg-accent",
                  )}
                >
                  <Car className="size-3.5" />
                  {v.condition_label}
                </span>
              )}
              <span className="chip bg-emerald-50 text-emerald-700">
                <Banknote className="size-3.5" />
                {v.listing_type === "rent" ? "للإيجار" : "الدفع كاش فقط — بدون أقساط"}
              </span>
              {v.is_featured && (
                <span className="chip bg-accent-soft text-accent-dark">
                  <Sparkles className="size-3.5" /> سيارة مميزة
                </span>
              )}
              {v.negotiable && (
                <span className="chip bg-sand text-ink/70">السعر قابل للتفاوض</span>
              )}
            </div>
          </div>

          {/* المواصفات والتفاصيل */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <BadgeCheck className="size-5 text-brand" />
              مواصفات السيارة
            </h2>

            {/* شريط الدفع كاش */}
            <div className="mt-4 flex flex-col gap-3 rounded-2xl bg-brand-soft p-4 sm:flex-row sm:items-center">
              <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand text-white">
                <Banknote className="size-6" />
              </span>
              <div className="min-w-0 flex-1">
                <div className="text-[12px] font-semibold text-brand-dark/70">طريقة البيع</div>
                <div className="mt-0.5 text-[17px] font-black text-brand-darker">{v.listing_type === "rent" ? "للإيجار" : "كاش فقط — بدون تقسيط"}</div>
              </div>
              <p className="max-w-xs text-[11.5px] leading-6 text-brand-dark/70">
                تواصل مع المكتب لمعرفة تفاصيل السعر وشروط التسليم.
              </p>
            </div>

            <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
              {v.brand && (
                <Fact icon={ShieldCheck} label="الماركة" highlight>
                  {v.brand.name_ar}
                </Fact>
              )}
              {v.vehicle_model && (
                <Fact icon={Car} label="الموديل">
                  {v.vehicle_model.name_ar}
                </Fact>
              )}
              {v.year !== null && (
                <Fact icon={CalendarDays} label="سنة الصنع">
                  {v.year}
                </Fact>
              )}
              {v.condition_label && (
                <Fact icon={BadgeCheck} label="حالة السيارة" highlight={v.condition === "new"}>
                  {v.condition_label}
                </Fact>
              )}
              {v.mileage !== null && (
                <Fact icon={Gauge} label="الممشى">
                  {formatMileage(v.mileage)}
                </Fact>
              )}
              {v.transmission_label && (
                <Fact icon={Settings2} label="ناقل الحركة">
                  {v.transmission_label}
                </Fact>
              )}
              {v.fuel_type_label && (
                <Fact icon={Fuel} label="نوع الوقود">
                  {v.fuel_type_label}
                </Fact>
              )}
              {v.listing_type === "rent" && <>
                {v.min_rental_duration && <Fact icon={Car} label="الحد الأدنى للإيجار">
                  {v.min_rental_duration} {v.rent_period && ({hour:"ساعة",day:"يوم",week:"أسبوع",month:"شهر",year:"سنة"})[v.rent_period]}
                </Fact>}
                {v.deposit_amount && <Fact icon={Banknote} label="التأمين">{v.deposit_amount} {v.currency}</Fact>}
                {v.mileage_limit && <Fact icon={Car} label="المسافة لكل فترة">{v.mileage_limit} كم</Fact>}
              </>}
              {v.body_type_label && (
                <Fact icon={Car} label="نوع الهيكل">
                  {v.body_type_label}
                </Fact>
              )}
              {engineText && (
                <Fact icon={Settings2} label="سعة المحرك">
                  {engineText}
                </Fact>
              )}
              {v.color && (
                <Fact icon={Palette} label="اللون">
                  {v.color}
                </Fact>
              )}
              {v.governorate && (
                <Fact icon={MapPin} label="المحافظة">
                  {v.governorate.name_ar}
                </Fact>
              )}
              {v.area && (
                <Fact icon={MapPin} label="المنطقة">
                  {v.area.name_ar}
                </Fact>
              )}
            </div>

            <dl className="mt-5 grid gap-x-8 gap-y-3 border-t border-dashed border-line pt-4 text-[13px] sm:grid-cols-2">
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">الماركة والموديل</dt>
                <dd className="font-bold text-ink">{brandModel || "—"}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">العنوان</dt>
                <dd className="max-w-[60%] truncate font-bold text-ink">{v.address || "—"}</dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="flex items-center gap-1.5 text-ink/50">
                  <Eye className="size-3.5" /> المشاهدات
                </dt>
                <dd className="font-bold text-ink" dir="ltr">
                  {v.views_count.toLocaleString("en-US")}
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
                <dt className="text-ink/50">رقم السيارة</dt>
                <dd className="font-mono font-bold text-ink" dir="ltr">
                  {v.code}
                </dd>
              </div>
              <div className="flex items-center justify-between gap-3">
                <dt className="text-ink/50">الحالة</dt>
                <dd
                  className={cn(
                    "chip",
                    v.is_sold
                      ? "bg-ink/85 text-white"
                      : v.status === "reserved"
                        ? "bg-amber-500 text-white"
                        : "bg-emerald-50 text-emerald-700",
                  )}
                >
                  {v.status_label}
                </dd>
              </div>
            </dl>
          </div>

          {/* نموذج الاستفسار */}
          <div id="inquiry">
            <LeadForm
              source="vehicle_inquiry"
              vehicleCode={v.code}
              title={`استفسر عن السيارة ${v.code}`}
              subtitle="اترك بياناتك وسيتواصل معك فريق المكتب للإجابة عن استفساراتك أو ترتيب موعد معاينة السيارة."
              defaultMessage={`مرحباً، أرغب بمعرفة المزيد من التفاصيل عن السيارة ${v.code} (${v.title}).`}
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
                {v.condition_label && (
                  <span
                    className={cn(
                      "chip text-white",
                      v.condition === "new" ? "bg-brand" : "bg-accent",
                    )}
                  >
                    {v.condition_label}
                  </span>
                )}
                <span className="chip bg-emerald-50 text-emerald-700">
                  <Banknote className="size-3" />
                  {v.listing_type === "rent" ? "للإيجار" : "كاش فقط"}
                </span>
                {v.is_featured && (
                  <span className="chip bg-accent-soft text-accent-dark">
                    <Sparkles className="size-3" /> مميزة
                  </span>
                )}
                <span
                  className={cn(
                    "chip",
                    v.is_sold
                      ? "bg-ink/85 text-white"
                      : v.status === "reserved"
                        ? "bg-amber-500 text-white"
                        : "bg-emerald-50 text-emerald-700",
                  )}
                >
                  {v.status_label}
                </span>
              </div>

              {settings.design!=="luxury"&&settings.design!=="modern"&&<h1 className="text-xl font-black leading-[1.6] text-ink sm:text-[24px]">{v.title}</h1>}

              {(brandModel || locationText || v.address) && (
                <div className="space-y-1 text-[13px] leading-7 text-ink/60">
                  {brandModel && (
                    <p className="flex items-center gap-1.5">
                      <Car className="size-4 shrink-0 text-brand" />
                      <span className="font-bold text-ink/75">{brandModel}</span>
                    </p>
                  )}
                  {(locationText || v.address) && (
                    <p className="flex items-start gap-1.5">
                      <MapPin className="mt-1 size-4 shrink-0 text-accent" />
                      <span>{[locationText, v.address].filter(Boolean).join(" — ")}</span>
                    </p>
                  )}
                </div>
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
                      تواصل عبر واتساب أو الهاتف لمعرفة السعر وتفاصيل البيع.
                    </p>
                  </>
                ) : (
                  <>
                    <div className="text-[12px] font-bold text-brand-dark/70">السعر المطلوب</div>
                    <div className="mt-1 flex flex-wrap items-baseline gap-2">
                      <span className="text-[26px] font-black leading-tight text-brand-darker">
                        {v.price_formatted}
                      </span>
                    </div>
                    <div className="mt-1.5 flex flex-wrap items-center gap-2 text-[12px] text-ink/55">
                      <span className="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2 py-0.5 font-bold text-emerald-700">
                        <Banknote className="size-3.5" /> {v.listing_type === "rent" ? "للإيجار" : "الدفع كاش فقط"}
                      </span>
                      {v.negotiable && <span className="font-bold text-accent-dark">قابل للتفاوض</span>}
                      {v.currency_label && <span>العملة: {v.currency_label}</span>}
                    </div>
                  </>
                )}
              </div>

              {/* أبرز المواصفات */}
              <div className="grid grid-cols-3 gap-2">
                {[
                  { label: "سنة الصنع", value: v.year !== null ? String(v.year) : "—" },
                  {
                    label: "الممشى",
                    value: v.mileage !== null ? (v.mileage === 0 ? "0 كم" : `${formatInt(v.mileage)} كم`) : "—",
                  },
                  { label: "ناقل الحركة", value: v.transmission_label || "—" },
                ].map((item) => (
                  <div
                    key={item.label}
                    className="rounded-xl border border-line/80 bg-sand/50 px-2 py-2.5 text-center"
                  >
                    <div className="text-[10.5px] font-semibold text-ink/50">{item.label}</div>
                    <div className="mt-0.5 truncate text-[13px] font-extrabold text-ink">{item.value}</div>
                  </div>
                ))}
              </div>

              {/* أزرار التواصل والمشاركة */}
              <VehicleActions settings={settings} vehicle={v} shareUrl={shareUrl} />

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
            </div>
          </div>
        </aside>
      </section>

      {/* ===================== سيارات مشابهة ===================== */}
      {v.similar.length > 0 && (
        <section className="border-t border-line/70 bg-white/50">
          <div className="container-app section">
            <SectionHeading
              eyebrow="قد تعجبك أيضاً"
              title="سيارات مشابهة"
              description={`سيارات أخرى متاحة${v.brand ? ` من ماركة ${v.brand.name_ar} أو خيارات قريبة` : ""}.`}
              href={
                v.brand
                  ? `/cars?brand=${encodeURIComponent(v.brand.slug)}`
                  : "/cars"
              }
              linkLabel="عرض المزيد"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {v.similar.map((item) => (
                <VehicleCard key={item.id} vehicle={item} settings={settings} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
