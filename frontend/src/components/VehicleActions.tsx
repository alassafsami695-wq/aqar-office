"use client";

import { useCallback, useEffect, useState } from "react";
import { Phone, Share2, Copy, Check, X, Link2 } from "lucide-react";
import type { Settings, VehicleCardData } from "@/lib/types";
import { vehicleWhatsAppHref, telLink } from "@/lib/utils";
import { trackEvent } from "@/lib/track";
import { WhatsAppIcon, FacebookIcon, TelegramIcon } from "./icons";

type ShareVehicle = Pick<
  VehicleCardData,
  "code" | "title" | "price_hidden" | "price_formatted" | "is_sold"
>;

/** أزرار التواصل والمشاركة في صفحة السيارة (واتساب، اتصال، مشاركة الرابط) */
export function VehicleActions({
  settings,
  vehicle: v,
  shareUrl,
}: {
  settings: Settings;
  vehicle: ShareVehicle;
  shareUrl: string;
}) {
  const [open, setOpen] = useState(false);
  const [copied, setCopied] = useState(false);
  const hidden = v.price_hidden || !v.price_formatted;

  const shareText = hidden
    ? `شاهد هذه السيارة المعروضة لدى ${settings.office_name}: ${v.title} (رقم ${v.code}) — السعر عند التواصل.`
    : `شاهد هذه السيارة المعروضة لدى ${settings.office_name}: ${v.title} (رقم ${v.code}) — السعر ${v.price_formatted}.`;

  useEffect(() => {
    if (!open) return;

    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setOpen(false);
    };
    window.addEventListener("keydown", onKey);
    document.body.style.overflow = "hidden";

    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = "";
    };
  }, [open]);

  const handleCopy = useCallback(async () => {
    try {
      await navigator.clipboard.writeText(shareUrl);
      setCopied(true);
      trackEvent({ vehicleCode: v.code }, "share");
      setTimeout(() => setCopied(false), 2200);
    } catch {
      /* الحافظة غير متاحة */
    }
  }, [shareUrl, v.code]);

  const handleNativeShare = useCallback(async () => {
    if (typeof navigator.share !== "function") return;
    try {
      await navigator.share({ title: v.title, text: shareText, url: shareUrl });
      trackEvent({ vehicleCode: v.code }, "share");
    } catch {
      /* ألغى المستخدم المشاركة */
    }
  }, [shareText, shareUrl, v.code, v.title]);

  const socials = [
    {
      label: "فيسبوك",
      Icon: FacebookIcon,
      className: "bg-[#1877F2]/10 text-[#1877F2] hover:bg-[#1877F2] hover:text-white",
      href: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`,
    },
    {
      label: "تيليغرام",
      Icon: TelegramIcon,
      className: "bg-[#229ED9]/10 text-[#229ED9] hover:bg-[#229ED9] hover:text-white",
      href: `https://t.me/share/url?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(shareText)}`,
    },
  ];

  return (
    <>
      <a
        href={vehicleWhatsAppHref(settings, v, hidden ? "price" : "inquiry")}
        target="_blank"
        rel="noopener noreferrer"
        onClick={() => trackEvent({ vehicleCode: v.code }, "whatsapp_click")}
        className="btn btn-whatsapp btn-lg w-full"
      >
        <WhatsAppIcon className="size-5" />
        {hidden ? "اطلب السعر عبر واتساب" : "تواصل عبر واتساب"}
      </a>

      <div className="grid grid-cols-2 gap-2.5">
        <a
          href={telLink(settings.phone_primary)}
          onClick={() => trackEvent({ vehicleCode: v.code }, "call_click")}
          className="btn btn-outline"
        >
          <Phone className="size-4 text-brand" />
          اتصل بالمكتب
        </a>
        <button type="button" onClick={() => setOpen(true)} className="btn btn-dark">
          <Share2 className="size-4" />
          مشاركة السيارة
        </button>
      </div>

      <p className="text-center text-[11px] text-ink/40">
        رقم السيارة:{" "}
        <span className="font-mono font-bold text-ink/60" dir="ltr">
          {v.code}
        </span>{" "}
        —{" "}
        <a
          href={vehicleWhatsAppHref(settings, v, hidden ? "price" : "inquiry")}
          target="_blank"
          rel="noopener noreferrer"
          className="font-bold text-brand hover:underline"
        >
          فتح المحادثة في واتساب
        </a>
      </p>

      {open && (
        <div
          className="fixed inset-0 z-[1200] grid place-items-center bg-ink/60 p-4 backdrop-blur-sm"
          role="dialog"
          aria-modal="true"
          aria-label="مشاركة السيارة"
          onClick={(e) => {
            if (e.target === e.currentTarget) setOpen(false);
          }}
        >
          <div className="w-full max-w-md rounded-3xl bg-white p-5 text-start shadow-float sm:p-6">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h3 className="flex items-center gap-2 text-lg font-extrabold text-ink">
                  <Share2 className="size-5 text-brand" />
                  شارك هذه السيارة
                </h3>
                <p className="mt-1 text-[12.5px] leading-6 text-ink/55">
                  انسخ الرابط أو شارك السيارة مع من يبحث عنها.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setOpen(false)}
                aria-label="إغلاق"
                className="grid size-9 shrink-0 place-items-center rounded-xl bg-sand text-ink/60 transition-colors hover:bg-ink hover:text-white"
              >
                <X className="size-4" />
              </button>
            </div>

            <div className="mt-4 rounded-2xl border border-line bg-sand/60 p-3">
              <p className="text-[11.5px] font-bold text-ink/45">بطاقة السيارة</p>
              <p className="mt-1 line-clamp-2 text-[13.5px] font-extrabold leading-7 text-ink">{v.title}</p>
              <p className="mt-1 flex items-center justify-between gap-2 text-[12px] text-ink/55">
                <span className="font-mono" dir="ltr">
                  {v.code}
                </span>
                <span className="font-bold text-brand-dark">{hidden ? "السعر عند التواصل" : v.price_formatted}</span>
              </p>
            </div>

            <label className="label mt-4 flex items-center gap-1.5" htmlFor="vehicle-share-url">
              <Link2 className="size-3.5 text-brand" />
              رابط السيارة
            </label>
            <div className="flex gap-2">
              <input
                id="vehicle-share-url"
                readOnly
                value={shareUrl}
                dir="ltr"
                onFocus={(e) => e.currentTarget.select()}
                className="field min-w-0 flex-1 !text-[12px]"
              />
              <button type="button" onClick={handleCopy} className="btn btn-primary shrink-0">
                {copied ? <Check className="size-4" /> : <Copy className="size-4" />}
                {copied ? "تم النسخ" : "نسخ"}
              </button>
            </div>

            <div className="mt-4 flex flex-wrap gap-2">
              <a
                href={`https://wa.me/?text=${encodeURIComponent(`${shareText}\n${shareUrl}`)}`}
                target="_blank"
                rel="noopener noreferrer"
                onClick={() => trackEvent({ vehicleCode: v.code }, "share")}
                className="inline-flex items-center gap-2 rounded-xl bg-[#25D366]/12 px-3.5 py-2 text-[13px] font-bold text-[#128C4A] transition-colors hover:bg-[#25D366] hover:text-white"
              >
                <WhatsAppIcon className="size-4" />
                واتساب
              </a>
              {socials.map(({ label, Icon, className, href }) => (
                <a
                  key={label}
                  href={href}
                  target="_blank"
                  rel="noopener noreferrer"
                  onClick={() => trackEvent({ vehicleCode: v.code }, "share")}
                  className={`inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-[13px] font-bold transition-colors ${className}`}
                >
                  <Icon className="size-4" />
                  {label}
                </a>
              ))}
              <a
                href={`https://twitter.com/intent/tweet?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(shareText)}`}
                target="_blank"
                rel="noopener noreferrer"
                onClick={() => trackEvent({ vehicleCode: v.code }, "share")}
                className="inline-flex items-center gap-2 rounded-xl bg-ink/5 px-3.5 py-2 text-[13px] font-bold text-ink transition-colors hover:bg-ink hover:text-white"
              >
                <span className="text-sm font-black leading-none">𝕏</span>
                منصة X
              </a>
            </div>

            {typeof navigator !== "undefined" && typeof navigator.share === "function" && (
              <button type="button" onClick={handleNativeShare} className="btn btn-dark mt-3 w-full">
                <Share2 className="size-4" />
                مشاركة عبر تطبيقات الجهاز
              </button>
            )}
          </div>
        </div>
      )}
    </>
  );
}
