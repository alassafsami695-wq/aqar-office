"use client";

import { storePath } from "@/lib/store-path";
import { useEffect, useState } from "react";
import Link from "@/components/StoreLink";
import { Heart, Trash2, ArrowLeft } from "lucide-react";
import type { PropertyCardData, Settings } from "@/lib/types";
import { useApp } from "./AppProviders";
import { PropertyCard } from "./PropertyCard";
import { EmptyState } from "./SectionHeading";

/** قائمة العقارات المفضلة المحفوظة في متصفح الزائر (localStorage) */
export function FavoritesList({ settings }: { settings: Settings }) {
  const { favorites, ready, clearFavorites, notify } = useApp();
  const [items, setItems] = useState<PropertyCardData[]>([]);
  const [loading, setLoading] = useState(false);

  const idsKey = favorites.join(",");

  useEffect(() => {
    if (!ready) return;

    if (favorites.length === 0) {
      setItems([]);
      setLoading(false);
      return;
    }

    let cancelled = false;
    setLoading(true);

    (async () => {
      try {
        const res = await fetch(storePath(`/api/v1/properties?ids=${idsKey}&per_page=30`), {
          headers: { Accept: "application/json" },
        });
        const json = res.ok ? await res.json() : null;
        const list: PropertyCardData[] = Array.isArray(json?.data) ? json.data : [];
        if (cancelled) return;

        const ordered = favorites
          .map((id) => list.find((p) => p.id === id))
          .filter((p): p is PropertyCardData => Boolean(p));
        setItems(ordered);
      } catch {
        if (!cancelled) setItems([]);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();

    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [idsKey, ready]);

  if (!ready) {
    return (
      <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
        {[0, 1, 2].map((i) => (
          <div key={i} className="card h-96 animate-pulse bg-white/60" />
        ))}
      </div>
    );
  }

  if (favorites.length === 0) {
    return (
      <EmptyState
        icon={<Heart className="size-8" />}
        title="قائمة المفضلة فارغة"
        description="اضغط على أيقونة القلب في أي عقار لإضافته إلى مفضلتك، وستبقى محفوظة في متصفحك لتعود إليها لاحقاً."
        action={
          <Link href="/properties" className="btn btn-primary">
            تصفّح العقارات
            <ArrowLeft className="size-4" />
          </Link>
        }
      />
    );
  }

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p className="text-[13px] text-ink/60">
          لديك <span className="font-extrabold text-ink">{favorites.length}</span> عقار في المفضلة — محفوظة على هذا الجهاز
          فقط.
        </p>
        <button
          type="button"
          onClick={() => {
            clearFavorites();
            notify("تم مسح قائمة المفضلة", "info");
          }}
          className="btn btn-ghost btn-sm !text-rose-600 hover:!bg-rose-50"
        >
          <Trash2 className="size-4" />
          مسح الكل
        </button>
      </div>

      {loading && items.length === 0 ? (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
          {[0, 1, 2].map((i) => (
            <div key={i} className="card h-96 animate-pulse bg-white/60" />
          ))}
        </div>
      ) : items.length === 0 ? (
        <EmptyState
          icon={<Heart className="size-8" />}
          title="العقارات المحفوظة لم تعد متاحة"
          description="قد تكون العقارات التي حفظتها قد بيعت أو أُزيلت من الموقع. تصفّح العقارات المتاحة حالياً."
          action={
            <Link href="/properties" className="btn btn-primary">
              تصفّح العقارات
            </Link>
          }
        />
      ) : (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((p) => (
            <PropertyCard key={p.id} property={p} settings={settings} />
          ))}
        </div>
      )}
    </div>
  );
}
