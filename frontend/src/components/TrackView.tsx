"use client";

import { useEffect } from "react";
import { trackEvent, type TrackTarget } from "@/lib/track";

/**
 * يسجّل حدث مشاهدة (view) مرة واحدة لكل جلسة للعقار أو المشروع أو السيارة.
 * يُستخدم داخل صفحات التفاصيل (مكوّن عميل صغير دون واجهة).
 */
export function TrackView({ propertyCode, projectSlug, vehicleCode }: TrackTarget) {
  useEffect(() => {
    const key = propertyCode
      ? `aqar_viewed_p_${propertyCode}`
      : projectSlug
        ? `aqar_viewed_j_${projectSlug}`
        : vehicleCode
          ? `aqar_viewed_v_${vehicleCode}`
          : null;
    if (!key) return;

    try {
      if (window.sessionStorage.getItem(key)) return;
      window.sessionStorage.setItem(key, String(Date.now()));
    } catch {
      /* التخزين غير متاح */
    }

    trackEvent({ propertyCode, projectSlug, vehicleCode }, "view");
  }, [propertyCode, projectSlug, vehicleCode]);

  return null;
}
