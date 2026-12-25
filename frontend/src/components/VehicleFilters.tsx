"use client";

import { useState, useTransition, type FormEvent } from "react";
import { useDesign } from "./StoreDesign";
import { useRouter } from "@/components/StoreLink";
import { SlidersHorizontal, RotateCcw, Search, ChevronDown } from "lucide-react";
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
      <label htmlFor={`vf-${name}`} className="label">
        {label}
      </label>
      <select id={`vf-${name}`} name={name} defaultValue={defaultValue || ""} className="field">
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

/** لوحة فلاتر «سيارات للبيع» — تقرأ القيم من رابط الصفحة وتدفع الفلاتر الجديدة إليه */
export function VehicleFilters({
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
  const [purpose, setPurpose] = useState(current.listing_type || "");
  const [brand, setBrand] = useState(current.brand || "");
  const [model, setModel] = useState(current.model || "");

  const activeCount = Object.keys(current).filter((k) => !["page", "sort", "q"].includes(k) && current[k]).length;

  const selectedBrand = filters.vehicle_brands.find((b) => b.slug === brand);
  const modelOptions: SelectOption[] = selectedBrand
    ? selectedBrand.models.map((m) => ({ value: m.slug, label: m.name_ar }))
    : filters.vehicle_brands.flatMap((b) => b.models.map((m) => ({ value: m.slug, label: `${b.name_ar} ${m.name_ar}` })));

  const yearOptions = filters.vehicle_years.map((y) => ({ value: String(y), label: String(y) }));

  // قيمة المنطقة الافتراضية = "المحافظة|المنطقة"
  const defaultArea = (() => {
    if (!current.area) return "";
    const gov = current.governorate ? filters.governorates.find((g) => g.slug === current.governorate) : null;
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

    // العملة لا معنى لها بدون حد سعري (السيارات المخفية السعر مستثناة تلقائياً عند تحديد السعر)
    if (!sp.get("min_price") && !sp.get("max_price")) sp.delete("currency");

    if (current.sort) sp.set("sort", current.sort);

    const qs = sp.toString();
    setOpen(false);
    startTransition(() => router.push(qs ? `/cars?${qs}` : "/cars"));
  }

  function reset() {
    setOpen(false);
    startTransition(() => router.push("/cars"));
  }

  return (
    <form onSubmit={onSubmit} className="card overflow-hidden" aria-label="فلترة السيارات">
      {/* رأس اللوحة (زر للجوال) */}
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-expanded={open}
        className={cn("flex w-full items-center justify-between gap-2 px-4 py-3.5 text-start",!luxury&&"lg:pointer-events-none")}
      >
        <span className="flex items-center gap-2 text-[15px] font-extrabold text-ink">
          <SlidersHorizontal className="size-4 text-brand" />
          تصفية السيارات
          {activeCount > 0 && (
            <span className="grid min-w-5 place-items-center rounded-full bg-brand px-1.5 text-[11px] font-extrabold leading-5 text-white">
              {activeCount}
            </span>
          )}
        </span>
        <span className="flex items-center gap-2">
          <span className="text-[11.5px] font-semibold text-ink/45">{total} سيارة</span>
          <ChevronDown className={cn("size-4 text-ink/50 transition-transform", !luxury&&"lg:hidden", open && "rotate-180")} />
        </span>
      </button>

      <div className={cn("border-t border-line px-4 pb-4 pt-4", open ? "block" : luxury?"hidden":"hidden lg:block")}>
        <div className="space-y-4">
          <label className="label">الغرض
            <select className="field" name="listing_type" value={purpose} onChange={event => setPurpose(event.target.value)}>
              <option value="">كل السيارات</option>
              <option value="sale">للبيع</option>
              <option value="rent">للإيجار</option>
            </select>
          </label>
          {purpose === "rent" && <label className="label">فترة الإيجار
            <select className="field" name="rent_period" defaultValue={current.rent_period || ""}>
              <option value="">كل الفترات</option>
              <option value="hour">ساعة</option><option value="day">يوم</option>
              <option value="week">أسبوع</option><option value="month">شهر</option><option value="year">سنة</option>
            </select>
          </label>}
          {/* البحث النصي */}
          <div>
            <label htmlFor="vf-q" className="label">
              البحث بالكلمات المفتاحية
            </label>
            <div className="relative">
              <Search className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-ink/35" />
              <input
                id="vf-q"
                name="q"
                type="search"
                defaultValue={current.q || ""}
                placeholder="رقم السيارة، الماركة، الموديل، اللون..."
                className="field pr-9"
              />
            </div>
          </div>

          {/* الماركة والموديل */}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label htmlFor="vf-brand" className="label">
                الماركة
              </label>
              <select
                id="vf-brand"
                name="brand"
                value={brand}
                onChange={(e) => {
                  setBrand(e.target.value);
                  setModel("");
                }}
                className="field"
              >
                <option value="">جميع الماركات</option>
                {filters.vehicle_brands.map((b) => (
                  <option key={b.id} value={b.slug}>
                    {b.name_ar}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label htmlFor="vf-model" className="label">
                الموديل
              </label>
              <select
                id="vf-model"
                name="model"
                value={model}
                onChange={(e) => setModel(e.target.value)}
                className="field"
              >
                <option value="">جميع الموديلات</option>
                {modelOptions.map((o) => (
                  <option key={o.value} value={o.value}>
                    {o.label}
                  </option>
                ))}
              </select>
            </div>
          </div>

          {/* الحالة */}
          <div className="rounded-xl bg-brand-soft/70 p-3">
            <SelectField
              label="حالة السيارة"
              name="condition"
              defaultValue={current.condition}
              placeholder="جديد ومستعمل"
              options={filters.vehicle_conditions}
            />
          </div>

          {/* الموقع */}
          <div className="grid grid-cols-1 gap-3">
            <SelectField
              label="المحافظة"
              name="governorate"
              defaultValue={current.governorate}
              placeholder="جميع المحافظات"
              options={filters.governorates.map((g) => ({ value: g.slug, label: g.name_ar }))}
            />
            <div>
              <label htmlFor="vf-area" className="label">
                المنطقة
              </label>
              <select id="vf-area" name="area" defaultValue={defaultArea} className="field">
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

          {/* سنة الصنع */}
          <div className="grid grid-cols-2 gap-3">
            <SelectField
              label="سنة الصنع من"
              name="year_from"
              defaultValue={current.year_from}
              placeholder="الأقدم"
              options={yearOptions}
            />
            <SelectField
              label="سنة الصنع إلى"
              name="year_to"
              defaultValue={current.year_to}
              placeholder="الأحدث"
              options={yearOptions}
            />
          </div>

          {/* المواصفات */}
          <div className="grid grid-cols-2 gap-3">
            <SelectField
              label="ناقل الحركة"
              name="transmission"
              defaultValue={current.transmission}
              placeholder="الكل"
              options={filters.vehicle_transmissions}
            />
            <SelectField
              label="نوع الوقود"
              name="fuel_type"
              defaultValue={current.fuel_type}
              placeholder="الكل"
              options={filters.vehicle_fuels}
            />
          </div>
          <SelectField
            label="نوع الهيكل"
            name="body_type"
            defaultValue={current.body_type}
            placeholder="جميع الأنواع"
            options={filters.vehicle_body_types}
          />

          {/* السعر */}
          <div>
            <label className="label">السعر</label>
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
                step={500}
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
                step={500}
                inputMode="numeric"
                defaultValue={current.max_price || ""}
                placeholder="إلى"
                aria-label="السعر إلى"
                className="field"
              />
            </div>
            <p className="mt-1.5 text-[11px] leading-5 text-ink/45">
              عند تحديد مبلغ تُستثنى السيارات التي سعرها «عند التواصل».
            </p>
          </div>

          {/* الممشى */}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label htmlFor="vf-min_mileage" className="label">
                الممشى من (كم)
              </label>
              <input
                id="vf-min_mileage"
                name="min_mileage"
                type="number"
                min={0}
                inputMode="numeric"
                defaultValue={current.min_mileage || ""}
                placeholder="0"
                className="field"
              />
            </div>
            <div>
              <label htmlFor="vf-max_mileage" className="label">
                الممشى إلى (كم)
              </label>
              <input
                id="vf-max_mileage"
                name="max_mileage"
                type="number"
                min={0}
                inputMode="numeric"
                defaultValue={current.max_mileage || ""}
                placeholder="مثال: 100000"
                className="field"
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
