import { DesignHome,PlatformHome } from "@/components/Designs";
import Link from "@/components/StoreLink";

import {
  ArrowLeft,
  ShieldCheck,
  Images,
  Plane,
  MapPin,
  CheckCircle2,
  BadgeCheck,
  Sparkles,
  Droplets,
  PhoneCall,
  Clock,
  MessageSquareText,
  Car,
  Gauge,
} from "lucide-react";
import { getSite, getProperties, getProjects, getTestimonials, getVehicles } from "@/lib/api";
import { paragraphs, waLink, telLink } from "@/lib/utils";
import { SectionHeading } from "@/components/SectionHeading";
import { PropertyCard } from "@/components/PropertyCard";
import { VehicleCard } from "@/components/VehicleCard";
import { ProjectCard } from "@/components/ProjectCard";
import { PropertyTypeIcon } from "@/components/PropertyTypeIcon";
import { TestimonialsGrid } from "@/components/Testimonials";
import { LeadForm } from "@/components/LeadForm";
import { WhatsAppIcon } from "@/components/icons";

export const revalidate = 300;

export default async function HomePage() {
  const site = await getSite();
  const { settings, filters, stats } = site;
  if (settings.design === "platform") return <PlatformHome/>;
  const properties = settings.enable_properties !== "0";
  const vehicles = settings.enable_vehicles !== "0";
  const [featured, latest, projects, soldArchive, testimonials, vehicleList] = await Promise.all([
    properties ? getProperties({ is_featured: 1, per_page: 6 }) : { data: [] },
    properties ? getProperties({ per_page: 6 }) : { data: [] },
    settings.enable_projects !== "0" ? getProjects({ per_page: 3 }) : { data: [] },
    properties ? getProperties({ sold_archive: 1, per_page: 4 }) : { data: [] },
    getTestimonials(),
    vehicles ? getVehicles({ per_page: 12 }) : { data: [] },
  ]);
  const showcase = featured.data.length ? featured.data : latest.data;
  const recent = featured.data.length ? latest.data.filter(item => !showcase.some(other => other.id === item.id)) : [];
  const showcaseVehicles = [
    ...vehicleList.data.filter((v) => v.is_featured),
    ...vehicleList.data.filter((v) => !v.is_featured),
  ].slice(0, 4);
  const showcaseTitle = featured.data.length > 0 ? "عقارات مميزة مختارة بعناية" : "أحدث العقارات المضافة";
  const diasporaParas = paragraphs(settings.diaspora_text);
  const diasporaWa = waLink(
    settings.whatsapp_number,
    `مرحباً ${settings.office_name}، أنا من المغتربين وأرغب بمعرفة العقارات المناسبة للشراء عن بُعد.`,
  );

  return (
    <>
      <DesignHome site={site} items={showcase} cars={showcaseVehicles}/>
      <div className="pt-10"/>
      {!showcase.length && !showcaseVehicles.length && !projects.data.length && (
        <div className="container-app pb-10 text-center">
          <p>لا توجد عروض متاحة حالياً.</p>
          <Link className="btn btn-primary mt-4" href="/contact">تواصل مع المكتب</Link>
        </div>
      )}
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

      {/* ===================== السيارات ===================== */}
      {showcaseVehicles.length > 0 && (
        <section className="section !pt-0">
          <div className="container-app">
            <SectionHeading
              eyebrow="السيارات"
              title="سيارات مختارة للبيع والإيجار — جديد ومستعمل"
              description="جميع الماركات والموديلات بمواصفات واضحة: سنة الصنع، الممشى، ناقل الحركة، ونوع الوقود."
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

              <span className="chip bg-accent-soft text-accent-dark">
                <Gauge className="size-3.5" /> فلاتر حسب السنة والممشى
              </span>
            </div>
          </div>
        </section>
      )}

      {/* ===================== أنواع العقارات ===================== */}
      {recent.length > 0 && <section className="container-app pb-12">
        <SectionHeading title="أحدث العقارات" href="/properties" linkLabel="جميع العقارات"/>
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {recent.map(property => <PropertyCard key={property.id} property={property} settings={settings}/>)}
        </div>
      </section>}
      {settings.about_text && <section className="container-app pb-12">
        <div className="surface p-7">
          <h2 className="text-2xl font-bold">{settings.office_name}</h2>
          <p className="my-4 line-clamp-3 leading-8">{settings.about_text}</p>
          <Link className="btn btn-primary" href="/about">عن المكتب</Link>
        </div>
      </section>}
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
      {properties && diasporaParas.length > 0 && (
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
                  {settings.whatsapp_number && <a href={diasporaWa} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp btn-lg">
                    <WhatsAppIcon className="size-5" />
                    تواصل معنا عبر واتساب
                  </a>}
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
      )}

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
                    كيف يمكننا مساعدتك؟
                  </h2>
                  <p className="mt-3 text-sm leading-8 text-white/70">
                    اترك بياناتك وسيتواصل معك فريق المكتب لمساعدتك في اختيار العرض الأنسب لاحتياجاتك وميزانيتك،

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
                    {settings.whatsapp_number && (
                    <li className="flex items-center gap-3">
                      <span className="grid size-10 place-items-center rounded-xl bg-white/10 text-accent">
                        <WhatsAppIcon className="size-5" />
                      </span>
                      <span>
                        <span className="block text-[11px] text-white/55">واتساب مباشر</span>
                        <a
                          href={waLink(settings.whatsapp_number, `مرحباً ${settings.office_name}، أرغب بالاستفسار عن العروض.`)}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="font-extrabold hover:text-accent"
                        >
                          راسلنا الآن
                        </a>
                      </span>
                    </li>
                    )}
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
                    معلومات العروض تُحدَّث باستمرار من لوحة تحكم المكتب.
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
