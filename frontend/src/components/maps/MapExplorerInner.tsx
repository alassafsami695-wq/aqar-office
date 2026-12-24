"use client";

import { storePath } from "@/lib/store-path";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import Link from "@/components/StoreLink";
import L from "leaflet";
import {
  MapPin,
  Building2,
  Home,
  Loader2,
  ExternalLink,
  RotateCcw,
  ListFilter,
  AlertCircle,
  Crosshair,
} from "lucide-react";
import type { Filters, ProjectCardData, PropertyCardData } from "@/lib/types";
import { cn, formatInt } from "@/lib/utils";
import { pinIcon, esc, TILE_URL, TILE_ATTRIBUTION } from "./pins";

export interface MapExplorerInnerProps {
  filters: Filters;
  initialProperties: PropertyCardData[];
  initialProjects: ProjectCardData[];
}

const SYRIA_CENTER: [number, number] = [35.0, 38.4];

function priceText(p: PropertyCardData): string {
  if (p.price_hidden || !p.price_formatted) return "السعر عند التواصل";

  return p.price_formatted;
}

function propertyPopup(p: PropertyCardData): string {
  const img = p.cover?.thumb || p.cover?.large || "";
  const loc = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");

  return `<div>
    ${
      img
        ? `<a href="${storePath('')}/property/${esc(p.code)}" style="display:block;line-height:0"><img src="${esc(img)}" alt="${esc(p.title)}" style="width:100%;height:118px;object-fit:cover;display:block" loading="lazy"/></a>`
        : ""
    }
    <div style="padding:10px 12px 12px">
      <div style="font-size:10.5px;color:#0b5d4e;font-weight:700">${esc(p.property_type?.name_ar || "عقار")} • <span dir="ltr">${esc(p.code)}</span></div>
      <a href="${storePath('')}/property/${esc(p.code)}" style="display:block;margin-top:3px;font-weight:800;color:#14231f;text-decoration:none;font-size:12.5px;line-height:1.65">${esc(p.title)}</a>
      <div style="margin-top:4px;font-weight:800;color:${p.price_hidden ? "#a07832" : "#09483d"};font-size:12.5px">${esc(priceText(p))}</div>
      <div style="font-size:11px;color:#6b7280;margin-top:2px">${esc(loc)}${p.area_sqm != null ? ` • ${esc(formatInt(p.area_sqm))} م²` : ""}</div>
      <a class="aqar-popup-link" href="${storePath('')}/property/${esc(p.code)}">عرض التفاصيل</a>
    </div>
  </div>`;
}

function projectPopup(p: ProjectCardData): string {
  const img = p.cover?.thumb || p.cover?.large || "";
  const loc = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");

  return `<div>
    ${
      img
        ? `<a href="${storePath('')}/projects/${esc(p.slug)}" style="display:block;line-height:0"><img src="${esc(img)}" alt="${esc(p.title)}" style="width:100%;height:118px;object-fit:cover;display:block" loading="lazy"/></a>`
        : ""
    }
    <div style="padding:10px 12px 12px">
      <div style="font-size:10.5px;color:#a07832;font-weight:800">مشروع عقاري • ${esc(p.status_label)}</div>
      <a href="${storePath('')}/projects/${esc(p.slug)}" style="display:block;margin-top:3px;font-weight:800;color:#14231f;text-decoration:none;font-size:12.5px;line-height:1.65">${esc(p.title)}</a>
      <div style="margin-top:4px;font-weight:800;color:#09483d;font-size:12.5px">${esc(p.price_from_formatted || "السعر عند التواصل")}</div>
      <div style="font-size:11px;color:#6b7280;margin-top:2px">${esc(loc)} • الإنجاز <span dir="ltr">${p.completion_percentage}%</span></div>
      <a class="aqar-popup-link" href="${storePath('')}/projects/${esc(p.slug)}">تفاصيل المشروع</a>
    </div>
  </div>`;
}

/** مستكشف العقارات والمشاريع على الخريطة مع فلاتر فورية */
export default function MapExplorerInner({ filters, initialProperties, initialProjects }: MapExplorerInnerProps) {
  const containerRef = useRef<HTMLDivElement | null>(null);
  const mapRef = useRef<L.Map | null>(null);
  const propLayerRef = useRef<L.LayerGroup | null>(null);
  const projLayerRef = useRef<L.LayerGroup | null>(null);
  const markersRef = useRef<Map<string, L.Marker>>(new Map());

  const [ready, setReady] = useState(false);
  const [listingType, setListingType] = useState("");
  const [governorate, setGovernorate] = useState("");
  const [propertyType, setPropertyType] = useState("");

  const [properties, setProperties] = useState<PropertyCardData[]>(initialProperties);
  const [projects] = useState<ProjectCardData[]>(initialProjects);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [activeKey, setActiveKey] = useState<string | null>(null);
  const [hasInteracted, setHasInteracted] = useState(false);

  // المشاريع الظاهرة حسب فلتر المحافظة
  const visibleProjects = useMemo(
    () =>
      projects.filter(
        (p) =>
          typeof p.latitude === "number" &&
          typeof p.longitude === "number" &&
          (!governorate || p.governorate?.slug === governorate),
      ),
    [projects, governorate],
  );

  // 1) تهيئة الخريطة
  useEffect(() => {
    const el = containerRef.current;
    if (!el || mapRef.current) return;

    const map = L.map(el, { center: SYRIA_CENTER, zoom: 7, scrollWheelZoom: true });
    mapRef.current = map;

    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTRIBUTION }).addTo(map);

    propLayerRef.current = L.layerGroup().addTo(map);
    projLayerRef.current = L.layerGroup().addTo(map);

    setReady(true);
    const markers = markersRef.current;
    const t = window.setTimeout(() => map.invalidateSize(), 250);

    return () => {
      window.clearTimeout(t);
      map.remove();
      mapRef.current = null;
      propLayerRef.current = null;
      projLayerRef.current = null;
      markers.clear();
    };
  }, []);

  // 2) جلب العقارات عند تغيير الفلاتر
  useEffect(() => {
    const controller = new AbortController();
    const sp = new URLSearchParams({ per_page: "48", sort: "newest" });

    if (listingType) sp.set("listing_type", listingType);
    if (governorate) sp.set("governorate", governorate);
    if (propertyType) sp.set("property_type", propertyType);

    setLoading(true);
    setError(null);

    (async () => {
      try {
        const res = await fetch(storePath(`/api/v1/properties?${sp.toString()}`), {
          headers: { Accept: "application/json" },
          signal: controller.signal,
        });

        if (!res.ok) throw new Error("bad status");
        const json = (await res.json()) as { data?: PropertyCardData[] };
        if (controller.signal.aborted) return;

        const list = (Array.isArray(json.data) ? json.data : []).filter(
          (p) => typeof p.latitude === "number" && typeof p.longitude === "number",
        );
        setProperties(list);
        setActiveKey(null);
      } catch {
        if (controller.signal.aborted) return;
        setError("تعذّر تحديث العقارات من الخادم. حاول مجدداً.");
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    })();

    return () => controller.abort();
  }, [listingType, governorate, propertyType]);

  // 3) رسم العلامات على الخريطة
  useEffect(() => {
    const map = mapRef.current;
    const propLayer = propLayerRef.current;
    const projLayer = projLayerRef.current;
    if (!ready || !map || !propLayer || !projLayer) return;

    propLayer.clearLayers();
    projLayer.clearLayers();
    markersRef.current.clear();

    const bounds: [number, number][] = [];

    properties.forEach((p) => {
      if (typeof p.latitude !== "number" || typeof p.longitude !== "number") return;
      const key = `p-${p.id}`;
      const color = p.listing_type === "rent" ? "#c8963e" : "#0b5d4e";
      const marker = L.marker([p.latitude, p.longitude], { icon: pinIcon(color, "home", 34), title: p.title });
      marker.bindPopup(propertyPopup(p));
      marker.on("click", () => setActiveKey(key));
      marker.addTo(propLayer);
      markersRef.current.set(key, marker);
      bounds.push([p.latitude, p.longitude]);
    });

    visibleProjects.forEach((p) => {
      if (typeof p.latitude !== "number" || typeof p.longitude !== "number") return;
      const key = `j-${p.id}`;
      const marker = L.marker([p.latitude, p.longitude], { icon: pinIcon("#14231f", "building", 36), title: p.title });
      marker.bindPopup(projectPopup(p));
      marker.on("click", () => setActiveKey(key));
      marker.addTo(projLayer);
      markersRef.current.set(key, marker);
      bounds.push([p.latitude, p.longitude]);
    });

    if (bounds.length > 0) {
      map.fitBounds(L.latLngBounds(bounds), { padding: [36, 36], maxZoom: 12 });
    } else {
      map.setView(SYRIA_CENTER, 7);
    }
  }, [ready, properties, visibleProjects]);

  const focusMarker = useCallback((key: string, lat: number | null, lng: number | null) => {
    const map = mapRef.current;
    if (!map || typeof lat !== "number" || typeof lng !== "number") return;

    setActiveKey(key);
    map.flyTo([lat, lng], Math.max(map.getZoom(), 14), { duration: 0.7 });
    window.setTimeout(() => {
      markersRef.current.get(key)?.openPopup();
    }, 800);
  }, []);

  function resetFilters() {
    setHasInteracted(true);
    setListingType("");
    setGovernorate("");
    setPropertyType("");
  }

  function onFilterChange(setter: (v: string) => void, value: string) {
    setHasInteracted(true);
    setter(value);
  }

  const total = properties.length + visibleProjects.length;

  return (
    <div>
      {/* شريط الفلاتر */}
      <div className="card mb-5 p-4">
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
          <div className="lg:col-span-3">
            <label htmlFor="map-listing" className="label">
              نوع العرض
            </label>
            <select
              id="map-listing"
              value={listingType}
              onChange={(e) => onFilterChange(setListingType, e.target.value)}
              className="field"
            >
              <option value="">الكل (بيع وإيجار)</option>
              {filters.listing_types.map((t) => (
                <option key={t.value} value={t.value}>
                  {t.label}
                </option>
              ))}
            </select>
          </div>

          <div className="lg:col-span-3">
            <label htmlFor="map-type" className="label">
              نوع العقار
            </label>
            <select
              id="map-type"
              value={propertyType}
              onChange={(e) => onFilterChange(setPropertyType, e.target.value)}
              className="field"
            >
              <option value="">جميع الأنواع</option>
              {filters.property_types.map((t) => (
                <option key={t.id} value={t.slug}>
                  {t.name_ar}
                </option>
              ))}
            </select>
          </div>

          <div className="lg:col-span-3">
            <label htmlFor="map-gov" className="label">
              المحافظة
            </label>
            <select
              id="map-gov"
              value={governorate}
              onChange={(e) => onFilterChange(setGovernorate, e.target.value)}
              className="field"
            >
              <option value="">جميع المحافظات</option>
              {filters.governorates.map((g) => (
                <option key={g.id} value={g.slug}>
                  {g.name_ar}
                </option>
              ))}
            </select>
          </div>

          <div className="flex items-center justify-between gap-2 lg:col-span-3">
            <div className="text-[12.5px] leading-6 text-ink/60" role="status">
              {loading ? (
                <span className="inline-flex items-center gap-1.5 font-bold text-brand">
                  <Loader2 className="size-4 animate-spin" />
                  جارٍ التحديث...
                </span>
              ) : (
                <>
                  <span className="font-extrabold text-ink">{properties.length}</span> عقار
                  {visibleProjects.length > 0 && (
                    <>
                      {" "}
                      + <span className="font-extrabold text-ink">{visibleProjects.length}</span> مشروع
                    </>
                  )}
                </>
              )}
            </div>
            <button
              type="button"
              onClick={resetFilters}
              disabled={!listingType && !governorate && !propertyType}
              className="btn btn-outline btn-sm shrink-0"
              aria-label="إعادة ضبط فلاتر الخريطة"
              title="إعادة الضبط"
            >
              <RotateCcw className="size-3.5" />
              إعادة الضبط
            </button>
          </div>
        </div>

        {error && (
          <p role="alert" className="mt-3 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[12.5px] font-semibold text-amber-800">
            <AlertCircle className="size-4 shrink-0" />
            {error}
          </p>
        )}

        {/* مفتاح الخريطة */}
        <div className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 border-t border-dashed border-line pt-3 text-[11.5px] font-semibold text-ink/60">
          <span className="inline-flex items-center gap-1.5">
            <span className="size-3 rounded-full bg-brand" /> عقار للبيع
          </span>
          <span className="inline-flex items-center gap-1.5">
            <span className="size-3 rounded-full bg-accent" /> عقار للإيجار
          </span>
          <span className="inline-flex items-center gap-1.5">
            <span className="size-3 rounded-full bg-ink" /> مشروع قيد الإنشاء
          </span>
          <span className="ms-auto inline-flex items-center gap-1 text-ink/45">
            <Crosshair className="size-3.5" />
            اضغط على أي عقار في القائمة لتحديد موقعه على الخريطة
          </span>
        </div>
      </div>

      <div className="grid gap-5 lg:grid-cols-12">
        {/* قائمة النتائج */}
        <aside className="order-2 lg:order-1 lg:col-span-4">
          <div className="card overflow-hidden">
            <div className="flex items-center justify-between border-b border-line bg-sand/60 px-4 py-3">
              <h2 className="flex items-center gap-2 text-sm font-extrabold text-ink">
                <ListFilter className="size-4 text-brand" />
                النتائج على الخريطة
              </h2>
              <span className="chip bg-white text-ink/60">{total}</span>
            </div>

            <div className="max-h-[420px] space-y-2.5 overflow-y-auto p-3 lg:max-h-[620px]">
              {properties.length === 0 && visibleProjects.length === 0 && !loading && (
                <div className="px-3 py-10 text-center">
                  <MapPin className="mx-auto size-8 text-ink/20" />
                  <p className="mt-3 text-sm font-bold text-ink/70">لا توجد عقارات على الخريطة بهذه الفلاتر</p>
                  <p className="mt-1 text-xs leading-6 text-ink/50">
                    جرّب تغيير المحافظة أو نوع العقار، أو تصفّح{" "}
                    <Link href="/properties" className="font-bold text-brand hover:underline">
                      قائمة العقارات
                    </Link>
                    .
                  </p>
                </div>
              )}

              {properties.map((p) => {
                const key = `p-${p.id}`;
                const active = activeKey === key;
                const img = p.cover?.thumb || p.cover?.large || "";
                const loc = [p.area?.name_ar, p.governorate?.name_ar].filter(Boolean).join("، ");

                return (
                  <div
                    key={key}
                    role="button"
                    tabIndex={0}
                    onClick={() => focusMarker(key, p.latitude, p.longitude)}
                    onKeyDown={(e) => {
                      if (e.key === "Enter" || e.key === " ") {
                        e.preventDefault();
                        focusMarker(key, p.latitude, p.longitude);
                      }
                    }}
                    className={cn(
                      "group flex cursor-pointer gap-3 rounded-2xl border bg-white p-2.5 text-start transition-all",
                      active
                        ? "border-accent bg-accent-soft/40 shadow-soft ring-2 ring-accent/30"
                        : "border-line/80 hover:border-brand/40 hover:shadow-soft",
                    )}
                  >
                    <span className="relative block size-[84px] shrink-0 overflow-hidden rounded-xl bg-brand-tint">
                      {img ? (
                        // eslint-disable-next-line @next/next/no-img-element
                        <img src={img} alt={p.title} loading="lazy" className="h-full w-full object-cover" />
                      ) : (
                        <span className="grid h-full place-items-center text-brand-muted">
                          <Home className="size-6" />
                        </span>
                      )}
                      <span
                        className={cn(
                          "absolute right-1 top-1 size-3 rounded-full ring-2 ring-white",
                          p.listing_type === "rent" ? "bg-accent" : "bg-brand",
                        )}
                        aria-hidden="true"
                      />
                    </span>

                    <span className="min-w-0 flex-1">
                      <span className="flex items-center justify-between gap-2">
                        <span className="truncate text-[11px] font-bold text-brand">
                          {p.property_type?.name_ar || "عقار"}
                        </span>
                        <span className="font-mono text-[10px] text-ink/40" dir="ltr">
                          {p.code}
                        </span>
                      </span>
                      <span className="mt-0.5 line-clamp-2 block text-[12.5px] font-extrabold leading-6 text-ink group-hover:text-brand">
                        {p.title}
                      </span>
                      <span className="mt-1 flex items-center justify-between gap-2">
                        <span className={cn("truncate text-[12px] font-extrabold", p.price_hidden ? "text-accent-dark" : "text-brand-dark")}>
                          {priceText(p)}
                        </span>
                      </span>
                      <span className="mt-0.5 block truncate text-[11px] text-ink/50">{loc}</span>
                    </span>
                  </div>
                );
              })}

              {visibleProjects.length > 0 && (
                <div className="pt-1">
                  <p className="mb-1.5 px-1 text-[11px] font-extrabold text-ink/45">المشاريع</p>
                  <div className="space-y-2">
                    {visibleProjects.map((p) => {
                      const key = `j-${p.id}`;
                      const active = activeKey === key;

                      return (
                        <div
                          key={key}
                          role="button"
                          tabIndex={0}
                          onClick={() => focusMarker(key, p.latitude, p.longitude)}
                          onKeyDown={(e) => {
                            if (e.key === "Enter" || e.key === " ") {
                              e.preventDefault();
                              focusMarker(key, p.latitude, p.longitude);
                            }
                          }}
                          className={cn(
                            "flex cursor-pointer items-center gap-3 rounded-2xl border p-3 transition-all",
                            active
                              ? "border-accent bg-accent-soft/40 shadow-soft ring-2 ring-accent/30"
                              : "border-line/80 bg-sand/50 hover:border-brand/40",
                          )}
                        >
                          <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-ink text-white">
                            <Building2 className="size-5" />
                          </span>
                          <span className="min-w-0 flex-1">
                            <span className="block truncate text-[12.5px] font-extrabold text-ink">{p.title}</span>
                            <span className="mt-0.5 block text-[11px] text-ink/50">
                              {p.status_label} • الإنجاز {p.completion_percentage}%
                            </span>
                          </span>
                          <Link
                            href={`/projects/${p.slug}`}
                            onClick={(e) => e.stopPropagation()}
                            className="shrink-0 text-[11px] font-extrabold text-brand hover:underline"
                          >
                            التفاصيل
                          </Link>
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}
            </div>
          </div>
        </aside>

        {/* الخريطة */}
        <div className="order-1 lg:order-2 lg:col-span-8">
          <div className="surface relative h-[420px] overflow-hidden sm:h-[500px] lg:sticky lg:top-24 lg:h-[calc(100vh-7.5rem)] lg:max-h-[700px] lg:min-h-[460px]">
            <div
              ref={containerRef}
              className="h-full w-full"
              role="application"
              aria-label="خريطة العقارات والمشاريع في سوريا"
            />
            {!hasInteracted && (
              <div className="pointer-events-none absolute inset-x-3 bottom-3 z-[500] rounded-xl bg-ink/80 px-3.5 py-2.5 text-center text-[12px] font-semibold text-white backdrop-blur sm:inset-x-auto sm:right-3 sm:max-w-xs sm:text-start">
                حرّك الخريطة وتقرّب لاستكشاف العقارات، أو اختر من القائمة المجاورة.
              </div>
            )}
            <a
              href="https://www.openstreetmap.org"
              target="_blank"
              rel="noopener noreferrer"
              className="absolute left-3 top-3 z-[500] inline-flex items-center gap-1 rounded-lg bg-white/90 px-2.5 py-1.5 text-[11px] font-bold text-ink/70 shadow-sm backdrop-blur transition-colors hover:text-brand"
            >
              OpenStreetMap
              <ExternalLink className="size-3" />
            </a>
          </div>
        </div>
      </div>
    </div>
  );
}
