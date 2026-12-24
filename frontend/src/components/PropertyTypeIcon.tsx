import {
  Building2,
  Home,
  LandPlot,
  Store,
  Briefcase,
  Warehouse,
  Trees,
  Building,
  DoorOpen,
  House,
  type LucideIcon,
} from "lucide-react";

const ICONS: Record<string, LucideIcon> = {
  apartment: Building2,
  house: House,
  land: LandPlot,
  commercial: Store,
  office: Briefcase,
  warehouse: Warehouse,
  farm: Trees,
  building: Building,
  studio: DoorOpen,
};

export function PropertyTypeIcon({ slug, className }: { slug: string | null | undefined; className?: string }) {
  const Icon = (slug && ICONS[slug]) || Home;

  return <Icon className={className} aria-hidden="true" />;
}
