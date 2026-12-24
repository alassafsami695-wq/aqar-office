"use client";

/**
 * تتبع أحداث الزوار (مشاهدة / نقرة واتساب / نقرة اتصال / مشاركة)
 * وإرسالها إلى Laravel API عبر مسار /api/v1 (rewrite).
 * فشل التتبع صامت ولا يعطّل تجربة المستخدم.
 */

export type TrackKind = "view" | "whatsapp_click" | "call_click" | "share";

export interface TrackTarget {
  propertyCode?: string | null;
  projectSlug?: string | null;
  vehicleCode?: string | null;
}

export function trackEvent(target: TrackTarget, type: TrackKind): void {
  if (typeof window === "undefined") return;

  const url = target.propertyCode
    ? `/api/v1/properties/${encodeURIComponent(target.propertyCode)}/events`
    : target.projectSlug
      ? `/api/v1/projects/${encodeURIComponent(target.projectSlug)}/events`
      : target.vehicleCode
        ? `/api/v1/vehicles/${encodeURIComponent(target.vehicleCode)}/events`
        : null;

  if (!url) return;

  try {
    void fetch((document.documentElement.dataset.prefix || "") + url, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ type }),
      keepalive: true,
    }).catch(() => undefined);
  } catch {
    /* تجاهل */
  }
}
