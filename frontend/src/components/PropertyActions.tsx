"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import {
  Phone,
  Share2,
  Download,
  Copy,
  Check,
  X,
  ImageDown,
} from "lucide-react";
import type { PropertyCardData, Settings } from "@/lib/types";
import { propertyWhatsAppHref, telLink, formatInt, siteUrl } from "@/lib/utils";
import { trackEvent } from "@/lib/track";
import { mixHex } from "@/lib/theme";
import { FavoriteButton, CompareButton } from "./AppProviders";
import { WhatsAppIcon, FacebookIcon, TelegramIcon } from "./icons";

type ShareProperty = Pick<
  PropertyCardData,
  | "id"
  | "code"
  | "title"
  | "price_hidden"
  | "price_formatted"
  | "listing_type"
  | "listing_type_label"
  | "area_sqm"
  | "bedrooms"
  | "ownership_type_label"
  | "finishing_label"
  | "cover"
  | "price_period_label"
  | "governorate"
  | "area"
  | "is_sold"
>;

/* ============================ أدوات رسم بطاقة المشاركة ============================ */

function roundRectPath(ctx: CanvasRenderingContext2D, x: number, y: number, w: number, h: number, r: number) {
  const radius = Math.min(r, w / 2, h / 2);
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + w, y, x + w, y + h, radius);
  ctx.arcTo(x + w, y + h, x, y + h, radius);
  ctx.arcTo(x, y + h, x, y, radius);
  ctx.arcTo(x, y, x + w, y, radius);
  ctx.closePath();
}

function loadImage(src: string): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const img = new window.Image();
    img.decoding = "async";
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error("image load failed"));
    img.src = src;
  });
}

function wrapLines(ctx: CanvasRenderingContext2D, text: string, maxWidth: number, maxLines: number): string[] {
  const words = text.trim().split(/\s+/).filter(Boolean);
  const lines: string[] = [];
  let line = "";
  let truncated = false;

  for (let i = 0; i < words.length; i++) {
    const test = line ? `${line} ${words[i]}` : words[i];

    if (ctx.measureText(test).width > maxWidth && line) {
      if (lines.length === maxLines - 1) {
        truncated = true;
        break;
      }
      lines.push(line);
      line = words[i];
    } else {
      line = test;
    }
  }

  if (line && lines.length < maxLines) lines.push(line);

  if (truncated && lines.length > 0) {
    let last = lines[lines.length - 1];
    while (last.length > 1 && ctx.measureText(`${last}…`).width > maxWidth) {
      last = last.slice(0, -1);
    }
    lines[lines.length - 1] = `${last.trimEnd()}…`;
  }

  return lines;
}

const hexOk = (value: string | null | undefined, fallback: string) =>
  /^#[0-9a-fA-F]{6}$/.test((value || "").trim()) ? (value as string).trim() : fallback;

function drawShareCard(
  canvas: HTMLCanvasElement,
  property: ShareProperty,
  settings: Settings,
  shareUrl: string,
  cover: HTMLImageElement | null,
) {
  const W = 1200;
  const H = 630;
  const ctx = canvas.getContext("2d");
  if (!ctx) return;

  const brand = hexOk(settings.primary_color, "#0b5d4e");
  const accent = hexOk(settings.accent_color, "#c8963e");
  const brandDark = mixHex(brand, "#000000", 0.45);
  const brandDeeper = mixHex(brand, "#000000", 0.68);
  const accentLight = mixHex(accent, "#ffffff", 0.28);

  ctx.clearRect(0, 0, W, H);
  ctx.direction = "rtl";
  ctx.textBaseline = "alphabetic";

  // الخلفية المتدرجة
  const bg = ctx.createLinearGradient(0, 0, W, H);
  bg.addColorStop(0, brandDeeper);
  bg.addColorStop(0.55, brandDark);
  bg.addColorStop(1, brand);
  ctx.fillStyle = bg;
  ctx.fillRect(0, 0, W, H);

  // زخارف دائرية
  const glow = ctx.createRadialGradient(1130, -40, 20, 1130, -40, 420);
  glow.addColorStop(0, `${accent}66`);
  glow.addColorStop(1, "rgba(0,0,0,0)");
  ctx.fillStyle = glow;
  ctx.fillRect(0, 0, W, H);

  const glow2 = ctx.createRadialGradient(40, H + 40, 20, 40, H + 40, 380);
  glow2.addColorStop(0, `${brand}99`);
  glow2.addColorStop(1, "rgba(0,0,0,0)");
  ctx.fillStyle = glow2;
  ctx.fillRect(0, 0, W, H);

  // ===== لوحة الصورة (يسار البطاقة) =====
  const px = 48;
  const py = 48;
  const pw = 520;
  const ph = H - 96;

  ctx.save();
  roundRectPath(ctx, px, py, pw, ph, 30);
  ctx.clip();

  if (cover) {
    const scale = Math.max(pw / cover.width, ph / cover.height);
    const dw = cover.width * scale;
    const dh = cover.height * scale;
    ctx.drawImage(cover, px + (pw - dw) / 2, py + (ph - dh) / 2, dw, dh);
  } else {
    const ph2 = ctx.createLinearGradient(px, py, px + pw, py + ph);
    ph2.addColorStop(0, mixHex(brand, "#ffffff", 0.22));
    ph2.addColorStop(1, brandDark);
    ctx.fillStyle = ph2;
    ctx.fillRect(px, py, pw, ph);
  }

  // تدرج سفلي فوق الصورة
  const shade = ctx.createLinearGradient(0, py + ph - 190, 0, py + ph);
  shade.addColorStop(0, "rgba(0,0,0,0)");
  shade.addColorStop(1, "rgba(0,0,0,0.62)");
  ctx.fillStyle = shade;
  ctx.fillRect(px, py + ph - 190, pw, 190);

  // شارة كود العقار أعلى الصورة
  ctx.font = "700 24px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.textAlign = "center";
  ctx.textBaseline = "middle";
  const codeText = property.code;
  const codeW = ctx.measureText(codeText).width + 36;
  roundRectPath(ctx, px + pw - codeW - 18, py + 18, codeW, 46, 23);
  ctx.fillStyle = "rgba(10, 20, 18, 0.72)";
  ctx.fill();
  ctx.fillStyle = "#ffffff";
  ctx.fillText(codeText, px + pw - codeW / 2 - 18, py + 42);

  // حالة العقار أسفل الصورة
  if (property.is_sold) {
    ctx.font = "800 24px Cairo, 'Segoe UI', Tahoma, sans-serif";
    const soldW = ctx.measureText("مباع") .width + 40;
    roundRectPath(ctx, px + 18, py + ph - 62, soldW, 44, 22);
    ctx.fillStyle = accent;
    ctx.fill();
    ctx.fillStyle = "#ffffff";
    ctx.fillText("مباع", px + 18 + soldW / 2, py + ph - 39);
  }
  ctx.restore();

  // إطار لوحة الصورة
  ctx.save();
  roundRectPath(ctx, px, py, pw, ph, 30);
  ctx.strokeStyle = "rgba(255,255,255,0.2)";
  ctx.lineWidth = 2;
  ctx.stroke();
  ctx.restore();

  // ===== عمود النصوص (يمين البطاقة) =====
  const rightX = W - 64;

  // الهوية
  ctx.textAlign = "right";
  ctx.textBaseline = "alphabetic";
  ctx.fillStyle = accent;
  roundRectPath(ctx, rightX - 40, 66, 40, 5, 2.5);
  ctx.fill();

  ctx.font = "800 27px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.fillStyle = "#ffffff";
  ctx.fillText(settings.office_name, rightX, 112);

  if (settings.office_tagline) {
    ctx.font = "500 17px Cairo, 'Segoe UI', Tahoma, sans-serif";
    ctx.fillStyle = "rgba(255,255,255,0.62)";
    ctx.fillText(settings.office_tagline, rightX, 142);
  }

  // نوع العرض + الموقع
  const location = [property.area?.name_ar, property.governorate?.name_ar].filter(Boolean).join("، ");
  const eyebrow = [property.listing_type_label, location].filter(Boolean).join("  •  ");
  ctx.font = "700 20px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.fillStyle = accentLight;
  ctx.fillText(eyebrow, rightX, 188);

  // العنوان
  const maxTextW = rightX - (px + pw + 44);
  ctx.font = "800 43px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.fillStyle = "#ffffff";
  const lines = wrapLines(ctx, property.title, maxTextW, 3);
  let y = 252;
  for (const line of lines) {
    ctx.fillText(line, rightX, y);
    y += 62;
  }

  // السعر
  const priceY = Math.max(y + 6, 400);
  if (property.price_hidden || !property.price_formatted) {
    ctx.font = "800 38px Cairo, 'Segoe UI', Tahoma, sans-serif";
    ctx.fillStyle = accentLight;
    ctx.fillText("السعر عند التواصل", rightX, priceY);
    ctx.font = "600 19px Cairo, 'Segoe UI', Tahoma, sans-serif";
    ctx.fillStyle = "rgba(255,255,255,0.6)";
    ctx.fillText("تواصل عبر واتساب لمعرفة السعر", rightX, priceY + 32);
  } else {
    ctx.font = "800 44px Cairo, 'Segoe UI', Tahoma, sans-serif";
    ctx.fillStyle = accentLight;
    ctx.fillText(property.price_formatted, rightX, priceY);
  }

  // شارات المواصفات
  const pills: string[] = [];
  if (property.area_sqm !== null && property.area_sqm !== undefined) pills.push(`${formatInt(property.area_sqm)} م²`);
  if (property.bedrooms) pills.push(`${property.bedrooms} غرف نوم`);
  if (property.ownership_type_label) pills.push(property.ownership_type_label);
  if (property.finishing_label) pills.push(property.finishing_label);

  let pillRight = rightX;
  const pillY = priceY + (property.price_hidden ? 74 : 40);
  const pillH = 44;
  ctx.font = "600 19px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.textAlign = "center";
  ctx.textBaseline = "middle";

  for (const text of pills) {
    const tw = Math.min(ctx.measureText(text).width, maxTextW - 28);
    const w = tw + 34;
    if (pillRight - w < rightX - maxTextW) break;

    roundRectPath(ctx, pillRight - w, pillY, w, pillH, 22);
    ctx.fillStyle = "rgba(255,255,255,0.13)";
    ctx.fill();
    ctx.strokeStyle = "rgba(255,255,255,0.18)";
    ctx.lineWidth = 1;
    ctx.stroke();

    ctx.fillStyle = "rgba(255,255,255,0.94)";
    ctx.fillText(text, pillRight - w / 2, pillY + pillH / 2 + 1);
    pillRight -= w + 10;
  }

  // خط فاصل + بيانات التواصل
  const footerY = H - 78;
  ctx.strokeStyle = "rgba(255,255,255,0.16)";
  ctx.lineWidth = 1.5;
  // في RTL نقطة البداية يمين: نرسم الخط من اليمين لليسار
  ctx.beginPath();
  ctx.moveTo(rightX, footerY);
  ctx.lineTo(rightX - maxTextW, footerY);
  ctx.stroke();

  ctx.font = "600 19px Cairo, 'Segoe UI', Tahoma, sans-serif";
  ctx.textBaseline = "middle";
  ctx.fillStyle = "rgba(255,255,255,0.82)";
  ctx.textAlign = "right";
  const phone = settings.phone_primary || settings.whatsapp_number;
  ctx.fillText(`\u2066${phone}\u2069`, rightX, H - 42);

  ctx.textAlign = "left";
  ctx.fillStyle = "rgba(255,255,255,0.6)";
  let host = "aqar";
  try {
    host = new URL(shareUrl).host;
  } catch {
    /* ignore */
  }
  ctx.fillText(`\u2066${host}\u2069`, rightX - maxTextW, H - 42);

  // شريط سفلي بلون اللهجة
  const bar = ctx.createLinearGradient(0, H - 10, 0, H);
  bar.addColorStop(0, accent);
  bar.addColorStop(1, accentLight);
  ctx.fillStyle = bar;
  ctx.fillRect(0, H - 8, W, 8);
}

/* ============================ المكوّن الرئيسي ============================ */

export function PropertyActions({
  settings,
  property,
  shareUrl: shareUrlProp,
}: {
  settings: Settings;
  property: ShareProperty;
  shareUrl?: string;
}) {
  const [open, setOpen] = useState(false);
  const [copied, setCopied] = useState(false);
  const [rendering, setRendering] = useState(false);
  const canvasRef = useRef<HTMLCanvasElement | null>(null);

  const shareUrl = shareUrlProp || `${siteUrl()}/property/${property.code}`;
  const hidden = property.price_hidden || !property.price_formatted;
  const waHref = propertyWhatsAppHref(settings, property, hidden ? "price" : "inquiry");
  const shareText = `${property.title} — ${hidden ? "السعر عند التواصل" : property.price_formatted} | ${settings.office_name}`;

  // رسم البطاقة عند فتح النافذة
  useEffect(() => {
    if (!open) return;
    let cancelled = false;

    (async () => {
      setRendering(true);
      try {
        const fonts = (document as Document & { fonts?: FontFaceSet }).fonts;
        if (fonts?.ready) await fonts.ready;
      } catch {
        /* تجاهل */
      }

      const canvas = canvasRef.current;
      if (!canvas) return;

      let img: HTMLImageElement | null = null;
      const src = property.cover?.thumb || property.cover?.large;
      if (src) {
        try {
          img = await loadImage(src);
        } catch {
          img = null;
        }
      }

      if (cancelled) return;
      drawShareCard(canvas, property, settings, shareUrl, img);
      setRendering(false);
    })();

    return () => {
      cancelled = true;
      setRendering(false);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open]);

  // إغلاق بـ Esc + قفل التمرير
  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setOpen(false);
    };
    window.addEventListener("keydown", onKey);
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    setCopied(false);

    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = prev;
    };
  }, [open]);

  const handleDownload = useCallback(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;

    canvas.toBlob((blob) => {
      if (!blob) return;
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `aqar-${property.code}.png`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 4000);
    }, "image/png");
  }, [property.code]);

  const handleCopy = useCallback(async () => {
    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(shareUrl);
      } else {
        const ta = document.createElement("textarea");
        ta.value = shareUrl;
        ta.style.position = "fixed";
        ta.style.opacity = "0";
        document.body.appendChild(ta);
        ta.select();
        document.execCommand("copy");
        ta.remove();
      }
      setCopied(true);
      trackEvent({ propertyCode: property.code }, "share");
      setTimeout(() => setCopied(false), 2200);
    } catch {
      /* تجاهل */
    }
  }, [property.code, shareUrl]);

  const handleNativeShare = useCallback(async () => {
    if (typeof navigator.share !== "function") return;
    try {
      await navigator.share({ title: property.title, text: shareText, url: shareUrl });
      trackEvent({ propertyCode: property.code }, "share");
    } catch {
      /* ألغى المستخدم المشاركة */
    }
  }, [property.code, property.title, shareText, shareUrl]);

  const socials = [
    {
      label: "واتساب",
      href: `https://wa.me/?text=${encodeURIComponent(`${shareText}\n${shareUrl}`)}`,
      Icon: WhatsAppIcon,
      className: "bg-[#25D366]/12 text-[#128C4A] hover:bg-[#25D366] hover:text-white",
    },
    {
      label: "فيسبوك",
      href: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`,
      Icon: FacebookIcon,
      className: "bg-[#1877F2]/10 text-[#1877F2] hover:bg-[#1877F2] hover:text-white",
    },
    {
      label: "تيليغرام",
      href: `https://t.me/share/url?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(shareText)}`,
      Icon: TelegramIcon,
      className: "bg-[#229ED9]/12 text-[#1b87b8] hover:bg-[#229ED9] hover:text-white",
    },
  ];

  return (
    <>
      <div className="space-y-3">
        {/* واتساب */}
        <a
          href={waHref}
          target="_blank"
          rel="noopener noreferrer"
          onClick={() => trackEvent({ propertyCode: property.code }, "whatsapp_click")}
          className="btn btn-whatsapp btn-lg w-full"
        >
          <WhatsAppIcon className="size-5" />
          {hidden ? "اطلب السعر عبر واتساب" : "تواصل عبر واتساب"}
        </a>

        {/* الاتصال */}
        <div className="grid grid-cols-2 gap-2.5">
          <a
            href={telLink(settings.phone_primary)}
            onClick={() => trackEvent({ propertyCode: property.code }, "call_click")}
            className="btn btn-outline"
          >
            <Phone className="size-4 text-brand" />
            اتصل بالمكتب
          </a>
          <button type="button" onClick={() => setOpen(true)} className="btn btn-dark">
            <Share2 className="size-4" />
            مشاركة العقار
          </button>
        </div>

        {/* المفضلة والمقارنة */}
        <div className="grid grid-cols-2 gap-2.5">
          <FavoriteButton id={property.id} title={property.title} variant="pill" />
          <CompareButton id={property.id} title={property.title} variant="pill" />
        </div>

        {settings.phone_primary && (
          <p className="text-center text-[12px] text-ink/50">
            هاتف المكتب:{" "}
            <a href={telLink(settings.phone_primary)} dir="ltr" className="font-bold text-ink/75 hover:text-brand">
              {settings.phone_primary}
            </a>
          </p>
        )}
      </div>

      {/* نافذة المشاركة */}
      {open && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="مشاركة العقار"
          className="fixed inset-0 z-[1200] flex items-center justify-center overflow-y-auto bg-ink/70 p-4 backdrop-blur-sm"
          onClick={() => setOpen(false)}
        >
          <div
            className="animate-fade-up my-auto w-full max-w-2xl rounded-3xl bg-white p-5 shadow-2xl sm:p-6"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="mb-4 flex items-center justify-between">
              <div>
                <h3 className="text-lg font-extrabold text-ink">بطاقة مشاركة العقار</h3>
                <p className="mt-0.5 text-[12.5px] text-ink/55">حمّل البطاقة أو شارك الرابط مباشرة على منصات التواصل</p>
              </div>
              <button
                type="button"
                onClick={() => setOpen(false)}
                aria-label="إغلاق"
                className="grid size-10 place-items-center rounded-xl text-ink/60 transition-colors hover:bg-brand-soft hover:text-brand"
              >
                <X className="size-5" />
              </button>
            </div>

            <div className="relative overflow-hidden rounded-2xl border border-line bg-brand-darker">
              <canvas
                ref={canvasRef}
                width={1200}
                height={630}
                className="block h-auto w-full"
                aria-label={`بطاقة مشاركة العقار ${property.code}`}
              />
              {rendering && (
                <div className="absolute inset-0 grid place-items-center bg-ink/40 text-xs font-bold text-white">
                  جارٍ تجهيز البطاقة...
                </div>
              )}
            </div>

            <div className="mt-4 grid gap-2.5 sm:grid-cols-2">
              <button type="button" onClick={handleDownload} className="btn btn-primary">
                <Download className="size-4" />
                تحميل البطاقة (PNG)
              </button>
              <button type="button" onClick={handleCopy} className="btn btn-outline">
                {copied ? <Check className="size-4 text-emerald-600" /> : <Copy className="size-4" />}
                {copied ? "تم نسخ الرابط" : "نسخ رابط العقار"}
              </button>
            </div>

            {typeof navigator !== "undefined" && typeof navigator.share === "function" && (
              <button type="button" onClick={handleNativeShare} className="btn btn-dark mt-2.5 w-full">
                <Share2 className="size-4" />
                مشاركة عبر تطبيقات الجهاز
              </button>
            )}

            <div className="mt-4 border-t border-dashed border-line pt-4">
              <p className="mb-2.5 text-xs font-bold text-ink/55">أو شارك الرابط عبر:</p>
              <div className="flex flex-wrap gap-2">
                {socials.map(({ label, href, Icon, className }) => (
                  <a
                    key={label}
                    href={href}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={() => trackEvent({ propertyCode: property.code }, "share")}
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
                  onClick={() => trackEvent({ propertyCode: property.code }, "share")}
                  className="inline-flex items-center gap-2 rounded-xl bg-ink/5 px-3.5 py-2 text-[13px] font-bold text-ink transition-colors hover:bg-ink hover:text-white"
                >
                  <span className="text-sm font-black leading-none">𝕏</span>
                  منصة X
                </a>
              </div>
            </div>

            <p className="mt-4 flex items-center justify-center gap-1.5 text-[11.5px] text-ink/45">
              <ImageDown className="size-3.5" />
              تُنشأ البطاقة داخل متصفحك مباشرة دون رفعها إلى أي خادم.
            </p>
          </div>
        </div>
      )}
    </>
  );
}
