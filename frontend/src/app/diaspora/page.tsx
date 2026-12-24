import type { Metadata } from "next";
import Link from "@/components/StoreLink";
import {
  Plane,
  MessageSquareText,
  Files,
  Video,
  FileSignature,
  BadgeCheck,
  HandCoins,
  ArrowLeft,
  ChevronDown,
  ShieldCheck,
  Globe2,
} from "lucide-react";
import { getProperties, getSite } from "@/lib/api";
import { paragraphs, waLink } from "@/lib/utils";
import { PageHeader } from "@/components/Breadcrumbs";
import { PropertyCard } from "@/components/PropertyCard";
import { SectionHeading, EmptyState } from "@/components/SectionHeading";
import { LeadForm } from "@/components/LeadForm";
import { WhatsAppIcon } from "@/components/icons";

export const metadata: Metadata = {
  title: "خدمة السوريين في المهجر — اشترِ عقارك في سوريا عن بُعد",
  description:
    "خدمة مخصصة للسوريين المقيمين خارج سوريا: عقارات مختارة للشراء عن بُعد، ملف كامل بالصور والفيديو، متابعة عبر واتساب، وإتمام عبر وكالة كاتب عدل غير قابلة للعزل.",
};

export const revalidate = 300;

const STEPS = [
  {
    icon: MessageSquareText,
    title: "تواصل عبر واتساب",
    text: "أخبرنا بالميزانية والمواصفات والمنطقة المفضلة، وسنبدأ البحث فوراً.",
  },
  {
    icon: Files,
    title: "استلم ملف العقار الكامل",
    text: "صور حديثة، فيديو، موقع على الخريطة، ونوع الملكية (الفراغ) وتفاصيل الإكساء والطاقة والمياه.",
  },
  {
    icon: Video,
    title: "معاينة عن بُعد",
    text: "جولة مباشرة عبر فيديو واتساب، أو تفويض أحد أقاربك للمعاينة نيابةً عنك.",
  },
  {
    icon: FileSignature,
    title: "وكالة قانونية غير قابلة للعزل",
    text: "نُجهّز وكالة لدى كاتب العدل باسم الشخص الذي تثق به، يمكن إنجازها من الخارج عبر السفارة أو القنصلية.",
  },
  {
    icon: HandCoins,
    title: "إتمام الصفقة بأمان",
    text: "دفع واضح بإيصالات موثقة، ومتابعة نقل الملكية (الفراغ) أو تنظيم العقد حسب الحالة.",
  },
  {
    icon: BadgeCheck,
    title: "متابعة ما بعد الشراء",
    text: "استلام العقار، أو إدارته وتأجيره، أو تجهيزه وصيانته حسب رغبتك.",
  },
];

const FAQS = [
  {
    q: "هل يمكنني شراء عقار في سوريا دون الحضور شخصياً؟",
    a: "نعم، في أغلب الحالات. يتم تنظيم وكالة خاصة لدى كاتب العدل لصالح قريب أو شخص موثوق، أو تفويض المكتب/محامٍ بالمتابعة، مع توضيح الإجراءات القانونية المطلوبة حسب نوع العقار ونوع الملكية.",
  },
  {
    q: "كيف أتأكد من نوع ملكية العقار قبل الدفع؟",
    a: "كل عقار على الموقع يُذكر فيه نوع الملكية (الفراغ) بشكل إلزامي: طابو أخضر، حكم محكمة، وكالة غير قابلة للعزل، طابو أسهم/شيوع، طابو إسكان، أو زراعي. ونوفر صور الوثائق الأساسية عند الطلب للمشتري الجدي.",
  },
  {
    q: "ما معنى «وكالة كاتب عدل غير قابلة للعزل»؟",
    a: "هي وكالة موثقة رسمياً لدى كاتب العدل تمنح الشخص المفوَّض صلاحية إتمام البيع أو الإدارة نيابةً عنك، ولا يستطيع الموكل عزلها إلا بموافقة المفوض إليه — ما يمنحك ضماناً إضافياً أثناء إتمام الإجراءات عن بُعد.",
  },
  {
    q: "هل يمكن معاينة العقار قبل الشراء ولو كنت خارج سوريا؟",
    a: "بالتأكيد. نوفر صوراً وفيديوهات حديثة، وجولات افتراضية 360° لبعض العقارات، ويمكن ترتيب جولة مباشرة عبر فيديو واتساب، أو إرسال شخص تثق به لمعاينة العقار نيابةً عنك.",
  },
  {
    q: "كيف تتم عملية الدفع وأنا خارج سوريا؟",
    a: "نتفق مسبقاً على طريقة دفع واضحة ومكتوبة تشمل الدفعات ومواعيدها وإيصالاتها. يفضّل العملاء عادةً الدفع بعملة مستقرة وبتحويلات موثقة داخل سوريا أو عبر الشخص المفوَّض، مع إمكانية التقسيط في بعض العقارات والمشاريع.",
  },
];

export default async function DiasporaPage() {
  const [site, result] = await Promise.all([getSite(), getProperties({ diaspora: 1, per_page: 12 })]);

  const { settings } = site;
  const paras = paragraphs(settings.diaspora_text);
  const waHref = waLink(
    settings.whatsapp_number,
    `مرحباً ${settings.office_name}، أنا من المغتربين وأرغب بمعرفة العقارات المناسبة للشراء عن بُعد.`,
  );

  return (
    <>
      <PageHeader
        title="خدمة السوريين في المهجر"
        description="أنت بعيد عن الوطن... ونحن قريبون منك. نختار لك عقارات مناسبة للشراء عن بُعد ونرافقك خطوة بخطوة حتى تصبح المفاتيح بين يديك."
        crumbs={[{ label: "للمغتربين" }]}
      >
        <div className="mt-6 flex flex-wrap gap-3">
          <a href={waHref} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp btn-lg">
            <WhatsAppIcon className="size-5" />
            تواصل معنا عبر واتساب
          </a>
          <a href="#diaspora-properties" className="btn btn-lg border border-white/25 bg-white/10 text-white hover:bg-white/20">
            العقارات المناسبة للمغتربين
            <ArrowLeft className="size-4" />
          </a>
        </div>
      </PageHeader>

      {/* ===================== نص تعريفي + خطوات الخدمة ===================== */}
      <section className="store-diaspora section">
        <div className="container-app grid items-start gap-10 lg:grid-cols-12">
          <div className="lg:col-span-5">
            <span className="eyebrow">
              <Plane className="size-4" />
              شراء آمن من الخارج
            </span>
            <h2 className="mt-3 text-2xl font-extrabold leading-snug text-ink sm:text-[32px]">
              عقارك في سوريا... بخطوات واضحة تحفظ حقك
            </h2>
            <div className="prose-ar mt-4 text-[14.5px]">
              {(paras.length > 0 ? paras : [settings.diaspora_text || ""]).map((p, i) => (
                <p key={i}>{p}</p>
              ))}
            </div>

            <div className="mt-6 space-y-3">
              {[
                "عقارات مختارة بعلامة خاصة «مناسبة للمغتربين»",
                "توضيح إلزامي لنوع الملكية (الفراغ) وإمكانية إتمام الوكالة",
                "صور وفيديو ومخطط وجولة افتراضية عند التوفر",
                "رسالة واتساب جاهزة تحمل رقم العقار للاستفسار الفوري",
              ].map((t) => (
                <p key={t} className="flex items-start gap-2 text-[13.5px] font-bold leading-7 text-ink/75">
                  <ShieldCheck className="mt-1 size-4 shrink-0 text-brand" />
                  {t}
                </p>
              ))}
            </div>

            <div className="mt-7 rounded-2xl bg-accent-soft p-4">
              <p className="flex items-start gap-2 text-[12.5px] leading-7 text-accent-dark">
                <Globe2 className="mt-1 size-4 shrink-0" />
                <span>
                  <strong className="font-extrabold">ملاحظة قانونية:</strong> تختلف الإجراءات حسب نوع الملكية وبلد إقامتك.
                  ننصح دائماً بالاستعانة بمحامٍ أو كاتب عدل معتمد للتحقق النهائي قبل توقيع أي التزام.
                </span>
              </p>
            </div>
          </div>

          <div className="lg:col-span-7">
            <div className="grid gap-4 sm:grid-cols-2">
              {STEPS.map(({ icon: Icon, title, text }, i) => (
                <div key={title} className="card relative p-5">
                  <span className="absolute left-4 top-4 font-black text-brand-tint" dir="ltr" aria-hidden="true">
                    0{i + 1}
                  </span>
                  <span className="grid size-12 place-items-center rounded-2xl bg-brand-soft text-brand">
                    <Icon className="size-6" />
                  </span>
                  <h3 className="mt-4 pe-8 text-[15px] font-extrabold text-ink">{title}</h3>
                  <p className="mt-2 text-[13px] leading-7 text-ink/60">{text}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* ===================== عقارات المغتربين ===================== */}
      <section id="diaspora-properties" className="section !pt-0">
        <div className="container-app">
          <SectionHeading
            eyebrow="عقارات مختارة"
            title="عقارات مناسبة للشراء عن بُعد"
            description="عقارات تم اختيارها بعناية لتكون مناسبة للمغتربين: نوع الملكية واضح، ووسائط كاملة تتيح لك المعاينة عن بُعد."
            href="/properties?suitable_for_diaspora=1"
            linkLabel="عرض كل العقارات المناسبة"
          />

          {result.data.length === 0 ? (
            <EmptyState
              icon={<Plane className="size-8" />}
              title="لا توجد عقارات مدرجة حالياً"
              description="تواصل معنا عبر واتساب وسنرسل لك قائمة عقارات مختارة تناسب ميزانيتك ومتطلباتك."
              action={
                <a href={waHref} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
                  <WhatsAppIcon className="size-4" />
                  راسلنا على واتساب
                </a>
              }
            />
          ) : (
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {result.data.map((p) => (
                <PropertyCard key={p.id} property={p} settings={settings} />
              ))}
            </div>
          )}
        </div>
      </section>

      {/* ===================== الأسئلة الشائعة ===================== */}
      <section className="section !pt-0">
        <div className="container-app grid items-start gap-8 lg:grid-cols-12">
          <div className="lg:col-span-5">
            <SectionHeading
              eyebrow="أسئلة شائعة"
              title="كل ما تريد معرفته قبل أن تبدأ"
              description="أجوبة مباشرة عن أكثر الأسئلة التي تصلنا من السوريين في المهجر. لم تجد سؤالك؟ راسلنا على واتساب."
            />
            <a href={waHref} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
              <WhatsAppIcon className="size-4" />
              اسألنا عبر واتساب
            </a>
          </div>

          <div className="space-y-3 lg:col-span-7">
            {FAQS.map((faq, i) => (
              <details
                key={i}
                className="group card overflow-hidden p-0 [&_summary::-webkit-details-marker]:hidden"
                open={i === 0}
              >
                <summary className="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-[14.5px] font-extrabold text-ink transition-colors hover:text-brand">
                  <span className="flex items-start gap-2.5">
                    <span className="mt-0.5 grid size-6 shrink-0 place-items-center rounded-lg bg-brand-soft text-[11px] font-black text-brand">
                      {i + 1}
                    </span>
                    {faq.q}
                  </span>
                  <ChevronDown className="size-5 shrink-0 text-ink/40 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                <div className="border-t border-dashed border-line px-5 py-4 text-[13.5px] leading-8 text-ink/65">
                  {faq.a}
                </div>
              </details>
            ))}
          </div>
        </div>
      </section>

      {/* ===================== نموذج التواصل ===================== */}
      <section className="section !pt-0">
        <div className="container-app">
          <div className="surface overflow-hidden">
            <div className="grid lg:grid-cols-12">
              <div className="bg-brand-darker p-6 text-white sm:p-10 lg:col-span-5">
                <span className="eyebrow !text-accent">
                  <Plane className="size-4" />
                  ابدأ الآن
                </span>
                <h2 className="mt-3 text-2xl font-extrabold leading-snug">أخبرنا بما تبحث عنه وسنرسل لك ملف العقار كاملاً</h2>
                <p className="mt-3 text-sm leading-8 text-white/70">
                  اترك اسمك ورقم واتسابك (مع رمز الدولة) ورسالتك، وسيتواصل معك فريق المكتب خلال ساعات — ضمن أوقات الدوام.
                </p>
                <div className="mt-6 space-y-3 text-[13px] text-white/75">
                  <p className="flex items-center gap-2">
                    <BadgeCheck className="size-4 text-accent" />
                    خدمة مجانية بالكامل — بدون أي التزام
                  </p>
                  <p className="flex items-center gap-2">
                    <BadgeCheck className="size-4 text-accent" />
                    نرد على استفساراتكم عبر واتساب
                  </p>
                  <p className="flex items-center gap-2">
                    <BadgeCheck className="size-4 text-accent" />
                    معلوماتك سرية ولا تُشارك مع أي طرف آخر
                  </p>
                </div>
                <p className="mt-6 text-xs leading-6 text-white/50">
                  تفضّل التواصل المباشر؟{" "}
                  <Link href="/contact" className="font-bold text-accent hover:underline">
                    صفحة التواصل
                  </Link>
                </p>
              </div>
              <div className="bg-sand/50 p-6 sm:p-10 lg:col-span-7">
                <LeadForm
                  source="contact_form"
                  title="طلب خاص من مغترب"
                  subtitle="سنعود إليك عبر واتساب أو الاتصال حسب البيانات المدخلة."
                  defaultMessage="أنا مغترب/ة وأرغب بمعرفة العقارات المناسبة للشراء عن بُعد. الميزانية التقريبية: "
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
