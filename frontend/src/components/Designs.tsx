import Link from "./StoreLink";
import { ArrowUpLeft, Building2, MapPinned, Search } from "lucide-react";
import { sectionEnabled } from "@/lib/sections";
import type { PropertyCardData, SiteData } from "@/lib/types";
import type { VehicleCardData } from "@/lib/types";
import { HomeSearch } from "./HomeSearch";

import Image from "next/image";

const links=[["/properties","العقارات"],["/projects","المشاريع"],["/cars","السيارات"],["/map","الخريطة"],["/sold","الإنجازات"],["/diaspora","للمغتربين"],["/about","عن المكتب"],["/contact","تواصل معنا"]];

export function DesignHome({site,items,cars}:{site:SiteData;items:PropertyCardData[];cars:VehicleCardData[]}) {
  const {settings:s,filters}=site;
  const premium=s.design==="luxury";
  const properties = sectionEnabled(s, "/properties");
  const vehicles = sectionEnabled(s, "/cars");
  const hero = !premium && s.design !== "modern" ? cars[0] ?? items[0] : items[0] ?? cars[0];
  const href = hero && ("mileage" in hero ? "/car/" : "/property/") + hero.code;
  const photo = hero?.cover?.large || hero?.cover?.thumb || "/designs/" + (s.design || "classic") + ".jpg";
  const destination = properties ? "/properties" : vehicles ? "/cars" : sectionEnabled(s,"/projects") ? "/projects" : "/contact";
  const search = (properties || vehicles) && <HomeSearch filters={filters} properties={properties} vehicles={vehicles}/>;
  const categories = links.slice(0,4).filter(([url])=>sectionEnabled(s,url));
  if (!premium && s.design !== "modern") return <section className="bg-[#101a20] text-white">
    <div className="container-app grid items-center gap-7 py-10 lg:grid-cols-2 lg:py-16">
      <div>
        <span className="inline-flex items-center gap-3 font-bold text-[#b4efcc]">
          <span className="h-px w-10 bg-current"/>{s.office_tagline || s.office_name}
        </span>
        <h1 className="my-5 text-4xl font-black leading-snug text-balance sm:text-5xl">{s.hero_title || s.office_name}</h1>
        <p className="max-w-lg leading-8 text-slate-300">{s.hero_subtitle}</p>
        <nav className="mt-7 flex flex-wrap gap-3">
          {[...categories, ["/contact","تواصل معنا"]].map(([url,name]) =>
            <Link key={url} href={url} className="flex min-h-11 items-center gap-2 rounded-full border border-white/30 px-4 hover:bg-white/15">
              {name}<ArrowUpLeft size={16}/>
            </Link>)}
        </nav>
      </div>
      <div className="relative aspect-[16/10] overflow-hidden rounded-3xl">
        <Image priority fill sizes="(min-width:1024px) 45vw, 100vw" className="object-cover" src={photo} alt={hero?.title || ""}/>
        {hero && href && <Link href={href} className="absolute inset-x-4 bottom-4 flex items-center justify-between gap-4 rounded-2xl bg-black/75 p-4">
          <span className="truncate">{hero.title}</span><ArrowUpLeft className="shrink-0"/>
        </Link>}
      </div>
      {search && <div className="text-ink lg:col-span-2">{search}</div>}
    </div>
  </section>;
  return <>
    {premium?<section className="estate-hero">
      <Image priority fill sizes="100vw" className="object-cover" src={photo} alt={hero?.title||""}/>
      <div><span>◆　{s.office_tagline}</span><h1>{s.hero_title || s.office_name}</h1>
      <p>{s.hero_subtitle}</p>
      <Link href={destination}>استكشف المجموعة <ArrowUpLeft/></Link></div>
      {hero&&href&&<Link className="estate-focus" href={href}><small>اختيار المكتب　/　{hero.code}</small><br/>{hero.title}</Link>}
    </section>:<section className="market-hero">
      <div><span><Search size={16}/> {s.office_tagline}</span><h1>{s.hero_title || s.office_name}</h1><p>{s.hero_subtitle}</p>
      {search?search:<Link className="btn btn-primary" href={destination}>تصفّح العروض</Link>}</div>
      <div className="market-photo"><Image priority fill sizes="(max-width:760px) 100vw, 45vw" className="object-cover" src={photo} alt={hero?.title||""}/>
      {properties&&<Link href="/map"><MapPinned/> ابحث على الخريطة</Link>}</div>
    </section>}
    <div className="design-body">
      {premium && search}
      {!!categories.length && <nav className="design-categories">{categories.map(([url,name])=><Link key={url} href={url}>{name}<ArrowUpLeft/></Link>)}</nav>}
    </div>
  </>
}

export function PlatformHome(){
  const contact=process.env.PLATFORM_CONTACT_EMAIL;
  return <div className="platform-home">
    <header><b><Building2/> منصة عقار</b><a href="#designs">التصاميم</a><a href="#plans">الاشتراكات</a></header>
    <section><div><span>لمكاتب العقارات والسيارات</span><h1>مكتبك<br/>باسمك وعنوانك.</h1>
    <p>اعرض العقارات والسيارات، نظّم استفسارات العملاء، وأدر فريقك من لوحة واحدة. اختر عنواناً على منصتنا أو اربط نطاقك الخاص.</p>
    <a className="platform-action" href="#designs">جرّب التصاميم <ArrowUpLeft/></a></div>
    <div className="platform-photo"><Image fill priority src="/designs/modern.jpg" sizes="50vw" alt="مساحة سكنية" className="object-cover"/></div></section>
    <h2 id="designs">اختر واجهة مكتبك</h2>
    <div className="design-grid">{[["classic","استوديو","واجهة داكنة تبرز السيارات والعقارات"],["luxury","فاخر","صور بانورامية وتفاصيل ذهبية"],["modern","عصري","بحث سريع وبطاقات مرنة"]].map(([key,title,desc])=>
      <a key={key} href={"/preview/"+key}><Image width={640} height={400} src={"/designs/"+key+"-preview.png"} alt={title}/><h3>{title} ↖</h3>{desc}</a>)}</div>
    <h2 id="plans">اشتراكات تناسب مكتبك</h2>
    <div className="design-grid">{["تجربة لمدة 14 يوماً","اشتراك شهري","اشتراك سنوي"].map(plan=><article key={plan}><h3>{plan}</h3>
      <p>موقع مخصّص وقاعدة بيانات مستقلة، مع إمكانية تبديل التصميم في أي وقت.</p>
      {contact&&<a className="platform-action" href={"mailto:"+contact+"?subject="+encodeURIComponent(plan)}>اطلب التفاصيل</a>}</article>)}</div>
  </div>
}
