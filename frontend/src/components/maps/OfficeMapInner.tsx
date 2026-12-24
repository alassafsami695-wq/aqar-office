"use client";

import { useEffect, useRef } from "react";
import L from "leaflet";
import { pinIcon, esc, TILE_URL, TILE_ATTRIBUTION } from "./pins";

export interface OfficeMapInnerProps {
  lat: number;
  lng: number;
  name: string;
  address?: string | null;
  phone?: string | null;
}

/** خريطة موقع المكتب (Leaflet + OpenStreetMap) */
export default function OfficeMapInner({ lat, lng, name, address, phone }: OfficeMapInnerProps) {
  const containerRef = useRef<HTMLDivElement | null>(null);
  const mapRef = useRef<L.Map | null>(null);

  useEffect(() => {
    const el = containerRef.current;
    if (!el || mapRef.current) return;

    const map = L.map(el, { center: [lat, lng], zoom: 15, scrollWheelZoom: false });
    mapRef.current = map;

    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTRIBUTION }).addTo(map);

    const marker = L.marker([lat, lng], { icon: pinIcon("#c8963e", "office", 38), title: name }).addTo(map);
    marker.bindPopup(
      `<div style="padding:12px 14px;text-align:right">
        <strong style="font-size:13px;display:block">${esc(name)}</strong>
        ${address ? `<span style="display:block;margin-top:4px;color:#555;font-size:12px;line-height:1.7">${esc(address)}</span>` : ""}
        ${phone ? `<a href="tel:${esc(phone.replace(/[^\d+]/g, ""))}" style="display:inline-block;margin-top:6px;color:#0b5d4e;font-weight:700;font-size:12px;direction:ltr" dir="ltr">${esc(phone)}</a>` : ""}
      </div>`,
    );
    marker.openPopup();

    const t = window.setTimeout(() => map.invalidateSize(), 250);

    return () => {
      window.clearTimeout(t);
      map.remove();
      mapRef.current = null;
    };
  }, [lat, lng, name, address, phone]);

  return <div ref={containerRef} className="h-full w-full" role="application" aria-label={`خريطة موقع ${name}`} />;
}
