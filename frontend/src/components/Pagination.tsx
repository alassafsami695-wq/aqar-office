import Link from "@/components/StoreLink";
import { ChevronRight, ChevronLeft } from "lucide-react";
import type { PaginationMeta } from "@/lib/types";
import { cn } from "@/lib/utils";

/** بناء رابط صفحة مع الحفاظ على الفلاتر الحالية */
export function pageHref(basePath: string, params: Record<string, string>, page: number): string {
  const sp = new URLSearchParams();

  for (const [k, v] of Object.entries(params)) {
    if (!v || k === "page") continue;
    sp.set(k, v);
  }

  if (page > 1) sp.set("page", String(page));

  const qs = sp.toString();

  return qs ? `${basePath}?${qs}` : basePath;
}

/** أرقام الصفحات المختصرة: 1 … 4 5 6 … 20 */
function pageWindow(current: number, last: number): (number | "ellipsis")[] {
  if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1);

  const pages = new Set<number>([1, last, current, current - 1, current + 1]);
  if (current <= 3) [2, 3, 4].forEach((p) => pages.add(p));
  if (current >= last - 2) [last - 1, last - 2, last - 3].forEach((p) => pages.add(p));

  const sorted = [...pages].filter((p) => p >= 1 && p <= last).sort((a, b) => a - b);
  const out: (number | "ellipsis")[] = [];

  sorted.forEach((p, i) => {
    if (i > 0 && p - sorted[i - 1] > 1) out.push("ellipsis");
    out.push(p);
  });

  return out;
}

export function Pagination({
  meta,
  basePath,
  params = {},
}: {
  meta: PaginationMeta;
  basePath: string;
  params?: Record<string, string>;
}) {
  if (meta.last_page <= 1) return null;

  const current = meta.current_page;
  const last = meta.last_page;

  return (
    <nav aria-label="ترقيم الصفحات" className="mt-10 flex flex-wrap items-center justify-center gap-1.5">
      {current > 1 ? (
        <Link
          href={pageHref(basePath, params, current - 1)}
          rel="prev"
          className="btn btn-outline btn-sm"
          aria-label="الصفحة السابقة"
        >
          <ChevronRight className="size-4" />
          السابق
        </Link>
      ) : (
        <span className="btn btn-outline btn-sm pointer-events-none opacity-40" aria-disabled="true">
          <ChevronRight className="size-4" />
          السابق
        </span>
      )}

      {pageWindow(current, last).map((p, i) =>
        p === "ellipsis" ? (
          <span key={`e-${i}`} className="px-1.5 text-ink/40">
            …
          </span>
        ) : (
          <Link
            key={p}
            href={pageHref(basePath, params, p)}
            aria-current={p === current ? "page" : undefined}
            aria-label={`الصفحة ${p}`}
            className={cn(
              "grid size-9 place-items-center rounded-xl text-sm font-extrabold transition-colors",
              p === current
                ? "bg-brand text-white shadow-[0_8px_18px_-8px_rgb(var(--brand-rgb)/0.9)]"
                : "border border-line bg-white text-ink/70 hover:border-brand hover:text-brand",
            )}
          >
            {p}
          </Link>
        ),
      )}

      {current < last ? (
        <Link
          href={pageHref(basePath, params, current + 1)}
          rel="next"
          className="btn btn-outline btn-sm"
          aria-label="الصفحة التالية"
        >
          التالي
          <ChevronLeft className="size-4" />
        </Link>
      ) : (
        <span className="btn btn-outline btn-sm pointer-events-none opacity-40" aria-disabled="true">
          التالي
          <ChevronLeft className="size-4" />
        </span>
      )}
    </nav>
  );
}
