import { DesignHome,PlatformHome } from "@/components/Designs";
import Link from "@/components/StoreLink";
import Image from "next/image";
import {
  ArrowLeft,
  ShieldCheck,
  Zap,
  Images,
  Plane,
  MapPin,
  CheckCircle2,
  Building2,
  BadgeCheck,
  Sparkles,
  Droplets,
  PhoneCall,
  Clock,
  MessageSquareText,
  Car,
  Banknote,
  Gauge,
} from "lucide-react";
import { getSite, getProperties, getProjects, getTestimonials, getVehicles } from "@/lib/api";
import { paragraphs, waLink, telLink } from "@/lib/utils";
import { SectionHeading } from "@/components/SectionHeading";
import { HomeSearch } from "@/components/HomeSearch";
import { PropertyCard } from "@/components/PropertyCard";
import { VehicleCard } from "@/components/VehicleCard";
import { ProjectCard } from "@/components/ProjectCard";
import { PropertyTypeIcon } from "@/components/PropertyTypeIcon";
import { TestimonialsGrid } from "@/components/Testimonials";
import { LeadForm } from "@/components/LeadForm";
import { WhatsAppIcon } from "@/components/icons";

export const revalidate = 300;

const FEATURES = [
  {
    icon: ShieldCheck,
    title: "نوع الملكية موضّح دائماً",
    text: "طابو أخضر، حكم محكمة، وكالة غير قابلة للعزل... تعرف على نوع الفراغ قبل أي خطوة.",
  },
  {
    icon: Zap,
    title: "تفاصيل الطاقة والمياه",
    text: "وجود الطاقة الشمسية والأمبيرات، بئر الماء ومياه الشبكة، والمصعد العادي أو البطارية.",
  },
  {
    icon: Images,
    title: "صور وفيديو وجولة افتراضية",
    text: "وسائط واضحة لكل عقار: صور بجودة عالية، فيديو قصير، مخطط، وجولة 360° عند توفرها.",
  },
  {
    icon: Plane,
    title: "خدمة السوريين في المهجر",
    text: "عقارات مختارة للشراء عن بُعد مع متابعة كاملة عبر واتساب ووكالة كاتب عدل غير قابلة للعزل.",
  },
];

export default async function HomePage() {
  const [site, featured, latest, projects, soldArchive, testimonials, vehicleList] = await Promise.all([
    getSite(),
    getProperties({ is_featured: 1, per_page: 6 }),
    getProperties({ per_page: 6 }),
    getProjects({ per_page: 3 }),
    getProperties({ sold_archive: 1, per_page: 4 }),
    getTestimonials(),
    getVehicles({ per_page: 12 }),
  ]);

  const { settings, filters, stats } = site;
  const showcase = featured.data.length > 0 ? featured.data : latest.data;
  if(settings.design==="platform") return <PlatformHome/>;
  if(settings.design==="modern"||settings.design==="luxury")
    return <DesignHome site={site} items={showcase}/>;
  const showcaseVehicles = [
    ...vehicleList.data.filter((v) => v.is_featured),
    ...vehicleList.data.filter((v) => !v.is_featured),
  ].slice(0, 4);
  const showcaseTitle = featured.data.length > 0 ? "عقارات مميزة مختارة بعناية" : "أحدث العقارات المضافة";
  const heroCover = showcase[0]?.cover?.large || showcase[0]?.cover?.thumb || null;
  const diasporaParas = paragraphs(settings.diaspora_text);
  const diasporaWa = waLink(
    settings.whatsapp_number,
    `مرحباً ${settings.office_name}، أنا من المغتربين وأرغب بمعرفة العقارات المناسبة للشراء عن بُعد.`,
  );

  const heroStats = [
    { value: stats.available_properties, label: "عقار متاح الآن" },
    { value: stats.years_experience, label: "سنة من الخبرة" },
    { value: stats.offplan_projects, label: "مشروع قيد الإنشاء" },
    { value: stats.sold_properties, label: "صفقة ناجحة" },
  ];

  return (
    <>
      {/* ===================== الواجهة الرئيسية ===================== */}
      <section className="hero-grad relative overflow-hidden text-white">
        <div className="pattern-dots pointer-events-none absolute inset-0 opacity-50" aria-hidden="true" />
        <div className="container-app relative pb-28 pt-12 sm:pt-16 lg:pb-32 lg:pt-20">
          <div className="grid items-center gap-10 lg:grid-cols-12">
            <div className="animate-fade-up lg:col-span-7">
              <span className="chip border border-white/15 bg-white/10 text-[12px] text-white/90 backdrop-blur">
                <BadgeCheck className="size-4 text-accent" />
                مكتب عقاري مستقل — خبرة منذ {settings.experience_since}
              </span>

              <h1 className="mt-5 text-[28px] font-black leading-[1.45] sm:text-[40px] lg:text-[46px]">
                {settings.hero_title}
              </h1>

              <p className="mt-4 max-w-2xl text-[15px] leading-8 text-white/75 sm:text-base sm:leading-9">
                {settings.hero_subtitle}
              </p>

              <div className="mt-7 flex flex-wrap items-center gap-3">
                <Link href="/properties" className="btn btn-accent btn-lg">
                  تصفّح العقارات
                  <ArrowLeft className="size-4" />
                </Link>
                <Link href="/diaspora" className="btn btn-lg border border-white/25 bg-white/10 text-white hover:bg-white/20">
                  <Plane className="size-4 text-accent" />
                  خدمة المغتربين
                </Link>
                <a
                  href={waLink(settings.whatsapp_number, `مرحباً ${settings.office_name}، أرغب بالاستفسار عن العقارات المتاحة.`)}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="btn btn-whatsapp btn-lg"
                >
                  <WhatsAppIcon className="size-5" />
                  استفسر عبر واتساب
                </a>
              </div>

              <dl className="mt-9 grid max-w-xl grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-4">
                {heroStats.map((s) => (
                  <div key={s.label} className="border-r-2 border-accent/70 pr-3">
                    <dt className="sr-only">{s.label}</dt>
                    <dd>
                      <span className="block text-2xl font-black text-white sm:text-[28px]" dir="ltr">
                        +{s.value}
                      </span>
                      <span className="mt-0.5 block text-[12px] font-semibold text-white/65">{s.label}</span>
                    </dd>
                  </div>
                ))}
              </dl>
            </div>

            {/* بطاقة العقار المميز */}
            <div className="relative hidden lg:col-span-5 lg:block">
              <div className="relative ml-6 mt-6">
                <div className="absolute -left-5 -top-5 h-full w-full rounded-[2rem] border border-white/15 bg-white/5" aria-hidden="true" />
                <div className="relative aspect-[4/3.4] overflow-hidden rounded-[2rem] border border-white/20 bg-brand-darker shadow-float">
                  {heroCover ? (
                    <Image
                      src={heroCover}
                      alt={showcase[0].title}
                      fill
                      priority
                      sizes="(max-width: 1024px) 0px, 460px"
                      className="object-cover"
                    />
                  ) : (
                    <div className="flex h-full items-center justify-center text-white/30">
                      <Building2 className="size-24" />
                    </div>
                  )}
                  <div className="absolute inset-0 bg-gradient-to-t from-brand-darker/95 via-brand-darker/20 to-transparent" />

                  {showcase[0] && (
                    <div className="absolute inset-x-4 bottom-4">
                      <div className="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-md">
                        <div className="flex items-center justify-between gap-2">
                          <span className="chip bg-accent text-white">مميز</span>
                          <span className="font-mono text-[11px] text-white/60" dir="ltr">
                            {showcase[0].code}
                          </span>
                        </div>
                        <Link
                          href={`/property/${showcase[0].code}`}
                          className="mt-2 block text-[15px] font-extrabold leading-8 text-white hover:text-accent"
                        >
                          {showcase[0].title}
                        </Link>
                        <div className="mt-1 flex items-center justify-between gap-2">
                          <span className="text-[13px] font-bold text-accent">
                            {showcase[0].price_hidden ? "السعر عند التواصل" : showcase[0].price_formatted}
                          </span>
                          <span className="text-[12px] text-white/65">
                            {[showcase[0].area?.name_ar, showcase[0].governorate?.name_ar].filter(Boolean).join("، ")}
                          </span>
                        </div>
                      </div>
                    </div>
                  )}
                </div>

                {/* شارة عائمة */}
                <div className="absolute -right-4 top-8 flex items-center gap-2 rounded-2xl bg-white px-3.5 py-2.5 text-ink shadow-float">
                  <span className="grid size-9 place-items-center rounded-xl bg-brand-soft text-brand">
                    <ShieldCheck className="size-5" />
                  </span>
                  <span className="leading-tight">
                    <span className="block text-[11px] font-semibold text-ink/50">نوع الملكية</span>
                    <span className="block text-[12.5px] font-extrabold">موضّح لكل عقار</span>
                  </span>
                </div>
              </div>
            </div>
          </div>

          {/* مربع البحث */}
          <div className="relative z-10 mt-12">
            {settings.enable_properties !== "0" && <HomeSearch filters={filters} />}
          </div>
        </div>
      </section>

      {/* ===================== لماذا نحن ===================== */}
      <section className="section !pb-0">
        <div className="container-app">
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {FEATURES.map(({ icon: Icon, title, text }) => (
              <div key={title} className="card p-5 transition-shadow hover:shadow-card">
                <span className="grid size-12 place-items-center rounded-2xl bg-brand-soft text-brand">
                  <Icon className="size-6" />
                </span>
                <h3 className="mt-4 text-[15.5px] font-extrabold text-ink">{title}</h3>
                <p className="mt-2 text-[13px] leading-7 text-ink/60">{text}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* ===================== العقارات المميزة ===================== */}
      {showcase.length > 0 && (
        <section className="section">
          <div className="container-app">
            <SectionHeading
              eyebrow="عقارات مختارة"
              title={showcaseTitle}
              description="كل عقار ببطاقة واضحة: السعر، المساحة، نوع الملكية، والإكساء — مع إمكانية الحفظ والمقارنة."
              href="/properties"
              linkLabel="عرض جميع العقارات"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {showcase.map((p) => (
                <PropertyCard key={p.id} property={p} settings={settings} />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ===================== سيارات للبيع ===================== */}
      {showcaseVehicles.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="سيارات للبيع"
              title="سيارات مختارة للبيع — جديد ومستعمل"
              description="جميع الماركات والموديلات بمواصفات واضحة: سنة الصنع، الممشى، ناقل الحركة، ونوع الوقود — والبيع كاش فقط."
              href="/cars"
              linkLabel="عرض جميع السيارات"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {showcaseVehicles.map((v) => (
                <VehicleCard key={v.id} vehicle={v} settings={settings} />
              ))}
            </div>
            <div className="mt-7 flex flex-wrap items-center justify-center gap-2.5 text-[12.5px] font-bold text-ink/60">
              <span className="chip bg-brand-soft text-brand-dark">
                <Car className="size-3.5" /> {stats.available_cars} سيارة متاحة
              </span>
              <span className="chip bg-emerald-50 text-emerald-700">
                <Banknote className="size-3.5" /> الدفع كاش فقط
              </span>
              <span className="chip bg-accent-soft text-accent-dark">
                <Gauge className="size-3.5" /> فلاتر حسب السنة والممشى
              </span>
            </div>
          </div>
        </section>
      )}

      {/* ===================== أنواع العقارات ===================== */}
      {settings.enable_properties !== "0" && filters.property_types.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="تصفّح حسب النوع"
              title="ماذا تبحث عنه؟"
              href="/properties"
              linkLabel="كل العقارات"
            />
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
              {filters.property_types.map((t) => (
                <Link
                  key={t.id}
                  href={`/properties?property_type=${t.slug}`}
                  className="group surface flex flex-col items-center gap-3 px-4 py-6 text-center transition-all hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-card"
                >
                  <span className="grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand transition-colors group-hover:bg-brand group-hover:text-white">
                    <PropertyTypeIcon slug={t.slug} className="size-7" />
                  </span>
                  <span className="text-sm font-extrabold text-ink group-hover:text-brand">{t.name_ar}</span>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ===================== المشاريع قيد الإنشاء ===================== */}
      {projects.data.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="استثمار المستقبل"
              title="مشاريع قيد الإنشاء (Off-plan)"
              description="نسبة إنجاز محدّثة، موعد تسليم واضح، وجدول أقساط تفصيلي لكل مشروع."
              href="/projects"
              linkLabel="كل المشاريع"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {projects.data.map((p) => (
                <ProjectCard key={p.id} project={p} settings={settings} />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ===================== المحافظات ===================== */}
      {settings.enable_properties !== "0" && filters.governorates.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="أين تبحث؟"
              title="عقارات حسب المحافظة"
              description="اختر المحافظة للوصول إلى العقارات المتاحة في مناطقها."
            />
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
              {filters.governorates.map((g) => (
                <Link
                  key={g.id}
                  href={`/properties?governorate=${g.slug}`}
                  className="group surface relative flex items-center gap-3 overflow-hidden p-4 transition-all hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-card"
                >
                  <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-accent-soft text-accent-dark transition-colors group-hover:bg-accent group-hover:text-white">
                    <MapPin className="size-5" />
                  </span>
                  <span className="min-w-0">
                    <span className="block truncate text-[14.5px] font-extrabold text-ink group-hover:text-brand">
                      {g.name_ar}
                    </span>
                    <span className="mt-0.5 block text-[11.5px] text-ink/50">{g.areas.length} منطقة</span>
                  </span>
                  <ArrowLeft className="ms-auto size-4 shrink-0 text-ink/25 transition-all group-hover:-translate-x-0.5 group-hover:text-brand" />
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ===================== دعوة المغتربين ===================== */}
      <section className="pb-4">
        <div className="container-app">
          <div className="brand-band relative overflow-hidden rounded-[2rem] p-6 text-white sm:p-10 lg:p-12">
            <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="relative grid items-center gap-8 lg:grid-cols-12">
              <div className="lg:col-span-7">
                <span className="eyebrow !text-accent">
                  <Plane className="size-4" />
                  خدمة السوريين في المهجر
                </span>
                <h2 className="mt-3 text-2xl font-extrabold leading-snug sm:text-[32px]">
                  اشتري عقارك في سوريا وأنت خارجها... بخطوات واضحة وآمنة
                </h2>
                <div className="prose-ar mt-4 max-w-2xl !text-white/75">
                  {(diasporaParas.length > 0 ? diasporaParas : [settings.office_tagline || ""]).map((p, i) => (
                    <p key={i} className="!text-white/75">
                      {p}
                    </p>
                  ))}
                </div>

                <ul className="mt-5 grid gap-2.5 text-[13.5px] font-semibold text-white/85 sm:grid-cols-2">
                  {[
                    "ملف عقار كامل بالصور والفيديو",
                    "متابعة مباشرة عبر واتساب",
                    "وكالة كاتب عدل غير قابلة للعزل",
                    "تفويض قريب للمعاينة نيابةً عنك",
                  ].map((item) => (
                    <li key={item} className="flex items-center gap-2">
                      <CheckCircle2 className="size-4 shrink-0 text-accent" />
                      {item}
                    </li>
                  ))}
                </ul>

                <div className="mt-7 flex flex-wrap gap-3">
                  <a href={diasporaWa} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp btn-lg">
                    <WhatsAppIcon className="size-5" />
                    تواصل معنا عبر واتساب
                  </a>
                  <Link href="/diaspora" className="btn btn-lg bg-white text-brand-dark hover:bg-brand-soft">
                    عقارات مناسبة للمغتربين
                    <ArrowLeft className="size-4" />
                  </Link>
                </div>
              </div>

              <div className="lg:col-span-5">
                <div className="mx-auto max-w-sm rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur-md">
                  <span className="text-xs font-bold text-accent">خطوات الشراء عن بُعد</span>
                  <ol className="mt-4 space-y-4">
                    {[
                      { icon: MessageSquareText, t: "تواصل عبر واتساب", d: "أخبرنا بالميزانية والمواصفات المطلوبة." },
                      { icon: Images, t: "استلم ملف العقار", d: "صور وفيديو ووثائق ومعلومات كاملة." },
                      { icon: ShieldCheck, t: "وكالة قانونية موثقة", d: "وكالة كاتب عدل غير قابلة للعزل باسم من تثق به." },
                      { icon: BadgeCheck, t: "إتمام الصفقة", d: "متابعة كاملة حتى إفراغ العقار باسمك." },
                    ].map(({ icon: Icon, t, d }, i) => (
                      <li key={t} className="flex gap-3">
                        <span className="relative grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white">
                          <Icon className="size-5" />
                          <span className="absolute -right-1.5 -top-1.5 grid size-5 place-items-center rounded-full bg-white text-[10px] font-black text-brand-dark">
                            {i + 1}
                          </span>
                        </span>
                        <span>
                          <span className="block text-sm font-extrabold text-white">{t}</span>
                          <span className="mt-0.5 block text-[12px] leading-6 text-white/65">{d}</span>
                        </span>
                      </li>
                    ))}
                  </ol>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ===================== من إنجازاتنا (المباع) ===================== */}
      {soldArchive.data.length > 0 && (
        <section className="section">
          <div className="container-app">
            <SectionHeading
              eyebrow="إنجازاتنا"
              title="عقارات تم بيعها بثقة عملائنا"
              description="أرشيف يعرض جزءاً من الصفقات التي أُنجزت — لأن النتائج خير دليل."
              href="/sold"
              linkLabel="عرض أرشيف المبيعات"
            />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {soldArchive.data.map((p) => (
                <PropertyCard key={p.id} property={p} settings={settings} />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ===================== آراء العملاء ===================== */}
      {testimonials.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="شهادات"
              title="ماذا يقول عملاؤنا؟"
              description="تجارب حقيقية من أشخاص وثقوا بنا في بيع أو شراء أو استئجار عقارهم."
              align="center"
            />
            <TestimonialsGrid items={testimonials} limit={6} />
          </div>
        </section>
      )}

      {/* ===================== تواصل معنا ===================== */}
      <section className="section !pt-0">
        <div className="container-app">
          <div className="surface overflow-hidden">
            <div className="grid lg:grid-cols-12">
              <div className="relative bg-brand-darker p-6 text-white sm:p-10 lg:col-span-5">
                <div className="pattern-dots pointer-events-none absolute inset-0 opacity-30" aria-hidden="true" />
                <div className="relative">
                  <span className="eyebrow !text-accent">
                    <Sparkles className="size-4" />
                    لم تجد ما تبحث عنه؟
                  </span>
                  <h2 className="mt-3 text-2xl font-extrabold leading-snug">
                    أخبرنا بما تريد... وسنجد لك العقار المناسب
                  </h2>
                  <p className="mt-3 text-sm leading-8 text-white/70">
                    اترك بياناتك وسيتواصل معك فريق المكتب لمساعدتك في اختيار العقار الأنسب لاحتياجاتك وميزانيتك،
                    أو أرسل لنا عقارك للبيع أو الإيجار.
                  </p>

                  <ul className="mt-6 space-y-4 text-sm">
                    {settings.phone_primary && (
                      <li className="flex items-center gap-3">
                        <span className="grid size-10 place-items-center rounded-xl bg-white/10 text-accent">
                          <PhoneCall className="size-5" />
                        </span>
                        <span>
                          <span className="block text-[11px] text-white/55">اتصل بنا</span>
                          <a href={telLink(settings.phone_primary)} dir="ltr" className="font-extrabold hover:text-accent">
                            {settings.phone_primary}
                          </a>
                        </span>
                      </li>
                    )}
                    <li className="flex items-center gap-3">
                      <span className="grid size-10 place-items-center rounded-xl bg-white/10 text-accent">
                        <WhatsAppIcon className="size-5" />
                      </span>
                      <span>
                        <span className="block text-[11px] text-white/55">واتساب مباشر</span>
                        <a
                          href={waLink(settings.whatsapp_number, `مرحباً ${settings.office_name}، أرغب بالاستفسار عن عقار.`)}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="font-extrabold hover:text-accent"
                        >
                          راسلنا الآن
                        </a>
                      </span>
                    </li>
                    {settings.working_hours && (
                      <li className="flex items-center gap-3">
                        <span className="grid size-10 place-items-center rounded-xl bg-white/10 text-accent">
                          <Clock className="size-5" />
                        </span>
                        <span>
                          <span className="block text-[11px] text-white/55">أوقات الدوام</span>
                          <span className="font-bold text-white/90">{settings.working_hours}</span>
                        </span>
                      </li>
                    )}
                  </ul>

                  <p className="mt-6 flex items-center gap-2 text-xs text-white/50">
                    <Droplets className="size-4 text-accent/70" />
                    معلومات العقارات تُحدَّث باستمرار من لوحة تحكم المكتب.
                  </p>
                </div>
              </div>

              <div className="bg-sand/50 p-6 sm:p-10 lg:col-span-7">
                <LeadForm
                  source="contact_form"
                  title="أرسل طلبك الآن"
                  subtitle="املأ النموذج وسيتواصل معك فريق المكتب في أقرب وقت."
                  defaultMessage="أبحث عن: "
                  submitLabel="أرسل الطلب"
                  className="!border-0 !shadow-none"
                />
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
