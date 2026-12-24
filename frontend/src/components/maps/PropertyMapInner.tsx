"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import L from "leaflet";
import {
  GraduationCap,
  HeartPulse,
  Pill,
  ShoppingCart,
  Landmark,
  UtensilsCrossed,
  Bus,
  Banknote,
  Loader2,
  AlertCircle,
  MapPin,
  ExternalLink,
  Navigation,
  type LucideIcon,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { pinIcon, esc, TILE_URL, TILE_ATTRIBUTION } from "./pins";

type CategoryKey = "school" | "hospital" | "pharmacy" | "supermarket" | "mosque" | "restaurant" | "transport" | "bank";

const CATEGORIES: { key: CategoryKey; label: string; Icon: LucideIcon; selectors: string[] }[] = [
  { key: "school", label: "مدارس", Icon: GraduationCap, selectors: ['nwr["amenity"="school"]'] },
  {
    key: "hospital",
    label: "مستشفيات وعيادات",
    Icon: HeartPulse,
    selectors: ['nwr["amenity"="hospital"]', 'nwr["amenity"="clinic"]', 'nwr["amenity"="doctors"]'],
  },
  { key: "pharmacy", label: "صيدليات", Icon: Pill, selectors: ['nwr["amenity"="pharmacy"]'] },
  {
    key: "supermarket",
    label: "سوبرماركت وبقالات",
    Icon: ShoppingCart,
    selectors: ['nwr["shop"="supermarket"]', 'nwr["shop"="convenience"]', 'nwr["shop"="greengrocer"]'],
  },
  { key: "mosque", label: "مساجد", Icon: Landmark, selectors: ['nwr["amenity"="place_of_worship"]'] },
  {
    key: "restaurant",
    label: "مطاعم ومقاهي",
    Icon: UtensilsCrossed,
    selectors: ['nwr["amenity"="restaurant"]', 'nwr["amenity"="cafe"]', 'nwr["amenity"="fast_food"]'],
  },
  {
    key: "transport",
    label: "مواصلات",
    Icon: Bus,
    selectors: ['nwr["highway"="bus_stop"]', 'nwr["amenity"="taxi"]', 'nwr["railway"="station"]'],
  },
  { key: "bank", label: "بنوك ومصارف", Icon: Banknote, selectors: ['nwr["amenity"="bank"]', 'nwr["amenity"="atm"]'] },
];

interface OverpassElement {
  type: string;
  id: number;
  lat?: number;
  lon?: number;
  center?: { lat: number; lon: number };
  tags?: Record<string, string>;
}

interface NearbyItem {
  key: string;
  name: string;
  lat: number;
  lng: number;
  distance: number;
  category: string;
}

const RADIUS = 1500;

function haversine(lat1: number, lng1: number, lat2: number, lng2: number): number {
  const R = 6371000;
  const toRad = (d: number) => (d * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;

  return 2 * R * Math.asin(Math.sqrt(a));
}

function formatDistance(m: number): string {
  if (m < 1000) return `${Math.max(10, Math.round(m / 10) * 10)} م`;
  return `${(m / 1000).toFixed(1)} كم`;
}

function elementCategory(el: OverpassElement): string {
  const tags = el.tags || {};
  if (tags.amenity === "school") return "مدرسة";
  if (tags.amenity === "hospital") return "مشفى";
  if (tags.amenity === "clinic" || tags.amenity === "doctors") return "عيادة";
  if (tags.amenity === "pharmacy") return "صيدلية";
  if (tags.shop === "supermarket") return "سوبرماركت";
  if (tags.shop === "convenience") return "بقالة";
  if (tags.shop === "greengrocer") return "خضار وفواكه";
  if (tags.amenity === "place_of_worship") return "مسجد";
  if (tags.amenity === "restaurant") return "مطعم";
  if (tags.amenity === "cafe") return "مقهى";
  if (tags.amenity === "fast_food") return "وجبات سريعة";
  if (tags.highway === "bus_stop") return "موقف باص";
  if (tags.amenity === "taxi") return "تاكسي";
  if (tags.railway === "station") return "محطة";
  if (tags.amenity === "bank") return "مصرف";
  if (tags.amenity === "atm") return "صراف آلي";
  return "خدمة";
}

async function fetchOverpass(query: string, signal: AbortSignal): Promise<{ elements: OverpassElement[] } | null> {
  const endpoints = [
    "https://overpass-api.de/api/interpreter",
    "https://overpass.kumi.systems/api/interpreter",
  ];

  for (const url of endpoints) {
    try {
      const res = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "data=" + encodeURIComponent(query),
        signal,
      });

      if (res.ok) {
        return (await res.json()) as { elements: OverpassElement[] };
      }
    } catch {
      if (signal.aborted) return null;
    }
  }

  return null;
}

export interface PropertyMapInnerProps {
  lat: number;
  lng: number;
  title: string;
  address?: string | null;
}

/** خريطة موقع العقار + استكشاف الخدمات القريبة عبر OpenStreetMap Overpass */
export default function PropertyMapInner({ lat, lng, title, address }: PropertyMapInnerProps) {
  const containerRef = useRef<HTMLDivElement | null>(null);
  const mapRef = useRef<L.Map | null>(null);
  const nearbyLayerRef = useRef<L.LayerGroup | null>(null);

  const [activeCat, setActiveCat] = useState<CategoryKey | null>(null);
  const [results, setResults] = useState<NearbyItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  // تهيئة الخريطة مرة واحدة
  useEffect(() => {
    const el = containerRef.current;
    if (!el || mapRef.current) return;

    const map = L.map(el, { center: [lat, lng], zoom: 15, scrollWheelZoom: false });
    mapRef.current = map;

    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTRIBUTION }).addTo(map);

    // هالة دائرية حول العقار (نطاق 1.5 كم)
    L.circle([lat, lng], {
      radius: RADIUS,
      color: "#c8963e",
      weight: 1.5,
      dashArray: "6 6",
      fillColor: "#c8963e",
      fillOpacity: 0.06,
      interactive: false,
    }).addTo(map);

    const marker = L.marker([lat, lng], { icon: pinIcon("#0b5d4e", "home", 38), title }).addTo(map);
    marker.bindPopup(
      `<div style="padding:12px 14px;text-align:right">
        <strong style="font-size:13px;display:block">${esc(title)}</strong>
        ${address ? `<span style="display:block;margin-top:4px;color:#555;font-size:12px;line-height:1.7">${esc(address)}</span>` : ""}
      </div>`,
    );

    nearbyLayerRef.current = L.layerGroup().addTo(map);

    const t = window.setTimeout(() => map.invalidateSize(), 250);

    return () => {
      window.clearTimeout(t);
      map.remove();
      mapRef.current = null;
      nearbyLayerRef.current = null;
    };
  }, [lat, lng, title, address]);

  // جلب الخدمات القريبة عند اختيار فئة
  useEffect(() => {
    const layer = nearbyLayerRef.current;

    if (!activeCat) {
      layer?.clearLayers();
      setResults([]);
      setError(null);
      setNotice(null);
      setLoading(false);
      return;
    }

    const category = CATEGORIES.find((c) => c.key === activeCat);
    if (!category) return;

    const controller = new AbortController();
    setLoading(true);
    setError(null);
    setNotice(null);
    setResults([]);
    layer?.clearLayers();

    (async () => {
      const around = category.selectors.map((s) => `${s}(around:${RADIUS},${lat},${lng});`).join("");
      const query = `[out:json][timeout:20];(${around});out center 40;`;
      const data = await fetchOverpass(query, controller.signal);

      if (controller.signal.aborted) return;

      if (!data) {
        setError("تعذّر جلب الخدمات القريبة من خدمة الخرائط المفتوحة حالياً. حاول مجدداً بعد قليل أو جرّب فئة أخرى.");
        setLoading(false);
        return;
      }

      const items: NearbyItem[] = [];

      for (const el of data.elements || []) {
        const eLat = el.lat ?? el.center?.lat;
        const eLng = el.lon ?? el.center?.lon;
        if (typeof eLat !== "number" || typeof eLng !== "number") continue;

        const name = el.tags?.name || el.tags?.["name:ar"] || el.tags?.["name:en"] || "";
        items.push({
          key: `${el.type}/${el.id}`,
          name: name || elementCategory(el),
          lat: eLat,
          lng: eLng,
          distance: haversine(lat, lng, eLat, eLng),
          category: elementCategory(el),
        });
      }

      items.sort((a, b) => a.distance - b.distance);
      const top = items.slice(0, 12);

      setResults(top);
      setLoading(false);
      if (top.length === 0) setNotice("لم يتم العثور على خدمات من هذه الفئة ضمن نطاق 1.5 كم.");

      // إضافة علامات دائرية للخدمات على الخريطة
      const currentLayer = nearbyLayerRef.current;
      currentLayer?.clearLayers();
      top.forEach((item) => {
        const cm = L.circleMarker([item.lat, item.lng], {
          radius: 7,
          color: "#ffffff",
          weight: 2,
          fillColor: "#c8963e",
          fillOpacity: 1,
        });
        cm.bindTooltip(`${esc(item.name)} — ${formatDistance(item.distance)}`, { direction: "top", offset: [0, -6] });
        cm.bindPopup(
          `<div style="padding:10px 12px;text-align:right">
            <strong style="font-size:13px;display:block">${esc(item.name)}</strong>
            <span style="display:block;margin-top:3px;color:#555;font-size:12px">${esc(item.category)} • ${formatDistance(item.distance)}</span>
          </div>`,
        );
        cm.addTo(currentLayer as L.LayerGroup);
      });
    })();

    return () => controller.abort();
  }, [activeCat, lat, lng]);

  const mapsLink = useMemo(
    () => `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`,
    [lat, lng],
  );

  function focusItem(item: NearbyItem) {
    const map = mapRef.current;
    if (!map) return;
    map.flyTo([item.lat, item.lng], Math.max(map.getZoom(), 16), { duration: 0.6 });
  }

  return (
    <div className="surface overflow-hidden">
      <div className="relative h-[320px] w-full sm:h-[380px]">
        <div ref={containerRef} className="h-full w-full" role="application" aria-label={`خريطة موقع العقار ${title}`} />
        <a
          href={mapsLink}
          target="_blank"
          rel="noopener noreferrer"
          className="absolute right-3 top-3 z-[500] inline-flex items-center gap-1.5 rounded-xl bg-white/95 px-3 py-2 text-[12px] font-extrabold text-ink shadow-md backdrop-blur transition-colors hover:bg-brand hover:text-white"
        >
          <MapPin className="size-4 text-accent" />
          فتح في خرائط Google
          <ExternalLink className="size-3.5" />
        </a>
      </div>

      <div className="border-t border-line p-4 sm:p-5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h3 className="flex items-center gap-2 text-[15px] font-extrabold text-ink">
            <Navigation className="size-4 text-brand" />
            استكشف الخدمات القريبة من العقار
          </h3>
          <span className="text-[11.5px] text-ink/45">نطاق 1.5 كم — بيانات OpenStreetMap</span>
        </div>

        <div className="mt-3 flex flex-wrap gap-2" role="group" aria-label="فئات الخدمات القريبة">
          {CATEGORIES.map(({ key, label, Icon }) => {
            const active = activeCat === key;
            return (
              <button
                key={key}
                type="button"
                aria-pressed={active}
                onClick={() => setActiveCat(active ? null : key)}
                className={cn(
                  "inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-[12.5px] font-bold transition-all",
                  active
                    ? "border-brand bg-brand text-white shadow-[0_8px_16px_-10px_rgb(var(--brand-rgb)/0.9)]"
                    : "border-line bg-white text-ink/70 hover:border-brand/50 hover:text-brand",
                )}
              >
                <Icon className="size-4" />
                {label}
              </button>
            );
          })}
        </div>

        {loading && (
          <p className="mt-4 flex items-center gap-2 text-[13px] font-semibold text-ink/60" role="status">
            <Loader2 className="size-4 animate-spin text-brand" />
            جارٍ البحث عن أقرب الخدمات...
          </p>
        )}

        {error && !loading && (
          <p role="alert" className="mt-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[12.5px] font-semibold leading-6 text-amber-800">
            <AlertCircle className="mt-0.5 size-4 shrink-0" />
            {error}
          </p>
        )}

        {notice && !loading && !error && (
          <p className="mt-4 rounded-xl bg-sand px-3.5 py-2.5 text-[12.5px] font-semibold text-ink/60">{notice}</p>
        )}

        {results.length > 0 && !loading && (
          <ul className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            {results.map((item) => (
              <li key={item.key}>
                <button
                  type="button"
                  onClick={() => focusItem(item)}
                  className="flex w-full items-center justify-between gap-2 rounded-xl border border-line/80 bg-white px-3 py-2.5 text-start transition-all hover:border-brand/50 hover:bg-brand-soft/50"
                  title="عرض الموقع على الخريطة"
                >
                  <span className="min-w-0">
                    <span className="block truncate text-[13px] font-bold text-ink">{item.name}</span>
                    <span className="mt-0.5 block text-[11.5px] text-ink/50">{item.category}</span>
                  </span>
                  <span className="chip shrink-0 bg-accent-soft text-accent-dark">{formatDistance(item.distance)}</span>
                </button>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}
