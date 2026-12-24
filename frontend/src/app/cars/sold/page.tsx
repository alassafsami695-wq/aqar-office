import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import { Award, CheckCircle2, ArrowLeft, SearchX } from "lucide-react";
import { getVehicles, getSite } from "@/lib/api";
import { PageHeader } from "@/components/Breadcrumbs";
import { VehicleCard } from "@/components/VehicleCard";
import { EmptyState } from "@/components/SectionHeading";

export const metadata: Metadata = {
  title: "أرشيف السيارات المباعة",
  description:
    "أرشيف السيارات التي تم بيعها عبر مكتبنا — جديد ومستعمل، كاش فقط. تعرّف على بعض الصفقات التي أنجزناها لعملائنا.",
};

export const revalidate = 300;

export default async function CarsSoldPage() {
  const [site, result] = await Promise.all([
    getSite(),
    getVehicles({ sold_archive: 1, per_page: 24 }),
  ]);
  if (!sectionEnabled(site.settings, "/cars/sold")) notFound();
  const { settings } = site;

  return (
    <>
      <PageHeader
        title="أرشيف السيارات المباعة"
        description="نماذج من السيارات التي وجدت مشتريها عبر مكتبنا — لأن الثقة تُبنى بالنتائج قبل الكلمات."
        crumbs={[{ label: "سيارات للبيع", href: "/cars" }, { label: "المباعة" }]}
      >
        <div className="mt-5">
          <Link href="/cars" className="link-arrow !text-accent hover:!text-white">
            السيارات المتاحة للبيع الآن
            <ArrowLeft className="size-4" />
          </Link>
        </div>
      </PageHeader>

      <section className="store-cars-sold section">
        <div className="container-app">
          {result.data.length === 0 ? (
            <EmptyState
              icon={<SearchX className="size-8" />}
              title="سيُضاف أرشيف السيارات المباعة قريباً"
              description="تابع السيارات المتاحة للبيع حالياً أو تواصل معنا لمعرفة آخر الصفقات التي أنجزها المكتب."
              action={
                <Link href="/cars" className="btn btn-primary">
                  تصفّح السيارات المتاحة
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
                    <span className="font-extrabold text-ink">{result.meta.total}</span> سيارة في أرشيف المبيعات
                  </span>
                </p>
                <Link href="/cars" className="link-arrow">
                  السيارات المتاحة للبيع الآن
                  <ArrowLeft className="size-4" />
                </Link>
              </div>

              <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                {result.data.map((v) => (
                  <VehicleCard key={v.id} vehicle={v} settings={settings} />
                ))}
              </div>
            </>
          )}
        </div>
      </section>

      <section className="pb-16">
        <div className="container-app">
          <div className="brand-band relative overflow-hidden rounded-[2rem] p-6 text-white sm:p-10">
            <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
              <div className="max-w-2xl">
                <span className="eyebrow !text-accent">
                  <Award className="size-4" />
                  تبحث عن سيارة؟
                </span>
                <h2 className="mt-3 text-2xl font-extrabold leading-snug sm:text-[30px]">
                  تصفّح السيارات المتاحة للبيع — جديد ومستعمل وكاش فقط
                </h2>
                <p className="mt-3 text-sm leading-8 text-white/70">
                  جميع الماركات والموديلات مع فلاتر حسب السنة والممشى وناقل الحركة ونوع الوقود والسعر.
                </p>
              </div>
              <div className="flex shrink-0 flex-wrap gap-3">
                <Link href="/cars" className="btn btn-lg bg-white text-brand-dark hover:bg-brand-soft">
                  تصفّح السيارات
                  <ArrowLeft className="size-4" />
                </Link>
                <Link href="/contact" className="btn btn-lg border border-white/25 bg-white/10 text-white hover:bg-white/20">
                  تواصل معنا
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
