"use client";

import { storePath } from "@/lib/store-path";
import { useEffect, useState, type ReactNode } from "react";
import Link from "@/components/StoreLink";
import Image from "next/image";
import { Scale, X, Trash2, ArrowLeft, Plus, Info } from "lucide-react";
import type { PropertyCardData } from "@/lib/types";
import { formatInt } from "@/lib/utils";
import { useApp } from "./AppProviders";
import { EmptyState } from "./SectionHeading";

interface Row {
  label: string;
  render: (p: PropertyCardData) => ReactNode;
}

const dash = <span className="text-ink/30">—</span>;

function floorText(p: PropertyCardData): ReactNode {
  if (p.floor === null || p.floor === undefined) return dash;
  const base = p.floor === 0 ? "الطابق الأرضي" : `الطابق ${p.floor}`;
  return p.floors_count ? `${base} من ${p.floors_count}` : base;
}

const ROWS: Row[] = [
  {
    label: "السعر",
    render: (p) =>
      p.price_hidden || !p.price_formatted ? (
        <span className="chip bg-accent-soft text-accent-dark">السعر عند التواصل</span>
      ) : (
        <span className="text-[15px] font-extrabold text-brand-dark">{p.price_formatted}</span>
      ),
  },
  { label: "نوع العرض", render: (p) => p.listing_type_label || dash },
  { label: "نوع العقار", render: (p) => p.property_type?.name_ar || dash },
  {
    label: "الموقع",
    render: (p) => {
      const loc = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");
      return loc || dash;
    },
  },
  { label: "المساحة", render: (p) => (p.area_sqm !== null ? `${formatInt(p.area_sqm)} م²` : dash) },
  { label: "غرف النوم", render: (p) => p.bedrooms ?? dash },
  { label: "الحمامات", render: (p) => p.bathrooms ?? dash },
  { label: "الطابق", render: floorText },
  {
    label: "نوع الملكية",
    render: (p) =>
      p.ownership_type_label ? (
        <span className="font-bold text-brand-dark">{p.ownership_type_label}</span>
      ) : (
        dash
      ),
  },
  { label: "الإكساء", render: (p) => p.finishing_label || dash },
  { label: "مفروش", render: (p) => (p.furnished ? "نعم" : "لا") },
  { label: "الاتجاه", render: (p) => p.orientation_label || dash },
  { label: "المصعد", render: (p) => p.elevator_label || dash },
  {
    label: "الطاقة الشمسية",
    render: (p) => (p.has_solar ? (p.solar_amps ? `نعم — ${p.solar_amps} أمبير` : "نعم") : "لا"),
  },
  { label: "بئر ماء", render: (p) => (p.has_water_well ? "نعم" : "لا") },
  { label: "مياه الشبكة", render: (p) => (p.has_mains_water ? "نعم" : "لا") },
  { label: "مناسب للمغتربين", render: (p) => (p.suitable_for_diaspora ? "نعم" : "لا") },
  { label: "طريقة الدفع", render: (p) => p.payment_method_label || dash },
  {
    label: "حالة العقار",
    render: (p) => (
      <span
        className={
          p.is_sold
            ? "chip bg-ink/85 text-white"
            : p.status === "reserved"
              ? "chip bg-amber-500 text-white"
              : "chip bg-emerald-50 text-emerald-700"
        }
      >
        {p.status_label}
      </span>
    ),
  },
];

export function CompareTable() {
  const { compare, removeCompare, clearCompare, ready } = useApp();
  const [items, setItems] = useState<PropertyCardData[]>([]);
  const [loading, setLoading] = useState(false);

  const idsKey = compare.join(",");

  useEffect(() => {
    if (!ready) return;

    if (compare.length === 0) {
      setItems([]);
      setLoading(false);
      return;
    }

    let cancelled = false;
    setLoading(true);

    (async () => {
      try {
        const res = await fetch(storePath(`/api/v1/properties?ids=${idsKey}&per_page=30`), {
          headers: { Accept: "application/json" },
        });
        const json = res.ok ? await res.json() : null;
        const list: PropertyCardData[] = Array.isArray(json?.data) ? json.data : [];
        if (cancelled) return;

        // الحفاظ على ترتيب اختيار المستخدم
        const ordered = compare
          .map((id) => list.find((p) => p.id === id))
          .filter((p): p is PropertyCardData => Boolean(p));
        setItems(ordered);
      } catch {
        if (!cancelled) setItems([]);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();

    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [idsKey, ready]);

  if (!ready) {
    return <div className="card h-64 animate-pulse bg-white/60" aria-hidden="true" />;
  }

  if (compare.length === 0) {
    return (
      <EmptyState
        icon={<Scale className="size-8" />}
        title="قائمة المقارنة فارغة"
        description="أضف حتى 3 عقارات إلى المقارنة من خلال زرّ الميزان في بطاقات العقارات، ثم قارن بينها هنا في جدول واحد واضح."
        action={
          <Link href="/properties" className="btn btn-primary">
            تصفّح العقارات
            <ArrowLeft className="size-4" />
          </Link>
        }
      />
    );
  }

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p className="flex items-center gap-2 text-[13px] text-ink/60">
          <Info className="size-4 text-accent" />
          مقارنة {items.length || compare.length} من العقارات — يمكنك إضافة حتى 3 عقارات.
        </p>
        <div className="flex items-center gap-2">
          <Link href="/properties" className="btn btn-outline btn-sm">
            <Plus className="size-4" />
            إضافة عقار آخر
          </Link>
          <button type="button" onClick={clearCompare} className="btn btn-ghost btn-sm !text-rose-600 hover:!bg-rose-50">
            <Trash2 className="size-4" />
            مسح الكل
          </button>
        </div>
      </div>

      {loading && items.length === 0 ? (
        <div className="card h-80 animate-pulse bg-white/60" aria-hidden="true" />
      ) : items.length === 0 ? (
        <EmptyState
          icon={<Scale className="size-8" />}
          title="تعذّر تحميل العقارات المختارة"
          description="قد تكون بعض العقارات لم تعد متاحة. أعد اختيار العقارات من صفحة العقارات."
          action={
            <Link href="/properties" className="btn btn-primary">
              تصفّح العقارات
            </Link>
          }
        />
      ) : (
        <div className="card overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full min-w-[760px] border-collapse text-start text-[13.5px]">
              <thead>
                <tr>
                  <th
                    scope="col"
                    className="sticky right-0 z-10 w-36 border-b border-line bg-sand px-4 py-4 text-start align-bottom text-xs font-extrabold text-ink/55"
                  >
                    المواصفات
                  </th>
                  {items.map((p) => (
                    <th key={p.id} scope="col" className="min-w-[230px] border-b border-line bg-white p-4 text-start align-top font-normal">
                      <div className="relative">
                        <button
                          type="button"
                          onClick={() => removeCompare(p.id)}
                          aria-label={`إزالة ${p.title} من المقارنة`}
                          title="إزالة من المقارنة"
                          className="absolute left-2 top-2 z-10 grid size-8 place-items-center rounded-full bg-white/95 text-ink/60 shadow-md transition-colors hover:bg-rose-500 hover:text-white"
                        >
                          <X className="size-4" />
                        </button>
                        <Link
                          href={`/property/${p.code}`}
                          className="group block w-[250px] max-w-full overflow-hidden rounded-xl border border-line"
                        >
                          <span className="relative block aspect-[4/3] bg-brand-tint">
                            {p.cover?.thumb || p.cover?.large ? (
                              <Image
                                src={p.cover.thumb || p.cover.large || ""}
                                alt={p.title}
                                fill
                                sizes="240px"
                                className="object-cover transition-transform duration-300 group-hover:scale-105"
                              />
                            ) : null}
                          </span>
                        </Link>
                        <Link
                          href={`/property/${p.code}`}
                          className="mt-3 line-clamp-2 block text-[14px] font-extrabold leading-7 text-ink hover:text-brand"
                        >
                          {p.title}
                        </Link>
                        <span className="mt-1 block font-mono text-[11px] text-ink/45" dir="ltr">
                          {p.code}
                        </span>
                      </div>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {ROWS.map((row, idx) => (
                  <tr key={row.label} className={idx % 2 === 0 ? "bg-white" : "bg-sand/40"}>
                    <th
                      scope="row"
                      className={`sticky right-0 z-10 border-b border-line px-4 py-3 text-start text-xs font-extrabold text-ink/60 ${
                        idx % 2 === 0 ? "bg-white" : "bg-sand"
                      }`}
                    >
                      {row.label}
                    </th>
                    {items.map((p) => (
                      <td key={p.id} className="border-b border-line px-4 py-3 align-middle font-semibold text-ink/80">
                        {row.render(p)}
                      </td>
                    ))}
                  </tr>
                ))}
                <tr>
                  <th scope="row" className="sticky right-0 z-10 bg-white px-4 py-4" />
                  {items.map((p) => (
                    <td key={p.id} className="px-4 py-4">
                      <Link href={`/property/${p.code}`} className="btn btn-primary btn-sm">
                        عرض التفاصيل
                        <ArrowLeft className="size-3.5" />
                      </Link>
                    </td>
                  ))}
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      )}

      {items.some((p) => p.price_hidden) && (
        <p className="mt-4 text-center text-xs leading-6 text-ink/50">
          ملاحظة: العقارات التي يظهر سعرها «السعر عند التواصل» لم يُعلن سعرها — تواصل معنا عبر واتساب لمعرفته.
        </p>
      )}
    </div>
  );
}
