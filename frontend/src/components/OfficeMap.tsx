"use client";

import dynamic from "next/dynamic";
import { MapPin } from "lucide-react";

const Inner = dynamic(() => import("./maps/OfficeMapInner"), {
  ssr: false,
  loading: () => (
    <div className="grid h-full w-full place-items-center bg-brand-soft text-brand-muted">
      <span className="flex flex-col items-center gap-2 text-xs font-bold">
        <MapPin className="size-7 animate-bounce" />
        جارٍ تحميل الخريطة...
      </span>
    </div>
  ),
});

export function OfficeMap(props: { lat: number; lng: number; name: string; address?: string | null; phone?: string | null }) {
  return <Inner {...props} />;
}
