import { agencyUrl } from "@/lib/agency";
import type { Metadata } from "next";
import {
  Phone,
  PhoneCall,
  Mail,
  MapPin,
  Clock,
  ExternalLink,
  MessageSquareText,
} from "lucide-react";
import { getSite } from "@/lib/api";
import { telLink, waLink, GENERAL_MESSAGE, jsonLd } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { LeadForm } from "@/components/LeadForm";
import { OfficeMap } from "@/components/OfficeMap";
import { SocialLinks } from "@/components/SiteHeader";
import { WhatsAppIcon } from "@/components/icons";

export const metadata: Metadata = {
  title: "تواصل معنا",
  description:
    "تواصل مع المكتب العقاري: الهاتف، واتساب، البريد الإلكتروني، العنوان على الخريطة، وأوقات الدوام. أرسل استفسارك وسنعود إليك سريعاً.",
};

export const revalidate = 600;

export default async function ContactPage() {
  const { settings } = await getSite();
  const waHref = waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings));
  const lat = Number(settings.office_latitude) || 33.5138;
  const lng = Number(settings.office_longitude) || 36.2765;
  const mapsLink = `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;

  const ld = {
    "@context": "https://schema.org",
    "@type": "RealEstateAgent",
    name: settings.office_name,
    description: settings.meta_description || settings.office_tagline || undefined,
    telephone: settings.phone_primary || undefined,
    email: settings.email || undefined,
    url: await agencyUrl(),
    address: settings.address_text
      ? { "@type": "PostalAddress", streetAddress: settings.address_text, addressCountry: "SY" }
      : undefined,
    geo: { "@type": "GeoCoordinates", latitude: lat, longitude: lng },
    openingHours: settings.working_hours || undefined,
    sameAs: [settings.facebook_url, settings.instagram_url, settings.telegram_url, settings.youtube_url].filter(Boolean),
  };

  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(ld) }} />

      <PageHeader
        title="تواصل معنا"
        description="سواء كنت تبحث عن عقار، أو ترغب بعرض عقارك للبيع أو الإيجار، أو لديك استفسار — فريق المكتب جاهز للرد عليك عبر القنوات التالية."
        crumbs={[{ label: "تواصل معنا" }]}
      />

      <section className="store-contact section !pt-8">
        <div className="container-app grid items-start gap-6 lg:grid-cols-12">
          {/* قنوات التواصل */}
          <div className="space-y-3 lg:col-span-5">
            {settings.phone_primary && (
              <a
                href={telLink(settings.phone_primary)}
                className="card group flex items-center gap-4 p-4 transition-all hover:border-brand/40 hover:shadow-card"
              >
                <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand text-white">
                  <PhoneCall className="size-5" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-[11.5px] font-semibold text-ink/50">اتصل بالمكتب</span>
                  <span className="mt-0.5 block text-[16px] font-black text-ink group-hover:text-brand" dir="ltr">
                    {settings.phone_primary}
                  </span>
                </span>
              </a>
            )}

            {settings.phone_secondary && (
              <a
                href={telLink(settings.phone_secondary)}
                className="card group flex items-center gap-4 p-4 transition-all hover:border-brand/40 hover:shadow-card"
              >
                <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-soft text-brand">
                  <Phone className="size-5" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-[11.5px] font-semibold text-ink/50">هاتف إضافي / واتساب</span>
                  <span className="mt-0.5 block text-[15px] font-extrabold text-ink group-hover:text-brand" dir="ltr">
                    {settings.phone_secondary}
                  </span>
                </span>
              </a>
            )}

            <a
              href={waHref}
              target="_blank"
              rel="noopener noreferrer"
              className="card group flex items-center gap-4 border-[#25D366]/30 p-4 transition-all hover:border-[#25D366]/60 hover:shadow-card"
            >
              <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-[#25D366] text-white">
                <WhatsAppIcon className="size-6" />
              </span>
              <span className="min-w-0 flex-1">
                <span className="block text-[11.5px] font-semibold text-ink/50">واتساب — أسرع طريقة للرد</span>
                <span className="mt-0.5 block text-[15px] font-extrabold text-ink group-hover:text-[#128C4A]">
                  ابدأ محادثة عبر واتساب
                </span>
              </span>
            </a>

            {settings.email && (
              <a
                href={`mailto:${settings.email}`}
                className="card group flex items-center gap-4 p-4 transition-all hover:border-brand/40 hover:shadow-card"
              >
                <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-accent-soft text-accent-dark">
                  <Mail className="size-5" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-[11.5px] font-semibold text-ink/50">البريد الإلكتروني</span>
                  <span className="mt-0.5 block truncate text-[14.5px] font-extrabold text-ink group-hover:text-brand" dir="ltr">
                    {settings.email}
                  </span>
                </span>
              </a>
            )}

            {settings.address_text && (
              <div className="card flex items-center gap-4 p-4">
                <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-soft text-brand">
                  <MapPin className="size-5" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-[11.5px] font-semibold text-ink/50">العنوان</span>
                  <span className="mt-0.5 block text-[14px] font-bold leading-7 text-ink/85">{settings.address_text}</span>
                </span>
                <a
                  href={mapsLink}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand transition-colors hover:bg-brand hover:text-white"
                  aria-label="فتح الموقع في خرائط Google"
                  title="الاتجاهات"
                >
                  <ExternalLink className="size-4" />
                </a>
              </div>
            )}

            {settings.working_hours && (
              <div className="card flex items-center gap-4 p-4">
                <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-accent-soft text-accent-dark">
                  <Clock className="size-5" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-[11.5px] font-semibold text-ink/50">أوقات الدوام</span>
                  <span className="mt-0.5 block text-[14px] font-bold leading-7 text-ink/85">{settings.working_hours}</span>
                </span>
              </div>
            )}

            <div className="card flex items-center justify-between gap-3 p-4">
              <span className="text-[13px] font-extrabold text-ink">تابعنا على منصات التواصل</span>
              <SocialLinks settings={settings} />
            </div>
          </div>

          {/* النموذج */}
          <div className="lg:col-span-7">
            <LeadForm
              source="contact_form"
              title="أرسل لنا رسالة"
              subtitle="املأ الحقول التالية وسيتواصل معك فريق المكتب في أقرب وقت. الحقول المعلّمة بـ * إلزامية."
              defaultMessage=""
              submitLabel="أرسل الرسالة"
              className="!p-5 sm:!p-7"
            />

            <div className="mt-4 flex items-start gap-2.5 rounded-2xl bg-brand-soft/70 p-4 text-[12.5px] leading-7 text-brand-dark">
              <MessageSquareText className="mt-1 size-4 shrink-0" />
              <span>
                للاستفسار عن عقار محدد، يُفضّل ذكر <strong>كود العقار</strong> (مثل AQ-1001) في نص الرسالة، أو التواصل
                مباشرة عبر زر واتساب الموجود في صفحة العقار.
              </span>
            </div>
          </div>
        </div>
      </section>

      {/* الخريطة */}
      <section className="pb-16">
        <div className="container-app">
          <div className="surface relative h-[400px] overflow-hidden">
            <OfficeMap
              lat={lat}
              lng={lng}
              name={settings.office_name}
              address={settings.address_text}
              phone={settings.phone_primary}
            />
          </div>
        </div>
      </section>
    </>
  );
}
