"use client";

import { useState, useTransition, type FormEvent } from "react";
import { useDesign } from "./StoreDesign";
import { useRouter } from "@/components/StoreLink";
import { SlidersHorizontal, RotateCcw, Search, ChevronDown, ArrowUpDown } from "lucide-react";
import type { Filters } from "@/lib/types";
import { cn } from "@/lib/utils";

interface SelectOption {
  value: string;
  label: string;
}

function SelectField({
  label,
  name,
  defaultValue,
  placeholder,
  options,
}: {
  label: string;
  name: string;
  defaultValue?: string;
  placeholder: string;
  options: SelectOption[];
}) {
  return (
    <div>
      <label htmlFor={`f-${name}`} className="label">
        {label}
      </label>
      <select id={`f-${name}`} name={name} defaultValue={defaultValue || ""} className="field">
        <option value="">{placeholder}</option>
        {options.map((o) => (
          <option key={o.value} value={o.value}>
            {o.label}
          </option>
        ))}
      </select>
    </div>
  );
}

function CheckPill({ name, label, defaultChecked }: { name: string; label: string; defaultChecked: boolean }) {
  return (
    <label className="checkbox-pill">
      <input type="checkbox" name={name} value="1" defaultChecked={defaultChecked} />
      <span>{label}</span>
    </label>
  );
}

/** لوحة فلاتر العقارات — تقرأ القيم من رابط الصفحة وتدفع الفلاتر الجديدة إليه */
export function PropertyFilters({
  filters,
  current,
  total,
  defaultCurrency = "USD",
}: {
  filters: Filters;
  current: Record<string, string>;
  total: number;
  defaultCurrency?: string;
}) {
  const router = useRouter();
  const [pending, startTransition] = useTransition();
  const luxury = useDesign()==="luxury";
  const [open, setOpen] = useState(false);

  const activeCount = Object.keys(current).filter((k) => !["page", "sort", "q"].includes(k) && current[k]).length;

  // قيمة المنطقة الافتراضية = "المحافظة|المنطقة"
  const defaultArea = (() => {
    if (!current.area) return "";
    const gov = current.governorate
      ? filters.governorates.find((g) => g.slug === current.governorate)
      : null;
    const candidates = gov ? [gov] : filters.governorates;
    for (const g of candidates) {
      if (g.areas.some((a) => a.slug === current.area)) return `${g.slug}|${current.area}`;
    }
    return "";
  })();

  function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    const sp = new URLSearchParams();
    const areaRaw = String(fd.get("area") || "");

    for (const [key, raw] of fd.entries()) {
      if (key === "area") continue;
      const value = String(raw).trim();
      if (!value) continue;
      sp.set(key, value);
    }

    if (areaRaw) {
      const [govSlug, areaSlug] = areaRaw.split("|");
      if (govSlug) sp.set("governorate", govSlug);
      if (areaSlug) sp.set("area", areaSlug);
    }

    if (current.sort) sp.set("sort", current.sort);

    const qs = sp.toString();
    setOpen(false);
    startTransition(() => router.push(qs ? `/properties?${qs}` : "/properties"));
  }

  function reset() {
    setOpen(false);
    startTransition(() => router.push("/properties"));
  }

  return (
    <form onSubmit={onSubmit} className="card overflow-hidden" aria-label="فلترة العقارات">
      {/* رأس اللوحة (زر للجوال) */}
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-expanded={open}
        className={cn("flex w-full items-center justify-between gap-2 px-4 py-3.5 text-start",!luxury&&"lg:pointer-events-none")}
      >
        <span className="flex items-center gap-2 text-[15px] font-extrabold text-ink">
          <SlidersHorizontal className="size-4 text-brand" />
          تصفية النتائج
          {activeCount > 0 && (
            <span className="grid min-w-5 place-items-center rounded-full bg-brand px-1.5 text-[11px] font-extrabold leading-5 text-white">
              {activeCount}
            </span>
          )}
        </span>
        <span className="flex items-center gap-2">
          <span className="text-[11.5px] font-semibold text-ink/45">{total} عقار</span>
          <ChevronDown className={cn("size-4 text-ink/50 transition-transform", !luxury&&"lg:hidden", open && "rotate-180")} />
        </span>
      </button>

      <div className={cn("border-t border-line px-4 pb-4 pt-4", open ? "block" : luxury?"hidden":"hidden lg:block")}>
        <div className="space-y-4">
          {/* البحث النصي */}
          <div>
            <label htmlFor="f-q" className="label">
              البحث بالكلمات المفتاحية
            </label>
            <div className="relative">
              <Search className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-ink/35" />
              <input
                id="f-q"
                name="q"
                type="search"
                defaultValue={current.q || ""}
                placeholder="رقم العقار، العنوان، الوصف..."
                className="field pr-9"
              />
            </div>
          </div>

          <SelectField
            label="نوع العرض"
            name="listing_type"
            defaultValue={current.listing_type}
            placeholder="بيع وإيجار"
            options={filters.listing_types}
          />

          <SelectField
            label="نوع العقار"
            name="property_type"
            defaultValue={current.property_type}
            placeholder="جميع الأنواع"
            options={filters.property_types.map((t) => ({ value: t.slug, label: t.name_ar }))}
          />

          <div className="grid grid-cols-1 gap-3">
            <SelectField
              label="المحافظة"
              name="governorate"
              defaultValue={current.governorate}
              placeholder="جميع المحافظات"
              options={filters.governorates.map((g) => ({ value: g.slug, label: g.name_ar }))}
            />

            <div>
              <label htmlFor="f-area" className="label">
                المنطقة
              </label>
              <select id="f-area" name="area" defaultValue={defaultArea} className="field">
                <option value="">جميع المناطق</option>
                {filters.governorates.map((g) => (
                  <optgroup key={g.id} label={g.name_ar}>
                    {g.areas.map((a) => (
                      <option key={a.id} value={`${g.slug}|${a.slug}`}>
                        {a.name_ar}
                      </option>
                    ))}
                  </optgroup>
                ))}
              </select>
            </div>
          </div>

          {/* نوع الملكية — حقل جوهري في الموقع */}
          <div className="rounded-xl bg-brand-soft/70 p-3">
            <SelectField
              label="نوع الملكية (الفراغ)"
              name="ownership_type"
              defaultValue={current.ownership_type}
              placeholder="جميع أنواع الملكية"
              options={filters.ownership_types}
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <SelectField
              label="الإكساء"
              name="finishing"
              defaultValue={current.finishing}
              placeholder="الكل"
              options={filters.finishings}
            />
            <SelectField
              label="الاتجاه"
              name="orientation"
              defaultValue={current.orientation}
              placeholder="الكل"
              options={filters.orientations}
            />
            <SelectField
              label="المصعد"
              name="elevator"
              defaultValue={current.elevator}
              placeholder="الكل"
              options={filters.elevators}
            />
            <SelectField
              label="طريقة الدفع"
              name="payment_method"
              defaultValue={current.payment_method}
              placeholder="الكل"
              options={filters.payment_methods}
            />
          </div>

          {/* السعر */}
          <div>
            <label className="label">السعر (اختياري)</label>
            <div className="grid grid-cols-3 gap-2">
              <select
                name="currency"
                defaultValue={current.currency || defaultCurrency}
                aria-label="العملة"
                className="field !px-2.5"
              >
                {filters.currencies.map((c) => (
                  <option key={c.value} value={c.value}>
                    {c.symbol} — {c.label}
                  </option>
                ))}
              </select>
              <input
                name="min_price"
                type="number"
                min={0}
                step={1000}
                inputMode="numeric"
                defaultValue={current.min_price || ""}
                placeholder="من"
                aria-label="السعر من"
                className="field"
              />
              <input
                name="max_price"
                type="number"
                min={0}
                step={1000}
                inputMode="numeric"
                defaultValue={current.max_price || ""}
                placeholder="إلى"
                aria-label="السعر إلى"
                className="field"
              />
            </div>
            <p className="mt-1.5 text-[11px] leading-5 text-ink/45">
              عند تحديد مبلغ محدد تُستثنى العقارات التي سعرها «عند التواصل».
            </p>
          </div>

          {/* المساحة والغرف */}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label htmlFor="f-min_area" className="label">
                المساحة من (م²)
              </label>
              <input
                id="f-min_area"
                name="min_area"
                type="number"
                min={0}
                inputMode="numeric"
                defaultValue={current.min_area || ""}
                placeholder="مثال: 80"
                className="field"
              />
            </div>
            <div>
              <label htmlFor="f-max_area" className="label">
                المساحة إلى (م²)
              </label>
              <input
                id="f-max_area"
                name="max_area"
                type="number"
                min={0}
                inputMode="numeric"
                defaultValue={current.max_area || ""}
                placeholder="مثال: 200"
                className="field"
              />
            </div>
            <SelectField
              label="غرف النوم (الحد الأدنى)"
              name="min_bedrooms"
              defaultValue={current.min_bedrooms}
              placeholder="الكل"
              options={[1, 2, 3, 4, 5].map((n) => ({ value: String(n), label: `${n}+` }))}
            />
            <SelectField
              label="الحمامات (الحد الأدنى)"
              name="min_bathrooms"
              defaultValue={current.min_bathrooms}
              placeholder="الكل"
              options={[1, 2, 3, 4].map((n) => ({ value: String(n), label: `${n}+` }))}
            />
          </div>

          {/* المزايا */}
          <div>
            <span className="label">مزايا إضافية</span>
            <div className="flex flex-wrap gap-2">
              <CheckPill name="furnished" label="مفروش" defaultChecked={current.furnished === "1"} />
              <CheckPill name="has_solar" label="طاقة شمسية" defaultChecked={current.has_solar === "1"} />
              <CheckPill name="has_water_well" label="بئر ماء" defaultChecked={current.has_water_well === "1"} />
              <CheckPill name="has_mains_water" label="مياه نظامية" defaultChecked={current.has_mains_water === "1"} />
              <CheckPill
                name="suitable_for_diaspora"
                label="مناسب للمغتربين"
                defaultChecked={current.suitable_for_diaspora === "1"}
              />
            </div>
          </div>
        </div>

        <div className="mt-5 flex gap-2">
          <button type="submit" disabled={pending} className="btn btn-primary flex-1">
            <Search className="size-4" />
            {pending ? "جارٍ التطبيق..." : "تطبيق الفلاتر"}
          </button>
          <button
            type="button"
            onClick={reset}
            disabled={pending}
            className="btn btn-outline !px-3"
            aria-label="إعادة ضبط الفلاتر"
            title="إعادة ضبط الفلاتر"
          >
            <RotateCcw className="size-4" />
          </button>
        </div>
      </div>
    </form>
  );
}

/** قائمة ترتيب النتائج — تطبّق فوراً عند التغيير */
export function SortSelect({
  current,
  options,
  basePath = "/properties",
}: {
  current: Record<string, string>;
  options: { value: string; label: string }[];
  basePath?: string;
}) {
  const router = useRouter();
  const [pending, startTransition] = useTransition();

  function onChange(value: string) {
    const sp = new URLSearchParams();

    for (const [k, v] of Object.entries(current)) {
      if (!v || k === "page" || k === "sort") continue;
      sp.set(k, v);
    }

    if (value && value !== "newest") sp.set("sort", value);

    const qs = sp.toString();
    startTransition(() => router.push(qs ? `${basePath}?${qs}` : basePath, { scroll: false }));
  }

  return (
    <div className="relative">
      <ArrowUpDown className="pointer-events-none absolute right-3 top-1/2 size-3.5 -translate-y-1/2 text-ink/40" />
      <select
        aria-label="ترتيب النتائج"
        defaultValue={current.sort || "newest"}
        onChange={(e) => onChange(e.target.value)}
        disabled={pending}
        className="field !w-auto !py-2 pr-8 text-[13px] font-bold"
      >
        {options.map((o) => (
          <option key={o.value} value={o.value}>
            {o.label}
          </option>
        ))}
      </select>
    </div>
  );
}
