import Link from "./StoreLink";
import { ArrowUpLeft, Building2, MapPinned, Search } from "lucide-react";
import { sectionEnabled } from "@/lib/sections";
import type { PropertyCardData, SiteData } from "@/lib/types";
import { PropertyCard } from "./PropertyCard";
import { HomeSearch } from "./HomeSearch";

import Image from "next/image";

const links=[["/properties","العقارات"],["/projects","المشاريع"],["/cars","السيارات"],["/map","الخريطة"],["/sold","الإنجازات"],["/diaspora","للمغتربين"],["/about","عن المكتب"],["/contact","تواصل معنا"]];

export function DesignHome({site,items}:{site:SiteData;items:PropertyCardData[]}) {
  const {settings:s,filters}=site;
  const premium=s.design==="luxury";
  const hero=items[0];
  const photo=hero?.cover?.large||hero?.cover?.thumb||"/designs/"+s.design+".jpg";
  const enabled=s.enable_properties!=="0";
  const destination=enabled?"/properties":s.enable_projects!=="0"?"/projects":s.enable_vehicles!=="0"?"/cars":"/contact";
  return <>
    {premium?<section className="estate-hero">
      <Image priority fill sizes="100vw" className="object-cover" src={photo} alt={hero?.title||""}/>
      <div><span>◆　{s.office_tagline}</span><h1>{s.hero_title}</h1>
      <p>{s.hero_subtitle}</p>
      <Link href={destination}>استكشف المجموعة <ArrowUpLeft/></Link></div>
      {hero&&<Link className="estate-focus" href={"/property/"+hero.code}><small>اختيار المكتب　/　{hero.code}</small><br/>{hero.title}</Link>}
    </section>:<section className="market-hero">
      <div><span><Search size={16}/> {s.office_tagline}</span><h1>{s.hero_title}</h1><p>{s.hero_subtitle}</p>
      {enabled?<HomeSearch filters={filters}/>:<Link className="btn btn-primary" href={destination}>تصفّح العروض</Link>}</div>
      <div className="market-photo"><Image priority fill sizes="(max-width:760px) 100vw, 45vw" className="object-cover" src={photo} alt={hero?.title||""}/>
      {enabled&&<Link href="/map"><MapPinned/> ابحث على الخريطة</Link>}</div>
    </section>}
    <div className="design-body">
      {items.length>0&&<><div className="design-title"><h2>{premium?"عقارات مختارة":"اكتشف أحدث المنازل"}</h2><Link href="/properties">عرض الكل ←</Link></div>
      <div className="design-grid">{items.map(property=><PropertyCard key={property.id} property={property} settings={s}/>)}</div></>}
      {premium&&enabled&&<HomeSearch filters={filters}/>}
      <nav className="design-categories">{links.slice(0,4).filter(([url])=>sectionEnabled(s,url)).map(([url,name])=><Link key={url} href={url}>{name}<ArrowUpLeft/></Link>)}</nav>
    </div>
  </>
}

export function PlatformHome(){
  const contact=process.env.PLATFORM_CONTACT_EMAIL;
  return <div className="platform-home">
    <header><b><Building2/> منصة عقار</b><a href="#designs">التصاميم</a><a href="#plans">الاشتراكات</a></header>
    <section><div><span>للمكاتب العقارية</span><h1>مكتبك العقاري<br/>باسمك وعنوانك.</h1>
    <p>انشر عقاراتك، نظّم استفسارات العملاء، وأدر فريقك من لوحة واحدة. اختر عنواناً على منصتنا أو اربط نطاقك الخاص.</p>
    <a className="platform-action" href="#designs">جرّب التصاميم <ArrowUpLeft/></a></div>
    <div className="platform-photo"><Image fill priority src="/designs/modern.jpg" sizes="50vw" alt="مساحة سكنية" className="object-cover"/></div></section>
    <h2 id="designs">اختر واجهة مكتبك</h2>
    <div className="design-grid">{[["classic","كلاسيكي","تصفّح مألوف وبحث تفصيلي"],["luxury","فاخر","صور بانورامية وتفاصيل ذهبية"],["modern","عصري","بحث سريع وبطاقات مرنة"]].map(([key,title,desc])=>
      <a key={key} href={"/preview/"+key}><Image width={640} height={400} src={"/designs/"+key+"-preview.png"} alt={title}/><h3>{title} ↖</h3>{desc}</a>)}</div>
    <h2 id="plans">اشتراكات تناسب مكتبك</h2>
    <div className="design-grid">{["تجربة لمدة 14 يوماً","اشتراك شهري","اشتراك سنوي"].map(plan=><article key={plan}><h3>{plan}</h3>
      <p>موقع مخصّص وقاعدة بيانات مستقلة، مع إمكانية تبديل التصميم في أي وقت.</p>
      {contact&&<a className="platform-action" href={"mailto:"+contact+"?subject="+encodeURIComponent(plan)}>اطلب التفاصيل</a>}</article>)}</div>
  </div>
}
