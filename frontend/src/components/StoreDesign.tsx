"use client";

import Image from "next/image";
import { createContext, useContext, useRef } from "react";
import { Building2, Diamond, Heart, House, MapPin, Car, Globe2, Landmark, KeyRound, ArrowUpLeft, Phone, Menu, X, Info, Scale, BadgeCheck } from "lucide-react";
import Link, { usePathname } from "./StoreLink";
import { ThemeToggle } from "./ThemeToggle";
import { SocialLinks } from "./SiteHeader";
import { sectionEnabled } from "@/lib/sections";
import { telLink } from "@/lib/utils";
import type { Settings } from "@/lib/types";

const Style = createContext("classic");
export const useDesign = () => useContext(Style);
export function StoreDesign({design,children}:{design:string;children:React.ReactNode}) {
  return <Style.Provider value={design}>{children}</Style.Provider>;
}

const routes = [
  ["/","الرئيسية",House],["/properties","العقارات",Building2],["/map","الخريطة",MapPin],
  ["/projects","المشاريع",Landmark],["/cars","السيارات",Car],["/favorites","المفضلة",Heart],
  ["/compare","المقارنة",Scale],["/sold","الإنجازات",BadgeCheck],["/cars/sold","السيارات المباعة",Car],
  ["/diaspora","للمغتربين",Globe2],["/about","من نحن",Info],["/contact","تواصل معنا",Phone]
] as const;

export function DesignHeader({s}:{s:Settings}) {
  const luxury = s.design==="luxury";
  const menu = useRef<HTMLDialogElement>(null);
  const path = usePathname();
  const brand = <Link href="/" className="studio-brand">
    {s.office_logo ? <Image src={s.office_logo} width={42} height={42} alt=""/> : luxury?<Diamond/>:<Building2/>}
    <span>{s.office_name}</span>
  </Link>;
  const navigation = <nav aria-label="أقسام الموقع">
    {routes.filter(([href])=>sectionEnabled(s,href)).map(([href,label,Icon],index)=>
      <Link key={href} href={href} aria-current={path===href?"page":undefined} onClick={()=>menu.current?.close()}>
        {luxury?<small>{String(index+1).padStart(2,"0")}</small>:<Icon size={19}/>} {label}
      </Link>)}
  </nav>;
  return <header className={luxury?"salon-bar":"market-rail"}>
    <button className="menu-key" onClick={()=>menu.current?.showModal()} aria-label="فتح القائمة"><Menu/> <span>القائمة</span></button>
    {brand}
    {!luxury && navigation}
    <div className="studio-tools">
      <Link href="/favorites" aria-label="المفضلة"><Heart size={20}/></Link>
      <ThemeToggle/>
      {luxury&&<Link href="/contact">تواصل معنا <ArrowUpLeft size={18}/></Link>}
    </div>
    <dialog ref={menu} className="studio-menu">
      <button aria-label="إغلاق القائمة" onClick={()=>menu.current?.close()}><X/></button>
      {navigation}
    </dialog>
  </header>;
}

export function DesignFooter({s,login}:{s:Settings;login:string}) {
  const luxury = s.design==="luxury";
  const owner = <a href={login} rel="nofollow"><KeyRound size={15}/>دخول المكتب</a>;
  const phone = s.phone_primary && <a href={telLink(s.phone_primary)} dir="ltr">{s.phone_primary}</a>;
  const social = <SocialLinks settings={s} light={luxury}/>;
  if (!luxury) return <footer className="market-end">
    <strong>{s.office_name}</strong>{phone}{social}<Link href="/contact">مراسلة المكتب</Link>{owner}
  </footer>;
  return <footer className="salon-end">
    <div><Diamond/><h2>{s.office_name}</h2><p>{s.address_text}</p>{phone}{social}</div>
    <nav>{routes.slice(1).filter(([href])=>sectionEnabled(s,href)).map(([href,label])=>
      <Link key={href} href={href}>{label}</Link>)}</nav>
    <div><small>© {new Date().getFullYear()} {s.office_name}</small>{owner}</div>
  </footer>;
}
