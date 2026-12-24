"use client";

import { useCallback, useEffect, useState } from "react";
import Image from "next/image";
import { X, ChevronLeft, ChevronRight, Images, ImageOff } from "lucide-react";
import { cn } from "@/lib/utils";

export interface GalleryImage {
  id: number;
  url: string | null;
  thumb: string | null;
  is_cover?: boolean;
}

/** معرض صور العقار/المشروع/السيارة مع مصغّرات وعارض مكبّر (Lightbox) يدعم لوحة المفاتيح */
export function PropertyGallery({
  images,
  title,
  kindLabel = "العقار",
}: {
  images: GalleryImage[];
  title: string;
  kindLabel?: string;
}) {
  const list = images.filter((img): img is GalleryImage & { url: string } => Boolean(img.url));
  const [active, setActive] = useState(0);
  const [open, setOpen] = useState(false);

  const count = list.length;
  const current = list[Math.min(active, Math.max(0, count - 1))];

  const go = useCallback(
    (dir: 1 | -1) => {
      if (count < 2) return;
      setActive((i) => (i + dir + count) % count);
    },
    [count],
  );

  useEffect(() => {
    if (!open) return;

    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setOpen(false);
      if (e.key === "ArrowLeft") go(1);
      if (e.key === "ArrowRight") go(-1);
    };

    window.addEventListener("keydown", onKey);
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = prevOverflow;
    };
  }, [open, go]);

  if (count === 0) {
    return (
      <div className="surface flex aspect-[16/10] flex-col items-center justify-center gap-3 text-brand-muted sm:aspect-[16/9]">
        <ImageOff className="size-12" />
        <span className="text-sm font-bold">لا توجد صور متاحة لهذا {kindLabel} حالياً</span>
      </div>
    );
  }

  return (
    <div className="item-gallery space-y-3">
      {/* الصورة الرئيسية */}
      <button
        type="button"
        onClick={() => setOpen(true)}
        aria-label={`عرض الصورة الكبيرة (${active + 1} من ${count})`}
        className="group relative block aspect-[4/3] w-full overflow-hidden rounded-2xl bg-brand-tint sm:aspect-[16/10]"
      >
        <Image
          key={current.url}
          src={current.url}
          alt={`${title} - الصورة ${active + 1}`}
          fill
          priority
          sizes="(max-width: 1024px) 100vw, 58vw"
          className="object-cover transition-transform duration-500 group-hover:scale-[1.02]"
        />
        <span className="absolute inset-0 bg-gradient-to-t from-ink/45 via-transparent to-transparent opacity-70" />

        {current.is_cover && count > 1 && (
          <span className="chip absolute right-3 top-3 bg-white/95 text-brand-dark shadow-sm">الصورة الرئيسية</span>
        )}

        <span className="chip absolute bottom-3 left-3 bg-ink/70 text-white backdrop-blur-sm">
          <Images className="size-3.5" />
          {active + 1} / {count}
        </span>

        <span className="hidden absolute bottom-3 right-3 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-extrabold text-ink shadow-sm opacity-0 transition-opacity group-hover:opacity-100 sm:block">
          تكبير الصورة ⤢
        </span>

        {count > 1 && (
          <>
            <span
              role="button"
              tabIndex={-1}
              aria-hidden="true"
              onClick={(e) => {
                e.stopPropagation();
                go(-1);
              }}
              className="absolute right-2 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink shadow-md transition-all hover:bg-white hover:scale-105 sm:right-3"
            >
              <ChevronRight className="size-5" />
            </span>
            <span
              role="button"
              tabIndex={-1}
              aria-hidden="true"
              onClick={(e) => {
                e.stopPropagation();
                go(1);
              }}
              className="absolute left-2 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink shadow-md transition-all hover:bg-white hover:scale-105 sm:left-3"
            >
              <ChevronLeft className="size-5" />
            </span>
          </>
        )}
      </button>

      {/* المصغرات */}
      {count > 1 && (
        <div className="no-scrollbar flex gap-2 overflow-x-auto pb-1">
          {list.map((img, i) => (
            <button
              key={img.id}
              type="button"
              onClick={() => setActive(i)}
              aria-label={`عرض الصورة ${i + 1}`}
              aria-current={i === active}
              className={cn(
                "relative h-16 w-24 shrink-0 overflow-hidden rounded-xl border-2 bg-brand-tint transition-all sm:h-[68px] sm:w-28",
                i === active ? "border-accent shadow-md" : "border-transparent opacity-70 hover:opacity-100",
              )}
            >
              <Image
                src={img.thumb || img.url}
                alt={`${title} - مصغرة ${i + 1}`}
                fill
                sizes="112px"
                className="object-cover"
              />
            </button>
          ))}
        </div>
      )}

      {/* العارض المكبّر */}
      {open && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={`صور ${title}`}
          className="fixed inset-0 z-[1200] flex flex-col bg-ink/95 backdrop-blur-sm"
          onClick={() => setOpen(false)}
        >
          <div className="flex items-center justify-between px-4 py-3 text-white sm:px-6">
            <span className="text-sm font-bold">
              {active + 1} / {count}
            </span>
            <button
              type="button"
              onClick={() => setOpen(false)}
              aria-label="إغلاق العارض"
              className="grid size-10 place-items-center rounded-xl bg-white/10 transition-colors hover:bg-white/20"
            >
              <X className="size-5" />
            </button>
          </div>

          <div className="relative flex-1" onClick={(e) => e.stopPropagation()}>
            <Image
              key={current.url}
              src={current.url}
              alt={`${title} - الصورة ${active + 1}`}
              fill
              sizes="100vw"
              className="object-contain p-3 sm:p-6"
            />

            {count > 1 && (
              <>
                <button
                  type="button"
                  onClick={() => go(-1)}
                  aria-label="الصورة السابقة"
                  className="absolute right-3 top-1/2 grid size-12 -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white backdrop-blur transition-colors hover:bg-white/30 sm:right-6"
                >
                  <ChevronRight className="size-6" />
                </button>
                <button
                  type="button"
                  onClick={() => go(1)}
                  aria-label="الصورة التالية"
                  className="absolute left-3 top-1/2 grid size-12 -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white backdrop-blur transition-colors hover:bg-white/30 sm:left-6"
                >
                  <ChevronLeft className="size-6" />
                </button>
              </>
            )}
          </div>

          {count > 1 && (
            <div
              className="no-scrollbar flex justify-start gap-2 overflow-x-auto px-4 py-4 sm:justify-center sm:px-6"
              onClick={(e) => e.stopPropagation()}
            >
              {list.map((img, i) => (
                <button
                  key={img.id}
                  type="button"
                  onClick={() => setActive(i)}
                  aria-label={`عرض الصورة ${i + 1}`}
                  className={cn(
                    "relative h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 transition-all",
                    i === active ? "border-accent" : "border-transparent opacity-50 hover:opacity-90",
                  )}
                >
                  <Image src={img.thumb || img.url} alt="" fill sizes="80px" className="object-cover" />
                </button>
              ))}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
