import type { ProjectCardData, PropertyCardData, Settings, VehicleCardData } from "./types";

export function cn(...classes: Array<string | false | null | undefined>): string {
  return classes.filter(Boolean).join(" ");
}

/** تحويل رقم هاتف إلى صيغة wa.me (أرقام فقط، مع إضافة 963 للأرقام المحلية عند الحاجة) */
export function waNumber(raw: string | null | undefined): string {
  let digits = (raw || "").replace(/\D+/g, "");

  if (digits.startsWith("00")) digits = digits.slice(2);
  if (digits.startsWith("0")) digits = "963" + digits.slice(1);
  else if (digits.startsWith("9") && digits.length === 9) digits = "963" + digits;

  return digits;
}

export function waLink(number: string | null | undefined, text: string): string {
  return `https://wa.me/${waNumber(number)}?text=${encodeURIComponent(text)}`;
}

export function telLink(phone: string | null | undefined): string {
  return `tel:${(phone || "").replace(/[^\d+]/g, "")}`;
}

export const DEFAULT_PROPERTY_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، أنا مهتم بالعقار رقم ${code} (${title}) وأرغب بمعرفة المزيد من التفاصيل.`;

export const PRICE_INQUIRY_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، أرغب بمعرفة سعر العقار رقم ${code} (${title}).`;

export const SHARE_CLICK_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، شاهدت هذا العقار وأرغب بالاستفسار عنه: ${title} (رقم ${code}).`;

export const PROJECT_MESSAGE = (settings: Settings, title: string) =>
  `مرحباً ${settings.office_name}، أرغب بالاستفسار عن ${title} ومعرفة تفاصيل الأسعار والأقساط.`;

export const GENERAL_MESSAGE = (settings: Settings) =>
  `مرحباً ${settings.office_name}، أرغب بالاستفسار عن العقارات المتاحة لديكم.`;

export const VEHICLE_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، أنا مهتم بالسيارة رقم ${code} (${title}) وأرغب بمعرفة المزيد من التفاصيل.`;

export const VEHICLE_PRICE_INQUIRY_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، أرغب بمعرفة سعر السيارة رقم ${code} (${title}).`;

export const VEHICLE_SHARE_MESSAGE = (settings: Settings, code: string, title: string) =>
  `مرحباً ${settings.office_name}، شاهدت هذه السيارة وأرغب بالاستفسار عنها: ${title} (رقم ${code}).`;

export function vehicleWhatsAppHref(
  settings: Settings,
  vehicle: Pick<VehicleCardData, "code" | "title" | "price_hidden">,
  kind: "inquiry" | "price" = "inquiry",
): string {
  const text =
    kind === "price" || vehicle.price_hidden
      ? VEHICLE_PRICE_INQUIRY_MESSAGE(settings, vehicle.code, vehicle.title)
      : VEHICLE_MESSAGE(settings, vehicle.code, vehicle.title);

  return waLink(settings.whatsapp_number, text);
}

/** تنسيق ممشى السيارة بالكم */
export function formatMileage(mileage: number | null | undefined): string {
  if (mileage === null || mileage === undefined) return "—";
  if (mileage === 0) return "جديدة (0 كم)";

  return `${formatInt(mileage)} كم`;
}

export function formatEngineCc(cc: number | null | undefined): string | null {
  if (cc === null || cc === undefined || cc <= 0) return null;

  return `${formatInt(cc)} سي سي`;
}

export function propertyWhatsAppHref(
  settings: Settings,
  property: Pick<PropertyCardData, "code" | "title" | "price_hidden">,
  kind: "inquiry" | "price" = "inquiry",
): string {
  const text =
    kind === "price" || property.price_hidden
      ? PRICE_INQUIRY_MESSAGE(settings, property.code, property.title)
      : DEFAULT_PROPERTY_MESSAGE(settings, property.code, property.title);

  return waLink(settings.whatsapp_number, text);
}

export function projectWhatsAppHref(settings: Settings, project: Pick<ProjectCardData, "title">): string {
  return waLink(settings.whatsapp_number, PROJECT_MESSAGE(settings, project.title));
}

export function paragraphs(text: string | null | undefined): string[] {
  return (text || "")
    .split(/\n+/)
    .map((p) => p.trim())
    .filter(Boolean);
}

/** أرقام لاتينية مع فواصل آلاف (أوضح للأسعار والمساحات) */
export function formatInt(value: number | null | undefined): string {
  if (value === null || value === undefined) return "—";

  return new Intl.NumberFormat("en-US", { maximumFractionDigits: 0 }).format(value);
}

export function formatArea(value: number | null | undefined): string {
  if (value === null || value === undefined) return "—";
  const rounded = Math.round(value * 100) / 100;

  return `${new Intl.NumberFormat("en-US", { maximumFractionDigits: 2 }).format(rounded)} م²`;
}

export function formatFloor(floor: number | null | undefined): string | null {
  if (floor === null || floor === undefined) return null;

  return floor === 0 ? "الطابق الأرضي" : `الطابق ${floor}`;
}

export function siteUrl(): string {
  return (process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000").replace(/\/+$/, "");
}

/** حماية بسيطة للـ JSON-LD */
export function jsonLd(data: unknown): string {
  return JSON.stringify(data).replace(/</g, "\\u003c");
}

export function truncate(text: string, length = 160): string {
  const clean = text.replace(/\s+/g, " ").trim();

  return clean.length > length ? clean.slice(0, length - 1).trimEnd() + "…" : clean;
}

/** خيارات ترتيب نتائج البحث */
export const SORT_OPTIONS = [
  { value: "newest", label: "الأحدث إضافة" },
  { value: "price_asc", label: "السعر: من الأقل للأعلى" },
  { value: "price_desc", label: "السعر: من الأعلى للأقل" },
  { value: "area_desc", label: "المساحة: من الأكبر للأصغر" },
  { value: "area_asc", label: "المساحة: من الأصغر للأكبر" },
];

/** خيارات ترتيب نتائج «سيارات للبيع» */
export const VEHICLE_SORT_OPTIONS = [
  { value: "newest", label: "الأحدث إضافة" },
  { value: "price_asc", label: "السعر: من الأقل للأعلى" },
  { value: "price_desc", label: "السعر: من الأعلى للأقل" },
  { value: "year_desc", label: "سنة الصنع: الأحدث أولاً" },
  { value: "year_asc", label: "سنة الصنع: الأقدم أولاً" },
  { value: "mileage_asc", label: "الممشى: الأقل أولاً" },
  { value: "mileage_desc", label: "الممشى: الأكثر أولاً" },
];
