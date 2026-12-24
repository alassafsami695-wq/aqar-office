import { sectionEnabled } from "@/lib/sections";
import Link from "@/components/StoreLink";
import {
  MapPin,
  Phone,
  Mail,
  Clock,
  ArrowUpLeft,
  LockKeyhole,
} from "lucide-react";
import type { SiteData } from "@/lib/types";
import { telLink, waLink, GENERAL_MESSAGE } from "@/lib/utils";
import { Brand } from "./Brand";
import { SocialLinks } from "./SiteHeader";
import { WhatsAppIcon } from "./icons";

const QUICK_LINKS = [
  { href: "/properties", label: "جميع العقارات" },
  { href: "/properties?listing_type=sale", label: "عقارات للبيع" },
  { href: "/properties?listing_type=rent", label: "عقارات للإيجار" },
  { href: "/cars", label: "سيارات للبيع" },
  { href: "/map", label: "البحث على الخريطة" },
  { href: "/projects", label: "المشاريع قيد الإنشاء" },
  { href: "/diaspora", label: "الشراء عن بُعد للمغتربين" },
  { href: "/sold", label: "إنجازاتنا" },
  { href: "/cars/sold", label: "أرشيف السيارات المباعة" },
  { href: "/about", label: "من نحن" },
];

export function SiteFooter({ site,login="/login" }: { site: SiteData;login?:string }) {
  const { settings, filters } = site;
  const year = new Date().getFullYear();

  return (
    <footer className="mt-auto bg-brand-darker text-white/75">
      <div className="container-app grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-12">
        <div className="lg:col-span-4">
          <Brand settings={settings} light />
          <p className="mt-4 max-w-sm text-sm leading-7 text-white/65">
            {settings.meta_description || settings.office_tagline}
          </p>
          <div className="mt-5">
            <SocialLinks settings={settings} light />
          </div>
        </div>

        <div className="lg:col-span-2">
          <h3 className="mb-4 text-sm font-extrabold text-white">روابط سريعة</h3>
          <ul className="space-y-2.5 text-sm">
            {QUICK_LINKS.filter(({ href }) => sectionEnabled(settings, href)).map((link) => (
              <li key={link.href}>
                <Link href={link.href} className="transition-colors hover:text-accent">
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div className="lg:col-span-3">
          <h3 className="mb-4 text-sm font-extrabold text-white">أنواع العقارات</h3>
          <ul className="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
            {settings.enable_properties !== "0" && filters.property_types.slice(0, 8).map((type) => (
              <li key={type.slug}>
                <Link href={`/properties?property_type=${type.slug}`} className="transition-colors hover:text-accent">
                  {type.name_ar}
                </Link>
              </li>
            ))}
          </ul>

          {settings.enable_properties !== "0" && filters.governorates.length > 0 && (
            <>
              <h3 className="mb-3 mt-6 text-sm font-extrabold text-white">المحافظات</h3>
              <div className="flex flex-wrap gap-1.5">
                {filters.governorates.slice(0, 8).map((gov) => (
                  <Link
                    key={gov.slug}
                    href={`/properties?governorate=${gov.slug}`}
                    className="rounded-lg bg-white/8 px-2.5 py-1 text-xs font-semibold text-white/80 transition-colors hover:bg-accent hover:text-white"
                  >
                    {gov.name_ar}
                  </Link>
                ))}
              </div>
            </>
          )}
        </div>

        <div className="lg:col-span-3">
          <h3 className="mb-4 text-sm font-extrabold text-white">معلومات التواصل</h3>
          <ul className="space-y-3.5 text-sm">
            {settings.address_text && (
              <li className="flex gap-2.5">
                <MapPin className="mt-0.5 size-4 shrink-0 text-accent" />
                <span>{settings.address_text}</span>
              </li>
            )}
            {settings.phone_primary && (
              <li className="flex gap-2.5">
                <Phone className="mt-0.5 size-4 shrink-0 text-accent" />
                <a href={telLink(settings.phone_primary)} dir="ltr" className="transition-colors hover:text-white">
                  {settings.phone_primary}
                </a>
              </li>
            )}
            {settings.email && (
              <li className="flex gap-2.5">
                <Mail className="mt-0.5 size-4 shrink-0 text-accent" />
                <a href={`mailto:${settings.email}`} dir="ltr" className="transition-colors hover:text-white">
                  {settings.email}
                </a>
              </li>
            )}
            {settings.working_hours && (
              <li className="flex gap-2.5">
                <Clock className="mt-0.5 size-4 shrink-0 text-accent" />
                <span>{settings.working_hours}</span>
              </li>
            )}
          </ul>

          <a
            href={waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings))}
            target="_blank"
            rel="noopener noreferrer"
            className="btn btn-whatsapp btn-sm mt-5"
          >
            <WhatsAppIcon className="size-4" />
            راسلنا على واتساب
          </a>
        </div>
      </div>

      <div className="border-t border-white/10">
        <div className="container-app flex flex-col items-center justify-between gap-3 py-5 text-xs text-white/55 sm:flex-row">
          <p>
            © {year} {settings.office_name} — جميع الحقوق محفوظة.
          </p>
          <div className="flex items-center gap-5">
            <Link href="/favorites" className="transition-colors hover:text-white">
              المفضلة
            </Link>
            <Link href="/compare" className="transition-colors hover:text-white">
              المقارنة
            </Link>
            <Link href="/contact" className="inline-flex items-center gap-1 transition-colors hover:text-white">
              تواصل معنا
              <ArrowUpLeft className="size-3.5" />
            </Link>
            <a
              href={login}
              rel="nofollow"
              className="inline-flex items-center gap-1.5 rounded-lg border border-white/15 px-2.5 py-1 text-white/70 transition-colors hover:border-accent hover:bg-accent hover:text-white"
              title="تسجيل دخول المدير"
            >
              <LockKeyhole className="size-3.5" />
              دخول المدير
            </a>
          </div>
        </div>
      </div>
    </footer>
  );
}
