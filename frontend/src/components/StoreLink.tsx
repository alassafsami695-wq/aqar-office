"use client";
import Link from "next/link";
import {usePathname as useNextPath, useRouter as useNextRouter} from "next/navigation";
import {createContext,useContext,type ComponentProps} from "react";

export const Prefix = createContext("");
const LocalHome = createContext(false);
export function StoreProvider({prefix,children,localHome=false}:{localHome?:boolean;prefix:string;children:React.ReactNode}){
  return <Prefix.Provider value={prefix}><LocalHome.Provider value={localHome}>{children}</LocalHome.Provider></Prefix.Provider>
}
export function usePathname(){
  const prefix=useContext(Prefix);
  const path=useNextPath();
  return prefix && (path===prefix || path.startsWith(prefix+"/")) ? path.slice(prefix.length)||"/" : path;
}
export function useRouter(){
  const r=useNextRouter();
  const prefix=useContext(Prefix);
  return {...r,push:(url:string,options?:Parameters<typeof r.push>[1])=>r.push(prefix+url,options)};
}
export default function StoreLink({href,...props}:ComponentProps<typeof Link>){
  const prefix=useContext(Prefix);
  if (useContext(LocalHome) && href === "/") href = "/listings";
  const local = typeof href==="string" && href.startsWith("/") && !href.startsWith("//");
  return <Link {...props} href={local && prefix ? prefix+(href==="/"?"":href) : href}/>;
}
