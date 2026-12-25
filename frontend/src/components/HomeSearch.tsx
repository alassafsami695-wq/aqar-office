"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "@/components/StoreLink";
import { Search } from "lucide-react";
import type { Filters } from "@/lib/types";
import { cn } from "@/lib/utils";

/** مربع البحث الرئيسي في الصفحة الرئيسية */
export function HomeSearch({ filters, properties = true, vehicles = true }: { filters: Filters; properties?: boolean; vehicles?: boolean }) {
  const router = useRouter();
  const [listingType, setListingType] = useState(properties ? "" : "cars");
  const [propertyType, setPropertyType] = useState("");
  const [brand, setBrand] = useState("");
  const [governorate, setGovernorate] = useState("");
  const [q, setQ] = useState("");

  const isCars = listingType === "cars" || listingType === "cars-rent";

  const tabs = [
    { value: "", label: "كل العقارات" },
    { value: "sale", label: "للبيع" },
    { value: "rent", label: "للإيجار" },
    { value: "cars", label: "سيارات للبيع" },
    { value: "cars-rent", label: "سيارات للإيجار" },
  ].filter(tab => tab.value.startsWith("cars") ? vehicles : properties);

  function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const sp = new URLSearchParams();

    if (isCars) {
      sp.set("listing_type", listingType === "cars-rent" ? "rent" : "sale");
      if (brand) sp.set("brand", brand);
      if (governorate) sp.set("governorate", governorate);
      if (q.trim()) sp.set("q", q.trim());

      const qs = sp.toString();
      router.push(qs ? `/cars?${qs}` : "/cars");
      return;
    }

    if (listingType) sp.set("listing_type", listingType);
    if (propertyType) sp.set("property_type", propertyType);
    if (governorate) sp.set("governorate", governorate);
    if (q.trim()) sp.set("q", q.trim());

    const qs = sp.toString();
    router.push(qs ? `/properties?${qs}` : "/properties");
  }

  return (
    <form
      onSubmit={onSubmit}
      className="rounded-2xl border border-white/60 bg-white/95 p-3 shadow-float backdrop-blur sm:p-4"
      aria-label="البحث عن عقار أو سيارة"
    >
      {/* التبويبات */}
      <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div className="inline-flex flex-wrap rounded-xl bg-sand p-1" role="group" aria-label="نوع البحث">
          {tabs.map((t) => (
            <button
              key={t.value || "all"}
              type="button"
              aria-pressed={listingType === t.value}
              onClick={() => setListingType(t.value)}
              className={cn(
                "rounded-lg px-4 py-1.5 text-[13px] font-extrabold transition-all",
                listingType === t.value
                  ? "bg-brand text-white shadow-[0_6px_14px_-8px_rgb(var(--brand-rgb)/0.9)]"
                  : "text-ink/60 hover:text-brand",
              )}
            >
              {t.label}
            </button>
          ))}
        </div>
        <span className="hidden text-xs font-semibold text-ink/45 sm:block">
          {isCars
            ? "حدّد الماركة أو ابحث باسم الموديل"
            : "ابحث بالتفصيل: النوع، الإكساء، الطاقة، الملكية... في صفحة العقارات"}
        </span>
      </div>

      <div className="grid gap-2.5 lg:grid-cols-12">
        <div className="lg:col-span-3">
          {isCars ? (
            <>
              <label htmlFor="hs-brand" className="sr-only">
                ماركة السيارة
              </label>
              <select
                id="hs-brand"
                value={brand}
                onChange={(e) => setBrand(e.target.value)}
                className="field !h-[46px] font-semibold"
              >
                <option value="">جميع ماركات السيارات</option>
                {filters.vehicle_brands.map((b) => (
                  <option key={b.id} value={b.slug}>
                    {b.name_ar}
                  </option>
                ))}
              </select>
            </>
          ) : (
            <>
              <label htmlFor="hs-type" className="sr-only">
                نوع العقار
              </label>
              <select
                id="hs-type"
                value={propertyType}
                onChange={(e) => setPropertyType(e.target.value)}
                className="field !h-[46px] font-semibold"
              >
                <option value="">جميع أنواع العقارات</option>
                {filters.property_types.map((t) => (
                  <option key={t.id} value={t.slug}>
                    {t.name_ar}
                  </option>
                ))}
              </select>
            </>
          )}
        </div>

        <div className="lg:col-span-3">
          <label htmlFor="hs-gov" className="sr-only">
            المحافظة
          </label>
          <select
            id="hs-gov"
            value={governorate}
            onChange={(e) => setGovernorate(e.target.value)}
            className="field !h-[46px] font-semibold"
          >
            <option value="">جميع المحافظات</option>
            {filters.governorates.map((g) => (
              <option key={g.id} value={g.slug}>
                {g.name_ar}
              </option>
            ))}
          </select>
        </div>

        <div className="lg:col-span-4">
          <label htmlFor="hs-q" className="sr-only">
            كلمة البحث
          </label>
          <div className="relative">
            <Search className="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-ink/35" />
            <input
              id="hs-q"
              type="search"
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder={
                isCars
                  ? "ابحث برقم السيارة أو الماركة أو الموديل أو اللون..."
                  : "ابحث برقم العقار أو المنطقة أو الوصف..."
              }
              className="field !h-[46px] pr-10"
            />
          </div>
        </div>

        <div className="lg:col-span-2">
          <button type="submit" className="btn btn-accent !h-[46px] w-full">
            <Search className="size-4" />
            ابحث الآن
          </button>
        </div>
      </div>
    </form>
  );
}
