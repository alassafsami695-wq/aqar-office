import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import {
  MapPin,
  Phone,
  Mail,
  Clock,
  ExternalLink,
  ShieldCheck,
  Eye,
  HeartHandshake,
  FileCheck2,
  ArrowLeft,
  MessageCircle,
} from "lucide-react";
import { getSite, getTestimonials } from "@/lib/api";
import { paragraphs, telLink, waLink, GENERAL_MESSAGE } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { SectionHeading } from "@/components/SectionHeading";
import { OfficeMap } from "@/components/OfficeMap";
import { TestimonialsGrid } from "@/components/Testimonials";
import { Brand } from "@/components/Brand";
import { WhatsAppIcon } from "@/components/icons";

export const metadata: Metadata = {
  title: "من نحن",
  description:
    "تعرّف على المكتب العقاري المستقل: قصتنا، قيمنا، سنوات خبرتنا في السوق العقاري السوري، وموقع مكتبنا على الخريطة مع كامل بيانات التواصل.",
};

export const revalidate = 600;

const VALUES = [
  { icon: Eye, title: "الشفافية أولاً", text: "نوع الملكية والإكساء والطاقة والمياه معلنة لكل عقار قبل أي التزام." },
  { icon: FileCheck2, title: "دقة المعلومات", text: "كل عقار يُراجع ويُحدَّث من قبل فريق المكتب، والمباع يُنقل إلى الأرشيف." },
  { icon: HeartHandshake, title: "خدمة المغتربين", text: "نرافق السوريين في المهجر خطوة بخطوة حتى إتمام الشراء عن بُعد." },
  { icon: ShieldCheck, title: "مصلحتك أمامنا", text: "ننصحك بصدق حتى لو كان ذلك يعني تأجيل الصفقة إلى العقار الأنسب." },
];

export default async function AboutPage() {
  const [site, testimonials] = await Promise.all([getSite(), getTestimonials()]);
  const { settings, stats, filters } = site;
  const aboutParas = paragraphs(settings.about_text);
  const mapsLink = `https://www.google.com/maps/search/?api=1&query=${settings.office_latitude},${settings.office_longitude}`;
  const waHref = waLink(settings.whatsapp_number, GENERAL_MESSAGE(settings));

  const statCards = [
    { value: `${stats.years_experience}+`, label: "سنة من الخبرة", sub: `منذ ${settings.experience_since}` },
    { value: `${stats.sold_properties}`, label: "صفقة ناجحة", sub: "بيع وشراء وإيجار" },
    { value: `${stats.available_properties}`, label: "عقار متاح الآن", sub: "للبيع والإيجار" },
    { value: `${filters.governorates.length}`, label: "محافظة", sub: `${filters.governorates.reduce((n, g) => n + g.areas.length, 0)} منطقة مغطاة` },
  ];

  return (
    <>
      <PageHeader
        title="من نحن"
        description={settings.office_tagline || "مكتب عقاري مستقل بخبرة تمتد لسنوات في السوق العقاري السوري."}
        crumbs={[{ label: "من نحن" }]}
      />

      {/* القصة والقيم */}
      <section className="store-about section">
        <div className="container-app grid items-start gap-10 lg:grid-cols-12">
          <div className="lg:col-span-7">
            <span className="eyebrow">قصتنا</span>
            <h2 className="mt-3 text-2xl font-extrabold leading-snug text-ink sm:text-[32px]">
              مكتب عقاري مستقل... الثقة فيه أساس كل صفقة
            </h2>
            <div className="prose-ar mt-4 text-[14.5px]">
              {(aboutParas.length > 0 ? aboutParas : [settings.about_text || ""]).map((p, i) => (
                <p key={i}>{p}</p>
              ))}
            </div>

            <div className="mt-8 grid gap-4 sm:grid-cols-2">
              {VALUES.map(({ icon: Icon, title, text }) => (
                <div key={title} className="surface p-4">
                  <span className="grid size-11 place-items-center rounded-xl bg-brand-soft text-brand">
                    <Icon className="size-5" />
                  </span>
                  <h3 className="mt-3 text-[15px] font-extrabold text-ink">{title}</h3>
                  <p className="mt-1.5 text-[12.5px] leading-7 text-ink/60">{text}</p>
                </div>
              ))}
            </div>
          </div>

          <div className="lg:col-span-5">
            <div className="card overflow-hidden">
              <div className="brand-band relative p-6 text-white">
                <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
                <div className="relative">
                  <Brand settings={settings} light />
                  <p className="mt-4 text-[13px] leading-7 text-white/70">
                    {settings.address_text}
                  </p>
                </div>
              </div>
              <div className="grid grid-cols-2 divide-x divide-x-reverse divide-line/70">
                {statCards.map((s) => (
                  <div key={s.label} className="p-5 text-center">
                    <div className="text-[26px] font-black text-brand-dark" dir="ltr">
                      {s.value}
                    </div>
                    <div className="mt-1 text-[13px] font-extrabold text-ink">{s.label}</div>
                    <div className="mt-0.5 text-[11px] text-ink/45">{s.sub}</div>
                  </div>
                ))}
              </div>
            </div>

            <div className="card mt-4 p-5">
              <h3 className="text-[15px] font-extrabold text-ink">روابط سريعة</h3>
              <div className="mt-3 grid gap-2 sm:grid-cols-2">
                <Link href="/properties" className="btn btn-outline btn-sm justify-between">
                  تصفّح العقارات
                  <ArrowLeft className="size-3.5" />
                </Link>
                <Link href="/projects" className="btn btn-outline btn-sm justify-between">
                  المشاريع قيد الإنشاء
                  <ArrowLeft className="size-3.5" />
                </Link>
                <Link href="/diaspora" className="btn btn-outline btn-sm justify-between">
                  خدمة المغتربين
                  <ArrowLeft className="size-3.5" />
                </Link>
                <Link href="/sold" className="btn btn-outline btn-sm justify-between">
                  إنجازاتنا
                  <ArrowLeft className="size-3.5" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* الموقع والتواصل */}
      <section className="section !pt-0">
        <div className="container-app">
          <SectionHeading
            eyebrow="موقع المكتب"
            title="زورونا في المكتب... أو تواصلوا معنا عن بُعد"
            description="مكتبنا في قلب المدينة، ويسعدنا استقبالكم ضمن أوقات الدوام. يمكنكم أيضاً مراسلتنا عبر الهاتف أو واتساب."
          />

          <div className="grid items-stretch gap-5 lg:grid-cols-12">
            <div className="surface relative min-h-[380px] overflow-hidden lg:col-span-7">
              <OfficeMap
                lat={Number(settings.office_latitude) || 33.5138}
                lng={Number(settings.office_longitude) || 36.2765}
                name={settings.office_name}
                address={settings.address_text}
                phone={settings.phone_primary}
              />
            </div>

            <div className="card flex flex-col p-5 sm:p-6 lg:col-span-5">
              <h3 className="text-lg font-extrabold text-ink">بيانات التواصل</h3>
              <ul className="mt-4 flex-1 space-y-4 text-sm">
                {settings.address_text && (
                  <li className="flex gap-3">
                    <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                      <MapPin className="size-5" />
                    </span>
                    <span>
                      <span className="block text-[11.5px] font-semibold text-ink/50">العنوان</span>
                      <span className="mt-0.5 block font-bold leading-7 text-ink/85">{settings.address_text}</span>
                    </span>
                  </li>
                )}
                {settings.phone_primary && (
                  <li className="flex gap-3">
                    <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                      <Phone className="size-5" />
                    </span>
                    <span>
                      <span className="block text-[11.5px] font-semibold text-ink/50">الهاتف</span>
                      <a href={telLink(settings.phone_primary)} dir="ltr" className="mt-0.5 block font-extrabold text-ink hover:text-brand">
                        {settings.phone_primary}
                      </a>
                      {settings.phone_secondary && (
                        <a href={telLink(settings.phone_secondary)} dir="ltr" className="block text-[13px] font-bold text-ink/60 hover:text-brand">
                          {settings.phone_secondary}
                        </a>
                      )}
                    </span>
                  </li>
                )}
                {settings.email && (
                  <li className="flex gap-3">
                    <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                      <Mail className="size-5" />
                    </span>
                    <span>
                      <span className="block text-[11.5px] font-semibold text-ink/50">البريد الإلكتروني</span>
                      <a href={`mailto:${settings.email}`} dir="ltr" className="mt-0.5 block font-bold text-ink hover:text-brand">
                        {settings.email}
                      </a>
                    </span>
                  </li>
                )}
                {settings.working_hours && (
                  <li className="flex gap-3">
                    <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                      <Clock className="size-5" />
                    </span>
                    <span>
                      <span className="block text-[11.5px] font-semibold text-ink/50">أوقات الدوام</span>
                      <span className="mt-0.5 block font-bold leading-7 text-ink/85">{settings.working_hours}</span>
                    </span>
                  </li>
                )}
              </ul>

              <div className="mt-5 flex flex-wrap gap-2.5">
                <a href={waHref} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp flex-1">
                  <WhatsAppIcon className="size-4" />
                  واتساب
                </a>
                <a href={mapsLink} target="_blank" rel="noopener noreferrer" className="btn btn-outline flex-1">
                  <ExternalLink className="size-4" />
                  الاتجاهات
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* آراء العملاء */}
      {testimonials.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="شهادات"
              title="ماذا يقول عملاؤنا عنا؟"
              align="center"
            />
            <TestimonialsGrid items={testimonials} />
          </div>
        </section>
      )}

      {/* دعوة للتواصل */}
      <section className="pb-16">
        <div className="container-app">
          <div className="brand-band relative overflow-hidden rounded-[2rem] p-6 text-white sm:p-10">
            <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
              <div className="max-w-2xl">
                <h2 className="text-2xl font-extrabold leading-snug sm:text-[30px]">جاهز للخطوة التالية؟ نحن هنا لمساعدتك</h2>
                <p className="mt-3 text-sm leading-8 text-white/70">
                  سواء كنت تبحث عن عقار للسكن أو الاستثمار، أو ترغب بعرض عقارك للبيع أو الإيجار — تواصل معنا الآن.
                </p>
              </div>
              <div className="flex shrink-0 flex-wrap gap-3">
                <Link href="/contact" className="btn btn-accent btn-lg">
                  <MessageCircle className="size-5" />
                  تواصل معنا
                </Link>
                <Link href="/properties" className="btn btn-lg bg-white text-brand-dark hover:bg-brand-soft">
                  تصفّح العقارات
                  <ArrowLeft className="size-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
