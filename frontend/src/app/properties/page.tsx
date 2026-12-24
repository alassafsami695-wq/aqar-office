import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import { SearchX, RotateCcw } from "lucide-react";
import { getSite, getProperties } from "@/lib/api";
import { SORT_OPTIONS } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { PropertyFilters, SortSelect } from "@/components/PropertyFilters";
import { PropertyCard } from "@/components/PropertyCard";
import { Pagination } from "@/components/Pagination";
import { EmptyState } from "@/components/SectionHeading";

export const metadata: Metadata = {
  title: "العقارات المتاحة للبيع والإيجار",
  description:
    "تصفّح العقارات المتاحة في سوريا مع فلاتر دقيقة: نوع العرض، نوع العقار، المحافظة والمنطقة، نوع الملكية، الإكساء، الطاقة الشمسية، المياه، المصعد، السعر، والمساحة.",
};

type SearchParams = Promise<Record<string, string | string[] | undefined>>;

const ALLOWED_KEYS = [
  "q",
  "listing_type",
  "property_type",
  "governorate",
  "area",
  "ownership_type",
  "finishing",
  "orientation",
  "elevator",
  "payment_method",
  "currency",
  "min_price",
  "max_price",
  "min_area",
  "max_area",
  "min_bedrooms",
  "min_bathrooms",
  "furnished",
  "has_solar",
  "has_water_well",
  "has_mains_water",
  "suitable_for_diaspora",
  "sort",
  "page",
] as const;

function first(value: string | string[] | undefined): string {
  return (Array.isArray(value) ? value[0] : value) ?? "";
}

export default async function PropertiesPage({ searchParams }: { searchParams: SearchParams }) {
  const raw = await searchParams;
  const current: Record<string, string> = {};

  for (const key of ALLOWED_KEYS) {
    const value = first(raw[key]).trim();
    if (value) current[key] = value;
  }

  const page = Math.max(1, parseInt(current.page || "1", 10) || 1);
  const query: Record<string, string | number> = { per_page: 12, page, sort: current.sort || "newest" };

  for (const key of ALLOWED_KEYS) {
    if (key === "page" || key === "sort") continue;
    if (current[key]) query[key] = current[key];
  }

  const [site, result] = await Promise.all([getSite(), getProperties(query)]);
  if (!sectionEnabled(site.settings, "/properties")) notFound();
  const { settings, filters } = site;

  // عنوان ذكي حسب الفلاتر المختارة
  const titleParts: string[] = [];
  if (current.listing_type === "sale") titleParts.push("عقارات للبيع");
  else if (current.listing_type === "rent") titleParts.push("عقارات للإيجار");
  else titleParts.push("جميع العقارات المتاحة");

  const typeName = filters.property_types.find((t) => t.slug === current.property_type)?.name_ar;
  const govName = filters.governorates.find((g) => g.slug === current.governorate)?.name_ar;
  const areaName = govName
    ? filters.governorates
        .find((g) => g.slug === current.governorate)
        ?.areas.find((a) => a.slug === current.area)?.name_ar
    : filters.governorates.flatMap((g) => g.areas).find((a) => a.slug === current.area)?.name_ar;

  let heading = titleParts[0];
  if (typeName) heading += ` — ${typeName}`;
  if (areaName) heading += ` في ${areaName}`;
  else if (govName) heading += ` في ${govName}`;

  const shownFrom = result.meta.from ?? 0;
  const shownTo = result.meta.to ?? 0;

  return (
    <>
      <PageHeader
        title={heading}
        description={
          result.meta.total > 0
            ? `تصفّح ${result.meta.total} عقاراً متاحاً لدى ${settings.office_name} مع كامل التفاصيل: نوع الملكية، الإكساء، الطاقة والخدمات، وطريقة الدفع.`
            : "ابحث بين العقارات المتاحة باستخدام الفلاتر الدقيقة: النوع، المنطقة، الملكية، الإكساء، الطاقة، والسعر."
        }
        crumbs={[{ label: "العقارات" }]}
      />

      <section className="store-properties section !pt-8">
        <div className="container-app grid items-start gap-6 lg:grid-cols-12">
          {/* الفلاتر */}
          <aside className="lg:col-span-4 xl:col-span-3">
            <div className="lg:sticky lg:top-24">
              <PropertyFilters
                key={JSON.stringify(current)}
                filters={filters}
                current={current}
                total={result.meta.total}
                defaultCurrency={settings.default_currency}
              />
            </div>
          </aside>

          {/* النتائج */}
          <div className="min-w-0 lg:col-span-8 xl:col-span-9">
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
              <div className="text-[13px] text-ink/60">
                {result.meta.total > 0 ? (
                  <>
                    عرض <span className="font-extrabold text-ink">{shownFrom.toLocaleString("en-US")}</span>–
                    <span className="font-extrabold text-ink">{shownTo.toLocaleString("en-US")}</span> من أصل{" "}
                    <span className="font-extrabold text-ink">{result.meta.total.toLocaleString("en-US")}</span> عقار
                  </>
                ) : (
                  "لا توجد نتائج"
                )}
                {current.q && (
                  <span className="mr-2 inline-flex items-center gap-1 rounded-lg bg-brand-soft px-2 py-0.5 text-[12px] font-bold text-brand-dark">
                    البحث: {current.q}
                  </span>
                )}
              </div>

              <SortSelect current={current} options={SORT_OPTIONS} />
            </div>

            {result.data.length === 0 ? (
              <EmptyState
                icon={<SearchX className="size-8" />}
                title="لم نعثر على عقارات مطابقة"
                description="جرّب تعديل الفلاتر أو إعادة ضبطها لعرض جميع العقارات المتاحة. يمكنك أيضاً التواصل معنا عبر واتساب وسنساعدك بالبحث."
                action={
                  <Link href="/properties" className="btn btn-primary">
                    <RotateCcw className="size-4" />
                    إعادة ضبط الفلاتر
                  </Link>
                }
              />
            ) : (
              <>
                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                  {result.data.map((p) => (
                    <PropertyCard key={p.id} property={p} settings={settings} />
                  ))}
                </div>

                <Pagination meta={result.meta} basePath="/properties" params={current} />
              </>
            )}
          </div>
        </div>
      </section>
    </>
  );
}
