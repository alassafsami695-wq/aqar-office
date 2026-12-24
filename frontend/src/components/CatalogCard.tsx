import Image from "next/image";
import Link from "./StoreLink";
import { ArrowUpLeft, ImageOff, MessageCircle } from "lucide-react";

type CardProps = {
  design:string|null; href:string; cover:string|null|undefined; title:string; status:string;
  location:string; price:string; facts:string[]; contact:string; progress?:number;
};
export function CatalogCard({design,href,cover,title,status,location,price,facts,contact,progress}:CardProps) {
  const picture=<Link className="catalog-photo" href={href} aria-label={title}>
    {cover?<Image fill sizes="(max-width:760px) 95vw, 46vw" src={cover} alt={title} className="object-cover"/>:<ImageOff/>}
  </Link>;
  const more=<div className="catalog-links"><Link href={href}>التفاصيل <ArrowUpLeft size={18}/></Link>
    {contact&&<a href={contact} target="_blank" rel="noopener noreferrer" aria-label="واتساب"><MessageCircle size={20}/></a>}</div>;
  if(design==="luxury") return <article className="catalog-item editorial">
    {picture}<div><small>{status}　/　{location}</small><Link href={href}><h3>{title}</h3></Link>
    <p>{facts.join("　·　")}</p><strong>{price}</strong>{more}</div>
  </article>;
  return <article className="catalog-item capsule">
    <div>{picture}<span>{status}</span></div>
    <div><strong>{price}</strong><Link href={href}><h3>{title}</h3></Link>
    <small>{location}</small>
    {progress!==undefined&&<progress max="100" value={progress}/>}
    <div className="capsule-specs">{facts.map((f,i)=><span key={i}>{f}</span>)}</div>{more}</div>
  </article>;
}
