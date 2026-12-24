import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import { Award, BadgeCheck, Handshake, HeartHandshake, ArrowLeft, CheckCircle2 } from "lucide-react";
import { getProperties, getSite } from "@/lib/api";
import { waLink } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { PropertyCard } from "@/components/PropertyCard";
import { EmptyState } from "@/components/SectionHeading";
import { WhatsAppIcon } from "@/components/icons";

export const metadata: Metadata = {
  title: "إنجازاتنا — أرشيف العقارات المُباعة",
  description:
    "أرشيف الصفقات العقارية التي أُنجزت بثقة عملائنا: شقق ومنازل وأراضٍ تم بيعها عبر مكتبنا العقاري في سوريا.",
};

export const revalidate = 300;

export default async function SoldPage() {
  const [site, result] = await Promise.all([getSite(), getProperties({ sold_archive: 1, per_page: 24 })]);
  if (!sectionEnabled(site.settings, "/sold")) notFound();
  const { settings, stats } = site;

  const sellWa = waLink(
    settings.whatsapp_number,
    `مرحباً ${settings.office_name}، لدي عقار أرغب بعرضه للبيع عبر مكتبكم.`,
  );

  const highlights = [
    { icon: Handshake, value: `${stats.sold_properties}+`, label: "صفقة تم إنجازها" },
    { icon: Award, value: `${stats.years_experience}`, label: "سنة من الخبرة في السوق" },
    { icon: HeartHandshake, value: `${stats.governorates_count}`, label: "محافظة نغطيها" },
  ];

  return (
    <>
      <PageHeader
        title="إنجازاتنا"
        description="أرشيف يعرض جزءاً من العقارات التي بعناها لعملائنا — لأن الثقة تُبنى بالنتائج قبل الكلمات. كل عقار هنا وُجد له المشتري المناسب عبر مكتبنا."
        crumbs={[{ label: "إنجازاتنا" }]}
      >
        <div className="mt-6 flex flex-wrap gap-2.5 text-[12.5px] font-bold">
          {highlights.map(({ icon: Icon, value, label }) => (
            <span
              key={label}
              className="chip border border-white/15 bg-white/10 text-white backdrop-blur"
            >
              <Icon className="size-3.5 text-accent" />
              <span dir="ltr">{value}</span> {label}
            </span>
          ))}
        </div>
      </PageHeader>

      <section className="store-sold section">
        <div className="container-app">
          {result.data.length === 0 ? (
            <EmptyState
              icon={<Award className="size-8" />}
              title="سيُضاف أرشيف المبيعات قريباً"
              description="تابع العقارات المتاحة حالياً أو تواصل معنا لمعرفة آخر الصفقات التي أنجزها المكتب."
              action={
                <Link href="/properties" className="btn btn-primary">
                  تصفّح العقارات المتاحة
                  <ArrowLeft className="size-4" />
                </Link>
              }
            />
          ) : (
            <>
              <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p className="flex items-center gap-2 text-[13px] text-ink/60">
                  <CheckCircle2 className="size-4 text-emerald-600" />
                  <span>
                    <span className="font-extrabold text-ink">{result.meta.total}</span> عقاراً في أرشيف المبيعات
                  </span>
                </p>
                <Link href="/properties" className="link-arrow">
                  العقارات المتاحة للبيع الآن
                  <ArrowLeft className="size-4" />
                </Link>
              </div>

              <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                {result.data.map((p) => (
                  <PropertyCard key={p.id} property={p} settings={settings} />
                ))}
              </div>
            </>
          )}
        </div>
      </section>

      {/* دعوة لبيع العقار */}
      <section className="pb-16">
        <div className="container-app">
          <div className="brand-band relative overflow-hidden rounded-[2rem] p-6 text-white sm:p-10">
            <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
              <div className="max-w-2xl">
                <span className="eyebrow !text-accent">
                  <BadgeCheck className="size-4" />
                  هل تفكر ببيع عقارك؟
                </span>
                <h2 className="mt-3 text-2xl font-extrabold leading-snug sm:text-[30px]">
                  نعرض عقارك بملف احترافي كامل ونوصل لك المشتري الجدي
                </h2>
                <p className="mt-3 text-sm leading-8 text-white/70">
                  صور احترافية، فيديو قصير، وصف دقيق، ونشر واسع — مع تقارير مشاهدات واستفسارات لتعرف أداء إعلانك أولاً بأول.
                </p>
              </div>
              <div className="flex shrink-0 flex-wrap gap-3">
                <a href={sellWa} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp btn-lg">
                  <WhatsAppIcon className="size-5" />
                  اعرض عقارك للبيع
                </a>
                <Link href="/contact" className="btn btn-lg bg-white text-brand-dark hover:bg-brand-soft">
                  تواصل معنا
                  <ArrowLeft className="size-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
