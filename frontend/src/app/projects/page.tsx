import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import { Building2, CalendarClock, Layers, Percent, BadgeCheck, ArrowLeft, HandCoins } from "lucide-react";
import { getProjects, getSite } from "@/lib/api";
import { PageHeader } from "@/components/Breadcrumbs";
import { ProjectCard } from "@/components/ProjectCard";
import { EmptyState } from "@/components/SectionHeading";
import { LeadForm } from "@/components/LeadForm";

export const metadata: Metadata = {
  title: "المشاريع العقارية قيد الإنشاء",
  description:
    "تعرّف على المشاريع العقارية قيد الإنشاء (Off-plan) في سوريا: نسب الإنجاز، مواعيد التسليم، الأسعار الابتدائية، وجداول الأقساط.",
};

export const revalidate = 300;

export default async function ProjectsPage() {
  const [site, projects] = await Promise.all([getSite(), getProjects({ per_page: 12 })]);
  if (!sectionEnabled(site.settings, "/projects")) notFound();
  const { settings } = site;
  const list = projects.data;
  const underConstruction = list.filter((p) => p.status === "under_construction").length;
  const completed = list.filter((p) => p.status === "completed").length;

  return (
    <>
      <PageHeader
        title="المشاريع العقارية قيد الإنشاء"
        description="استثمر في مشروع قادم: نسبة إنجاز معلنة، موعد تسليم واضح، جدول أقساط تفصيلي، ومتابعة مباشرة مع المكتب حتى الاستلام."
        crumbs={[{ label: "المشاريع" }]}
      >
        {list.length > 0 && (
          <div className="mt-6 flex flex-wrap gap-2.5 text-[12.5px] font-bold">
            <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
              <Building2 className="size-3.5 text-accent" />
              {list.length} مشروع
            </span>
            <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
              <Layers className="size-3.5 text-accent" />
              {underConstruction} قيد الإنشاء
            </span>
            <span className="chip border border-white/15 bg-white/10 text-white backdrop-blur">
              <BadgeCheck className="size-3.5 text-accent" />
              {completed} مكتمل
            </span>
          </div>
        )}
      </PageHeader>

      <section className="store-projects section">
        <div className="container-app">
          {list.length === 0 ? (
            <EmptyState
              icon={<Building2 className="size-8" />}
              title="لا توجد مشاريع منشورة حالياً"
              description="تابعنا قريباً لاكتشاف المشاريع العقارية الجديدة، أو تواصل معنا لمعرفة الفرص المتاحة قبل إطلاقها."
              action={
                <Link href="/properties" className="btn btn-primary">
                  تصفّح العقارات الجاهزة
                  <ArrowLeft className="size-4" />
                </Link>
              }
            />
          ) : (
            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {list.map((p) => (
                <ProjectCard key={p.id} project={p} settings={settings} />
              ))}
            </div>
          )}
        </div>
      </section>

      {/* لماذا المشاريع قيد الإنشاء */}
      <section className="section !pt-0">
        <div className="container-app">
          <div className="brand-band relative overflow-hidden rounded-[2rem] p-6 text-white sm:p-10">
            <div className="pattern-dots pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="relative grid items-center gap-8 lg:grid-cols-12">
              <div className="lg:col-span-6">
                <span className="eyebrow !text-accent">لماذا الشراء على الخارطة؟</span>
                <h2 className="mt-3 text-2xl font-extrabold leading-snug sm:text-[30px]">
                  أسعار أقل ودفعات مريحة... بشرط الشفافية الكاملة
                </h2>
                <ul className="mt-5 space-y-3.5 text-sm">
                  {[
                    { icon: Percent, t: "دفعة أولى واضحة ونسبة محددة", d: "تعرف على نسبة الدفعة الأولى وعدد الأشهر قبل أي التزام." },
                    { icon: HandCoins, t: "جدول أقساط تفصيلي", d: "كل قسط بمبلغه وموعده ونسبته من قيمة العقار." },
                    { icon: CalendarClock, t: "موعد تسليم معلن", d: "نسبة الإنجاز تُحدَّث دورياً من قبل المكتب." },
                  ].map(({ icon: Icon, t, d }) => (
                    <li key={t} className="flex gap-3">
                      <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white">
                        <Icon className="size-5" />
                      </span>
                      <span>
                        <span className="block font-extrabold">{t}</span>
                        <span className="mt-0.5 block text-[12.5px] leading-6 text-white/65">{d}</span>
                      </span>
                    </li>
                  ))}
                </ul>
              </div>
              <div className="lg:col-span-6">
                <LeadForm
                  source="project_inquiry"
                  title="أرسل استفسارك عن المشاريع"
                  subtitle="أخبرنا بالمشروع أو المواصفات التي تهمك وسنوافيك بالتفاصيل والأسعار."
                  defaultMessage="أرغب بالاستفسار عن المشاريع العقارية قيد الإنشاء."
                  submitLabel="أرسل الاستفسار"
                  className="!border-0"
                />
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
