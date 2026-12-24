"use client";

import dynamic from "next/dynamic";
import { MapPin } from "lucide-react";
import type { Filters, ProjectCardData, PropertyCardData } from "@/lib/types";

const Inner = dynamic(() => import("./maps/MapExplorerInner"), {
  ssr: false,
  loading: () => (
    <div className="card grid h-[520px] place-items-center bg-brand-soft text-brand-muted">
      <span className="flex flex-col items-center gap-2 text-xs font-bold">
        <MapPin className="size-8 animate-bounce" />
        جارٍ تجهيز الخريطة التفاعلية...
      </span>
    </div>
  ),
});

export function MapExplorer(props: {
  filters: Filters;
  initialProperties: PropertyCardData[];
  initialProjects: ProjectCardData[];
}) {
  return <Inner {...props} />;
}
