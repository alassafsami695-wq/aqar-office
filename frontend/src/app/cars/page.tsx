import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import { SearchX, RotateCcw, Car, Banknote, BadgeCheck } from "lucide-react";
import { getSite, getVehicles } from "@/lib/api";
import { VEHICLE_SORT_OPTIONS, waLink } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { SortSelect } from "@/components/PropertyFilters";
import { VehicleFilters } from "@/components/VehicleFilters";
import { VehicleCard } from "@/components/VehicleCard";
import { Pagination } from "@/components/Pagination";
import { EmptyState } from "@/components/SectionHeading";

export const metadata: Metadata = {
  title: "سيارات للبيع والإيجار — جديد ومستعمل",
  description:
    "تصفّح سيارات للبيع والإيجار جديدة ومستعملة في سوريا: جميع الماركات والموديلات، مع فلاتر حسب الماركة والموديل والسنة والممشى وناقل الحركة ونوع الوقود والهيكل والسعر.",
};

type SearchParams = Promise<Record<string, string | string[] | undefined>>;

const ALLOWED_KEYS = [
  "q",
  "listing_type",
  "rent_period",
  "brand",
  "model",
  "governorate",
  "area",
  "condition",
  "transmission",
  "fuel_type",
  "body_type",
  "currency",
  "is_featured",
  "negotiable",
  "min_price",
  "max_price",
  "min_mileage",
  "max_mileage",
  "year_from",
  "year_to",
  "sort",
  "page",
] as const;

function first(value: string | string[] | undefined): string {
  return (Array.isArray(value) ? value[0] : value) ?? "";
}

export default async function CarsPage({ searchParams }: { searchParams: SearchParams }) {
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

  const [site, result] = await Promise.all([getSite(), getVehicles(query)]);
  if (!sectionEnabled(site.settings, "/cars")) notFound();
  const { settings, filters } = site;

  const selectedBrand = filters.vehicle_brands.find((b) => b.slug === current.brand);
  const selectedModel = selectedBrand?.models.find((m) => m.slug === current.model)
    || (current.model ? filters.vehicle_brands.flatMap((b) => b.models).find((m) => m.slug === current.model) : undefined);
  const govName = filters.governorates.find((g) => g.slug === current.governorate)?.name_ar;
  const areaName = govName
    ? filters.governorates.find((g) => g.slug === current.governorate)?.areas.find((a) => a.slug === current.area)?.name_ar
    : filters.governorates.flatMap((g) => g.areas).find((a) => a.slug === current.area)?.name_ar;

  const conditionHeading =
    current.condition === "new"
      ? "سيارات جديدة"
      : current.condition === "used"
        ? "سيارات مستعملة"
        : null;
  let heading = (conditionHeading || "سيارات") + (current.listing_type === "rent" ? " للإيجار" : current.listing_type === "sale" ? " للبيع" : " للبيع والإيجار");
  if (selectedBrand) heading += ` — ${selectedBrand.name_ar}`;
  if (selectedModel) heading += ` ${selectedModel.name_ar}`;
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
            ? `${result.meta.total} سيارة متاحة لدى ${settings.office_name} — جديدة ومستعملة بأسعار واضحة ومواصفات كاملة.`
            : "ابحث بين السيارات المتاحة (جديد ومستعمل) حسب الماركة والموديل والسنة والممشى والمواصفات والسعر."
        }
        crumbs={[{ label: "سيارات للبيع والإيجار" }]}
      >
        <div className="mt-5 flex flex-wrap items-center gap-2.5 text-[12px] font-bold">
          <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
            <Car className="size-3.5 text-accent" />
            جديد ومستعمل
          </span>
          <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
            <Banknote className="size-3.5 text-accent" />
            بيع وإيجار
          </span>
          <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
            <BadgeCheck className="size-3.5 text-accent" />
            جميع الماركات
          </span>
          <Link
            href="/cars/sold"
            className="link-arrow !text-accent hover:!text-white"
          >
            أرشيف السيارات المباعة
          </Link>
        </div>
      </PageHeader>

      <section className="store-cars section !pt-8">
        <div className="container-app grid items-start gap-6 lg:grid-cols-12">
          {/* الفلاتر */}
          <aside className="lg:col-span-4 xl:col-span-3">
            <div className="lg:sticky lg:top-24">
              <VehicleFilters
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
                    <span className="font-extrabold text-ink">{result.meta.total.toLocaleString("en-US")}</span> سيارة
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

              <SortSelect current={current} options={VEHICLE_SORT_OPTIONS} basePath="/cars" />
            </div>

            {result.data.length === 0 ? (
              <EmptyState
                icon={<SearchX className="size-8" />}
                title="لم نعثر على سيارات مطابقة"
                description="جرّب تعديل الفلاتر أو إعادة ضبطها لعرض جميع السيارات المتاحة. يمكنك أيضاً التواصل معنا عبر واتساب وسنساعدك بالبحث عن السيارة المناسبة."
                action={
                  <div className="flex flex-wrap justify-center gap-2">
                    <Link href="/cars" className="btn btn-primary">
                      <RotateCcw className="size-4" />
                      إعادة ضبط الفلاتر
                    </Link>
                    <a
                      href={waLink(
                        settings.whatsapp_number,
                        `مرحباً ${settings.office_name}، أبحث عن سيارة وأرغب بمساعدتكم.`,
                      )}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="btn btn-whatsapp"
                    >
                      اطلب مساعدتنا
                    </a>
                  </div>
                }
              />
            ) : (
              <>
                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                  {result.data.map((v) => (
                    <VehicleCard key={v.id} vehicle={v} settings={settings} />
                  ))}
                </div>

                <Pagination meta={result.meta} basePath="/cars" params={current} />
              </>
            )}
          </div>
        </div>
      </section>
    </>
  );
}
