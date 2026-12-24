"use client";

import { sectionEnabled } from "@/lib/sections";
import { useEffect, useState } from "react";
import Link from "@/components/StoreLink";
import { ThemeToggle } from "./ThemeToggle";
import { usePathname } from "@/components/StoreLink";
import {
  Menu,
  X,
  Phone,
  Heart,
  Scale,
  MapPin,
  Mail,
  Clock,
} from "lucide-react";
import type { Settings } from "@/lib/types";
import { cn, waLink, telLink, GENERAL_MESSAGE } from "@/lib/utils";
import { useApp } from "./AppProviders";
import { Brand } from "./Brand";
import { WhatsAppIcon, FacebookIcon, InstagramIcon, TelegramIcon, YoutubeIcon } from "./icons";

const NAV_LINKS = [
  { href: "/", label: "الرئيسية" },
  { href: "/properties", label: "العقارات" },
  { href: "/cars", label: "سيارات للبيع" },
  { href: "/map", label: "البحث بالخريطة" },
  { href: "/projects", label: "المشاريع" },
  { href: "/diaspora", label: "للمغتربين" },
  { href: "/sold", label: "إنجازاتنا" },
  { href: "/about", label: "من نحن" },
  { href: "/contact", label: "تواصل معنا" },
];

export function isNavActive(pathname: string, href: string): boolean {
  if (href === "/") return pathname === "/";
  if (href === "/properties") return pathname === "/properties" || pathname.startsWith("/property/");
  if (href === "/cars") return pathname === "/cars" || pathname.startsWith("/car/");
  if (href === "/projects") return pathname === "/projects" || pathname.startsWith("/projects/");
  return pathname === href || pathname.startsWith(href + "/");
}

export function SocialLinks({ settings, light = false }: { settings: Settings; light?: boolean }) {
  const items = [
    { url: settings.facebook_url, label: "فيسبوك", Icon: FacebookIcon },
    { url: settings.instagram_url, label: "إنستغرام", Icon: InstagramIcon },
    { url: settings.telegram_url, label: "تيليغرام", Icon: TelegramIcon },
    { url: settings.youtube_url, label: "يوتيوب", Icon: YoutubeIcon },
  ].filter((i) => i.url && i.url.trim() !== "");

  if (items.length === 0) return null;

  return (
    <div className="flex items-center gap-1.5">
      {items.map(({ url, label, Icon }) => (
        <a
          key={label}
          href={url as string}
          target="_blank"
          rel="noopener noreferrer"
          aria-label={label}
          title={label}
          className={cn(
            "grid size-8 place-items-center rounded-lg transition-colors",
            light ? "bg-white/10 text-white/85 hover:bg-white/20" : "bg-brand-soft text-brand hover:bg-brand hover:text-white",
          )}
        >
          <Icon className="size-3.5" />
        </a>
      ))}
    </div>
  );
}

export function SiteHeader({ settings }: { settings: Settings }) {
  const pathname = usePathname() || "/";
  const { favorites, compare, ready } = useApp();
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);

  useEffect(() => {
    setOpen(false);
  }, [pathname]);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  useEffect(() => {
    document.body.style.overflow = open ? "hidden" : "";
    return () => {
      document.body.style.overflow = "";
    };
  }, [open]);

  return (
    <header className="sticky top-0 z-[1000]">
      {/* الشريط العلوي */}
      <div className="hidden bg-brand-darker text-white/85 lg:block">
        <div className="container-app flex h-9 items-center justify-between text-xs font-medium">
          <div className="flex items-center gap-5">
            {settings.phone_primary && (
              <a href={telLink(settings.phone_primary)} className="flex items-center gap-1.5 transition-colors hover:text-accent">
                <Phone className="size-3.5 text-accent" />
                <span dir="ltr">{settings.phone_primary}</span>
              </a>
            )}
            {settings.working_hours && (
              <span className="flex items-center gap-1.5 text-white/70">
                <Clock className="size-3.5 text-accent" />
                {settings.working_hours}
              </span>
            )}
            {settings.email && (
              <a href={`mailto:${settings.email}`} className="flex items-center gap-1.5 transition-colors hover:text-accent">
                <Mail className="size-3.5 text-accent" />
                <span dir="ltr">{settings.email}</span>
              </a>
            )}
          </div>
          <div className="flex items-center gap-4">
            {settings.address_text && (
              <span className="flex items-center gap-1.5 text-white/70">
                <MapPin className="size-3.5 text-accent" />
                {settings.address_text}
              </span>
            )}
            <SocialLinks settings={settings} light />
          </div>
        </div>
      </div>

      {/* الشريط الرئيسي */}
      <div
        className={cn(
          "border-b border-line/70 bg-white/95 backdrop-blur-md transition-shadow",
          scrolled && "shadow-[0_10px_30px_-18px_rgb(0_0_0/0.35)]",
        )}
      >
        <div className="container-app flex h-[68px] items-center justify-between gap-3">
          <Link href="/" aria-label={settings.office_name} className="min-w-0">
            <Brand settings={settings} />
          </Link>

          <nav className="hidden items-center gap-0.5 xl:flex" aria-label="التنقل الرئيسي">
            {NAV_LINKS.filter(({ href }) => sectionEnabled(settings, href)).map((link) => {
              const active = isNavActive(pathname, link.href);
              return (
                <Link
                  key={link.href}
                  href={link.href}
                  className={cn(
                    "relative rounded-lg px-3 py-2 text-[13.5px] font-bold transition-colors",
                    active ? "text-brand" : "text-ink/70 hover:text-brand hover:bg-brand-soft/70",
                  )}
                >
                  {link.label}
                  {active && <span className="absolute inset-x-3 -bottom-[1px] h-[2.5px] rounded-full bg-accent" />}
                </Link>
              );
            })}
          </nav>

          <div className="flex items-center gap-1.5">
            <ThemeToggle />
            <Link
              href="/favorites"
              aria-label="المفضلة"
              title="المفضلة"
              className={cn(
                "relative grid size-10 place-items-center rounded-xl transition-colors hover:bg-rose-50 hover:text-rose-600",
                pathname === "/favorites" ? "bg-rose-50 text-rose-600" : "text-ink/70",
              )}
            >
              <Heart className="size-[19px]" />
              {ready && favorites.length > 0 && (
                <span className="absolute -top-0.5 -left-0.5 grid min-w-[18px] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-extrabold leading-[18px] text-white">
                  {favorites.length}
                </span>
              )}
            </Link>

            <Link
              href="/compare"
              aria-label="المقارنة"
              title="مقارنة العقارات"
              className={cn(
                "relative grid size-10 place-items-center rounded-xl transition-colors hover:bg-brand-soft hover:text-brand",
                pathname === "/compare" ? "bg-brand-soft text-brand" : "text-ink/70",
              )}
            >
              <Scale className="size-[19px]" />
              {ready && compare.length > 0 && (
                <span className="absolute -top-0.5 -left-0.5 grid min-w-[18px] place-items-center rounded-full bg-brand px-1 text-[10px] font-extrabold leading-[18px] text-white">
                  {compare.length}
                </span>
              )}
            </Link>

            <a
              href={waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings))}
              target="_blank"
              rel="noopener noreferrer"
              className="btn btn-whatsapp btn-sm mr-1 hidden sm:inline-flex"
            >
              <WhatsAppIcon className="size-4" />
              تواصل عبر واتساب
            </a>

            <button
              type="button"
              onClick={() => setOpen(true)}
              aria-label="فتح القائمة"
              aria-expanded={open}
              className="grid size-10 place-items-center rounded-xl text-ink/80 transition-colors hover:bg-brand-soft hover:text-brand xl:hidden"
            >
              <Menu className="size-6" />
            </button>
          </div>
        </div>
      </div>

      {/* قائمة الجوال */}
      <div
        className={cn(
          "fixed inset-0 z-[900] xl:hidden",
          open ? "pointer-events-auto" : "pointer-events-none",
        )}
        aria-hidden={!open}
      >
        <button
          type="button"
          tabIndex={open ? 0 : -1}
          aria-label="إغلاق القائمة"
          onClick={() => setOpen(false)}
          className={cn(
            "absolute inset-0 bg-ink/55 backdrop-blur-sm transition-opacity duration-300",
            open ? "opacity-100" : "opacity-0",
          )}
        />
        <aside
          className={cn(
            "absolute inset-y-0 right-0 flex w-[86%] max-w-sm flex-col bg-white shadow-2xl transition-transform duration-300",
            open ? "translate-x-0" : "translate-x-full",
          )}
          role="dialog"
          aria-modal="true"
          aria-label="قائمة التنقل"
        >
          <div className="flex items-center justify-between border-b border-line px-5 py-4">
            <Brand settings={settings} compact />
            <button
              type="button"
              onClick={() => setOpen(false)}
              aria-label="إغلاق"
              className="grid size-10 place-items-center rounded-xl text-ink/70 hover:bg-brand-soft hover:text-brand"
            >
              <X className="size-5" />
            </button>
          </div>

          <nav className="flex-1 overflow-y-auto px-3 py-4">
            <ul className="space-y-1">
              {NAV_LINKS.filter(({ href }) => sectionEnabled(settings, href)).map((link) => {
                const active = isNavActive(pathname, link.href);
                return (
                  <li key={link.href}>
                    <Link
                      href={link.href}
                      className={cn(
                        "flex items-center justify-between rounded-xl px-4 py-3 text-[15px] font-bold transition-colors",
                        active ? "bg-brand text-white" : "text-ink/80 hover:bg-brand-soft",
                      )}
                    >
                      {link.label}
                    </Link>
                  </li>
                );
              })}
              <li>
                <Link
                  href="/favorites"
                  className={cn(
                    "flex items-center justify-between rounded-xl px-4 py-3 text-[15px] font-bold transition-colors",
                    pathname === "/favorites" ? "bg-rose-500 text-white" : "text-ink/80 hover:bg-rose-50",
                  )}
                >
                  <span className="flex items-center gap-2">
                    <Heart className="size-4" /> المفضلة
                  </span>
                  {ready && favorites.length > 0 && (
                    <span className="rounded-full bg-white/25 px-2 text-xs">{favorites.length}</span>
                  )}
                </Link>
              </li>
              <li>
                <Link
                  href="/compare"
                  className={cn(
                    "flex items-center justify-between rounded-xl px-4 py-3 text-[15px] font-bold transition-colors",
                    pathname === "/compare" ? "bg-brand text-white" : "text-ink/80 hover:bg-brand-soft",
                  )}
                >
                  <span className="flex items-center gap-2">
                    <Scale className="size-4" /> المقارنة
                  </span>
                  {ready && compare.length > 0 && (
                    <span className="rounded-full bg-white/25 px-2 text-xs">{compare.length}</span>
                  )}
                </Link>
              </li>
            </ul>
          </nav>

          <div className="space-y-3 border-t border-line bg-sand/60 px-5 py-4">
            <a
              href={waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings))}
              target="_blank"
              rel="noopener noreferrer"
              className="btn btn-whatsapp w-full"
            >
              <WhatsAppIcon className="size-4" />
              تواصل معنا عبر واتساب
            </a>
            <div className="flex items-center justify-between gap-2">
              {settings.phone_primary && (
                <a href={telLink(settings.phone_primary)} className="flex items-center gap-1.5 text-sm font-bold text-ink/80">
                  <Phone className="size-4 text-brand" />
                  <span dir="ltr">{settings.phone_primary}</span>
                </a>
              )}
              <SocialLinks settings={settings} />
            </div>
          </div>
        </aside>
      </div>
    </header>
  );
}
