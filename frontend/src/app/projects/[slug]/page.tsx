import { agencyUrl } from "@/lib/agency";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import Link from "@/components/StoreLink";
import {
  MapPin,
  Building2,
  CalendarClock,
  BadgeCheck,
  CheckCircle2,
  Percent,
  HandCoins,
  Wallet,
  Info,
  Layers,
  ArrowLeft,
  ExternalLink,
} from "lucide-react";
import { getProject, getSite } from "@/lib/api";
import { paragraphs, jsonLd, truncate } from "@/lib/utils";
import { Breadcrumbs } from "@/components/Breadcrumbs";
import { PropertyGallery } from "@/components/PropertyGallery";
import { ProgressBar } from "@/components/ProjectCard";
import { ProjectActions } from "@/components/ProjectActions";
import { LeadForm } from "@/components/LeadForm";
import { TrackView } from "@/components/TrackView";
import { WhatsAppIcon } from "@/components/icons";

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const p = await getProject(slug);

  if (!p) return { title: "المشروع غير موجود" };

  const location = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  const desc = truncate(
    p.description ||
      `${p.title} — مشروع ${p.status_label} في ${location}. نسبة الإنجاز ${p.completion_percentage}%${
        p.delivery_date_label ? `، التسليم ${p.delivery_date_label}` : ""
      }. الأسعار تبدأ من ${p.price_from_formatted || "التواصل"}.`,
    160,
  );
  const img = p.cover?.large || p.images[0]?.url || undefined;

  return {
    title: p.title,
    description: desc,
    alternates: { canonical: `/projects/${p.slug}` },
    openGraph: {
      type: "website",
      url: `/projects/${p.slug}`,
      title: p.title,
      description: desc,
      images: img ? [{ url: img, alt: p.title }] : undefined,
    },
    twitter: { card: "summary_large_image", title: p.title, description: desc, images: img ? [img] : undefined },
  };
}

export default async function ProjectPage({ params }: PageProps) {
  const { slug } = await params;
  const [p, site] = await Promise.all([getProject(slug), getSite()]);

  if (!p) notFound();

  const { settings } = site;
  const locationText = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
  const shareUrl = `${await agencyUrl()}/projects/${p.slug}`;
  const descParas = paragraphs(p.description);
  const completed = p.status === "completed";
  const hasPrice = Boolean(p.price_from_formatted);
  const hasInstallments = p.installments.length > 0;

  const ld = {
    "@context": "https://schema.org",
    "@type": "Residence",
    name: p.title,
    description: p.description || truncate(p.title, 160),
    url: shareUrl,
    image: p.images.map((i) => i.url).filter(Boolean),
    ...(locationText || p.address
      ? { address: { "@type": "PostalAddress", addressLocality: [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، "), streetAddress: p.address || undefined, addressCountry: "SY" } }
      : {}),
    ...(p.latitude !== null && p.longitude !== null
      ? { geo: { "@type": "GeoCoordinates", latitude: p.latitude, longitude: p.longitude } }
      : {}),
    ...(p.latitude !== null && p.longitude !== null
      ? { hasMap: `https://www.openstreetmap.org/?mlat=${p.latitude}&mlon=${p.longitude}#map=15/${p.latitude}/${p.longitude}` }
      : {}),
  };

  return (
    <>
      <TrackView projectSlug={p.slug} />
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(ld) }} />

      <div className="border-b border-line/70 bg-white/70">
        <div className="container-app py-3.5">
          <Breadcrumbs
            items={[
              { label: "المشاريع", href: "/projects" },
              { label: p.title },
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

          {/* عن المشروع */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <Building2 className="size-5 text-brand" />
              عن المشروع
            </h2>
            {descParas.length > 0 ? (
              <div className="prose-ar mt-3 text-[14.5px]">
                {descParas.map((para, i) => (
                  <p key={i}>{para}</p>
                ))}
              </div>
            ) : (
              <p className="mt-3 text-sm leading-8 text-ink/55">
                لم يُضف وصف تفصيلي لهذا المشروع بعد. تواصل معنا لمعرفة كامل التفاصيل والمخططات.
              </p>
            )}

            {p.address && (
              <p className="mt-4 flex items-start gap-1.5 border-t border-dashed border-line pt-4 text-[13px] leading-7 text-ink/60">
                <MapPin className="mt-1 size-4 shrink-0 text-accent" />
                {[locationText, p.address].filter(Boolean).join(" — ")}
              </p>
            )}
          </div>

          {/* مميزات المشروع */}
          {p.features.length > 0 && (
            <div className="card p-5 sm:p-6">
              <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
                <BadgeCheck className="size-5 text-brand" />
                مميزات المشروع
              </h2>
              <ul className="mt-4 grid gap-2.5 sm:grid-cols-2">
                {p.features.map((f, i) => (
                  <li
                    key={i}
                    className="flex items-center gap-2.5 rounded-xl border border-line/70 bg-sand/40 px-3.5 py-2.5 text-[13.5px] font-bold text-ink/80"
                  >
                    <CheckCircle2 className="size-4 shrink-0 text-brand" />
                    {f}
                  </li>
                ))}
              </ul>
            </div>
          )}

          {/* جدول الأقساط */}
          <div className="card p-5 sm:p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-ink">
              <HandCoins className="size-5 text-brand" />
              جدول الأقساط والدفعات
            </h2>

            {hasInstallments ? (
              <>
                <div className="mt-4 overflow-x-auto rounded-2xl border border-line">
                  <table className="w-full min-w-[560px] border-collapse text-start text-[13.5px]">
                    <thead>
                      <tr className="bg-sand text-[12px] font-extrabold text-ink/60">
                        <th scope="col" className="px-4 py-3 text-start">#</th>
                        <th scope="col" className="px-4 py-3 text-start">البيان</th>
                        <th scope="col" className="px-4 py-3 text-start">النسبة</th>
                        <th scope="col" className="px-4 py-3 text-start">المبلغ</th>
                        <th scope="col" className="px-4 py-3 text-start">موعد الاستحقاق</th>
                      </tr>
                    </thead>
                    <tbody>
                      {p.installments.map((ins, i) => (
                        <tr key={ins.id} className="border-t border-line bg-white">
                          <td className="px-4 py-3 font-mono text-xs text-ink/45" dir="ltr">
                            {String(i + 1).padStart(2, "0")}
                          </td>
                          <td className="px-4 py-3 font-extrabold text-ink">{ins.label}</td>
                          <td className="px-4 py-3 font-bold text-brand-dark">
                            {ins.percentage !== null ? `${ins.percentage}%` : "—"}
                          </td>
                          <td className="px-4 py-3 font-extrabold text-ink" dir="ltr">
                            {ins.amount_formatted || "—"}
                          </td>
                          <td className="px-4 py-3 text-ink/65">{ins.due_note || "—"}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>

                {p.installment_notes && (
                  <p className="mt-4 flex items-start gap-2 rounded-xl bg-brand-soft/70 px-3.5 py-3 text-[12.5px] leading-6 text-brand-dark">
                    <Info className="mt-0.5 size-4 shrink-0" />
                    {p.installment_notes}
                  </p>
                )}
              </>
            ) : (
              <p className="mt-3 text-sm leading-8 text-ink/55">
                لم تُنشر تفاصيل الأقساط لهذا المشروع بعد. تواصل معنا عبر واتساب للحصول على جدول الدفعات الكامل.
              </p>
            )}
          </div>

          {/* نموذج الاستفسار */}
          <div id="inquiry">
            <LeadForm
              source="project_inquiry"
              projectSlug={p.slug}
              title={`استفسر عن ${p.title}`}
              subtitle="اترك بياناتك وسنرسل لك كامل تفاصيل المشروع: المخططات، الأسعار، وجدول الأقساط."
              defaultMessage={`مرحباً، أرغب بالاستفسار عن ${p.title} ومعرفة الأسعار والأقساط المتاحة.`}
              submitLabel="أرسل الاستفسار"
            />
          </div>
        </div>

        {/* ===================== الشريط الجانبي ===================== */}
        <aside className="lg:col-span-4 lg:sticky lg:top-24">
          <div className="card overflow-hidden">
            <div className="space-y-4 p-5">
              <div className="flex flex-wrap items-center gap-1.5">
                <span className={`chip text-white ${completed ? "bg-emerald-600" : "bg-brand"}`}>
                  {completed ? <BadgeCheck className="size-3.5" /> : <Building2 className="size-3.5" />}
                  {p.status_label}
                </span>
                {p.is_featured && <span className="chip bg-accent-soft text-accent-dark">مشروع مميز</span>}
              </div>

              {settings.design!=="luxury"&&settings.design!=="modern"&&<h1 className="text-xl font-black leading-[1.6] text-ink sm:text-[24px]">{p.title}</h1>}

              {p.developer && (
                <p className="flex items-center gap-1.5 text-[13px] font-bold text-ink/60">
                  <Building2 className="size-4 text-accent" />
                  المطور العقاري: {p.developer}
                </p>
              )}

              {(locationText || p.address) && (
                <p className="flex items-start gap-1.5 text-[13px] leading-7 text-ink/60">
                  <MapPin className="mt-1 size-4 shrink-0 text-accent" />
                  <span>{[locationText, p.address].filter(Boolean).join(" — ")}</span>
                </p>
              )}

              {/* نسبة الإنجاز */}
              <div className="rounded-2xl border border-line/80 bg-sand/50 p-4">
                <div className="flex items-center justify-between text-[12.5px] font-extrabold">
                  <span className="flex items-center gap-1.5 text-ink/70">
                    <Layers className="size-4 text-brand" />
                    نسبة الإنجاز
                  </span>
                  <span className={`text-base font-black ${completed ? "text-emerald-600" : "text-brand-dark"}`} dir="ltr">
                    {p.completion_percentage}%
                  </span>
                </div>
                <ProgressBar value={p.completion_percentage} className="mt-2.5 !h-2.5" />
                {p.delivery_date_label && (
                  <p className="mt-3 flex items-center gap-1.5 text-[12px] font-semibold text-ink/55">
                    <CalendarClock className="size-4 text-accent" />
                    موعد التسليم المتوقع: <span className="font-extrabold text-ink/80">{p.delivery_date_label}</span>
                  </p>
                )}
              </div>

              {/* السعر */}
              <div className="rounded-2xl bg-brand-soft p-4">
                <div className="text-[12px] font-bold text-brand-dark/70">الأسعار تبدأ من</div>
                {hasPrice ? (
                  <div className="mt-1 text-[24px] font-black leading-tight text-brand-darker">{p.price_from_formatted}</div>
                ) : (
                  <div className="mt-1 text-[20px] font-black leading-tight text-accent-dark">السعر عند التواصل</div>
                )}
                <div className="mt-3 flex flex-wrap gap-2 text-[12px] font-bold text-ink/65">
                  {p.down_payment_percent !== null && (
                    <span className="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2 py-1 text-brand-dark">
                      <Percent className="size-3.5" /> دفعة أولى {p.down_payment_percent}%
                    </span>
                  )}
                  {p.installment_months !== null && (
                    <span className="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2 py-1 text-brand-dark">
                      <Wallet className="size-3.5" /> تقسيط حتى {p.installment_months} شهراً
                    </span>
                  )}
                </div>
              </div>

              {/* التواصل */}
              <ProjectActions settings={settings} project={p} shareUrl={shareUrl} />

              <div className="flex items-center gap-3 rounded-2xl border border-line/80 bg-sand/50 p-3">
                <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-[#25D366]/15 text-[#128C4A]">
                  <WhatsAppIcon className="size-5" />
                </span>
                <div className="min-w-0 text-[12px] leading-6">
                  <div className="font-extrabold text-ink">{settings.office_name}</div>
                  <div className="text-ink/55">نرسل لك ملف المشروع كاملاً عبر واتساب</div>
                </div>
              </div>
            </div>
          </div>

          <div className="mt-4 flex flex-wrap items-center justify-between gap-2 px-1">
            <Link href="/projects" className="link-arrow">
              <ArrowLeft className="size-4" />
              كل المشاريع
            </Link>
            {typeof p.latitude === "number" && typeof p.longitude === "number" && (
              <a
                href={`https://www.openstreetmap.org/?mlat=${p.latitude}&mlon=${p.longitude}#map=15/${p.latitude}/${p.longitude}`}
                target="_blank"
                rel="noopener noreferrer"
                className="link-arrow"
              >
                <MapPin className="size-4" />
                عرض الموقع على الخريطة
                <ExternalLink className="size-3.5" />
              </a>
            )}
          </div>
        </aside>
      </section>
    </>
  );
}
