import Image from "next/image";
import { Quote, Star, UserRound } from "lucide-react";
import type { TestimonialData } from "@/lib/types";

function Stars({ rating }: { rating: number }) {
  const n = Math.max(0, Math.min(5, Math.round(rating)));

  return (
    <div className="flex items-center gap-0.5" aria-label={`التقييم ${n} من 5`}>
      {Array.from({ length: 5 }).map((_, i) => (
        <Star key={i} className={`size-4 ${i < n ? "fill-accent text-accent" : "text-ink/15"}`} />
      ))}
    </div>
  );
}

export function TestimonialCard({ t }: { t: TestimonialData }) {
  const initials = t.name.trim().slice(0, 1) || "ع";

  return (
    <figure className="card relative flex h-full flex-col p-5">
      <Quote className="absolute left-5 top-5 size-8 text-brand-tint" aria-hidden="true" />
      <Stars rating={t.rating} />
      <blockquote className="mt-3 flex-1 text-[13.5px] leading-8 text-ink/75">“{t.content}”</blockquote>
      <figcaption className="mt-4 flex items-center gap-3 border-t border-dashed border-line pt-4">
        <span className="relative grid size-11 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-soft text-brand">
          {t.avatar ? (
            <Image src={t.avatar} alt={t.name} fill sizes="44px" className="object-cover" />
          ) : (
            <>
              <UserRound className="size-5 opacity-40" />
              <span className="absolute text-sm font-extrabold">{initials}</span>
            </>
          )}
        </span>
        <span>
          <span className="block text-sm font-extrabold text-ink">{t.name}</span>
          {t.area && <span className="block text-xs text-ink/50">{t.area}</span>}
        </span>
      </figcaption>
    </figure>
  );
}

export function TestimonialsGrid({
  items,
  limit,
}: {
  items: TestimonialData[];
  limit?: number;
}) {
  const list = limit ? items.slice(0, limit) : items;

  if (list.length === 0) return null;

  return (
    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      {list.map((t) => (
        <TestimonialCard key={t.id} t={t} />
      ))}
    </div>
  );
}
