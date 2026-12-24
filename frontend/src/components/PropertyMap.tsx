"use client";

import dynamic from "next/dynamic";
import { MapPin } from "lucide-react";

const Inner = dynamic(() => import("./maps/PropertyMapInner"), {
  ssr: false,
  loading: () => (
    <div className="surface grid h-[420px] w-full place-items-center bg-brand-soft text-brand-muted">
      <span className="flex flex-col items-center gap-2 text-xs font-bold">
        <MapPin className="size-7 animate-bounce" />
        جارٍ تحميل الخريطة...
      </span>
    </div>
  ),
});

export function PropertyMap(props: { lat: number; lng: number; title: string; address?: string | null }) {
  return <Inner {...props} />;
}
