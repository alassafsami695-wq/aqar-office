"use client";
import { useDesign } from "./StoreDesign";
import Link from "@/components/StoreLink";
import { ChevronLeft, Home } from "lucide-react";

export interface Crumb {
  label: string;
  href?: string;
}

/** مسار التنقل (Breadcrumb) — متوافق مع RTL */
export function Breadcrumbs({ items }: { items: Crumb[] }) {
  return (
    <nav aria-label="مسار التنقل" className="flex flex-wrap items-center gap-1.5 text-[12.5px] font-semibold text-ink/55">
      <Link href="/" className="inline-flex items-center gap-1 transition-colors hover:text-brand" aria-label="الرئيسية">
        <Home className="size-3.5" />
        الرئيسية
      </Link>
      {items.map((item, i) => (
        <span key={`${item.label}-${i}`} className="inline-flex items-center gap-1.5">
          <ChevronLeft className="size-3.5 text-ink/30" aria-hidden="true" />
          {item.href ? (
            <Link href={item.href} className="transition-colors hover:text-brand">
              {item.label}
            </Link>
          ) : (
            <span className="line-clamp-1 max-w-[16rem] text-ink/80 sm:max-w-md" aria-current="page">
              {item.label}
            </span>
          )}
        </span>
      ))}
    </nav>
  );
}

/** شريط عنوان داخلي للصفحات */
export function PageHeader({
  title,
  description,
  crumbs,
  children,
}: {
  title: string;
  description?: string;
  crumbs?: Crumb[];
  children?: React.ReactNode;
}) {
  const design=useDesign();
  if(design==="luxury") return <section className="salon-intro">
    {crumbs&&<Breadcrumbs items={crumbs}/>}
    <h1>{title}</h1>
    {description&&<p>{description}</p>}{children}
  </section>;
  if(design==="modern") return <section className="market-intro">
    <div>{crumbs&&<Breadcrumbs items={crumbs}/>}<h1>{title}</h1></div>
    {description&&<p>{description}</p>}{children}
  </section>;
  return (
    <section className="brand-band relative overflow-hidden text-white">
      <div className="pattern-dots pointer-events-none absolute inset-0 opacity-60" aria-hidden="true" />
      <div className="container-app relative py-10 sm:py-12">
        {crumbs && (
          <div className="mb-4 [&_a]:text-white/70 [&_a:hover]:text-white [&_nav]:text-white/60 [&_span[aria-current]]:text-white [&_svg]:text-white/35">
            <Breadcrumbs items={crumbs} />
          </div>
        )}
        <h1 className="text-2xl font-extrabold leading-snug sm:text-[34px]">{title}</h1>
        {description && <p className="mt-3 max-w-2xl text-[15px] leading-8 text-white/75">{description}</p>}
        {children}
      </div>
    </section>
  );
}
