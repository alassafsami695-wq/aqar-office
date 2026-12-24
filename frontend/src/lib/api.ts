import { agencyHeaders, storefront } from "./agency";
import { notFound } from "next/navigation";
import type { SiteData } from "./types";

export const API_URL = (process.env.API_URL || "http://127.0.0.1:8000").replace(/\/+$/, "");

/** مدة إعادة التحقق (ISR) بالثواني — يمكن ضبطها من متغير البيئة REVALIDATE_SECONDS */
export const REVALIDATE = Number(process.env.REVALIDATE_SECONDS || 300);

/**
 * رابط لوحة التحكم الكامل (يشمل مسار اللوحة مثل /admin).
 * افتراضياً نفس مضيف الـ API + /admin، ويمكن تجاوزه من متغير البيئة ADMIN_URL
 * (مثال إنتاج: https://example.com/admin أو https://admin.example.com/admin).
 */
export function adminUrl(): string {
  if (process.env.PLATFORM_PROXY_KEY) return "/admin";
  const raw = process.env.ADMIN_URL || process.env.NEXT_PUBLIC_ADMIN_URL || `${API_URL}/admin`;

  return raw.replace(/\/+$/, "");
}

/** إعدادات افتراضية احتياطية (مطابقة لافتراضيات الخادم) لضمان عمل الموقع حتى لو تعذّر الاتصال بالـ API. */
export const FALLBACK_SITE: SiteData = {
  settings: {
    enable_properties: "1",
    enable_vehicles: "1",
    enable_projects: "1",
    office_name: "مكتب الشام العقاري",
    default_currency: "USD",
    office_tagline: "خبرة عقارية موثوقة في سوريا",
    office_logo: null,
    primary_color: "#0b5d4e",
    accent_color: "#c8963e",
    background_color: "#f7f4ee",
    dark_background_color: "#101918",
    phone_primary: "+963 11 234 5678",
    phone_secondary: "+963 933 123 456",
    whatsapp_number: "963933123456",
    email: "info@alsham-realestate.com",
    address_text: "دمشق - شارع بغداد - بناء الأمانة - طابق أول",
    working_hours: "السبت - الخميس: 9:00 صباحاً - 8:00 مساءً",
    facebook_url: "https://facebook.com",
    instagram_url: "https://instagram.com",
    telegram_url: "",
    youtube_url: "",
    office_latitude: "33.5138",
    office_longitude: "36.2765",
    hero_title: "بيتك أو استثمارك القادم في سوريا... بثقة وشفافية",
    hero_subtitle:
      "عقارات مختارة بعناية مع توضيح كامل لنوع الملكية والإكساء وتفاصيل الطاقة والخدمات، بعيداً عن المفاجآت.",
    about_text:
      "مكتب عقاري مستقل متخصص في بيع وإيجار العقارات في سوريا.\n\nنعرض كل عقار بملف واضح يوضح نوع الملكية (الفراغ)، حالة الإكساء، وتفاصيل الطاقة والخدمات، لأن الثقة هي أساس أي صفقة عقارية ناجحة.",
    experience_since: "2008",
    diaspora_text:
      "هل تقيم خارج سوريا وترغب بشراء عقار في الوطن؟\nنوفر لك قائمة عقارات مختارة يمكن إتمام شرائها عن بُعد عبر وكالة قانونية غير قابلة للعزل لدى كاتب العدل.\nتواصل معنا عبر واتساب وسنرسل لك ملف العقار كاملاً خلال دقائق.",
    meta_title: "مكتب عقاري مستقل | عقارات للبيع والإيجار في سوريا",
    meta_description:
      "مكتب عقاري مستقل. شقق ومنازل وأراضٍ للبيع والإيجار مع توضيح نوع الملكية والإكساء وتفاصيل الطاقة والخدمات.",
  },
  filters: {
    listing_types: [
      { value: "sale", label: "للبيع" },
      { value: "rent", label: "للإيجار" },
    ],
    ownership_types: [
      { value: "green_tabo", label: "طابو أخضر" },
      { value: "court_judgment", label: "حكم محكمة" },
      { value: "irrevocable_poa", label: "وكالة كاتب عدل غير قابلة للعزل" },
      { value: "shares_tabo", label: "طابو أسهم / شيوع" },
      { value: "housing_tabo", label: "طابو إسكان" },
      { value: "agricultural", label: "زراعي" },
    ],
    finishings: [
      { value: "on_skeleton", label: "على العظم" },
      { value: "old", label: "إكساء قديم" },
      { value: "good", label: "إكساء جيد" },
      { value: "semi_deluxe", label: "نصف ديلوكس" },
      { value: "super_deluxe", label: "سوبر ديلوكس" },
    ],
    orientations: [
      { value: "qibli", label: "قبلي" },
      { value: "bahri", label: "بحري" },
      { value: "sharqi", label: "شرقي" },
      { value: "gharbi", label: "غربي" },
    ],
    elevators: [
      { value: "none", label: "لا يوجد مصعد" },
      { value: "normal", label: "مصعد يعمل" },
      { value: "battery", label: "مصعد يعمل بالبطارية" },
    ],
    payment_methods: [
      { value: "cash", label: "كاش" },
      { value: "installment", label: "تقسيط" },
      { value: "both", label: "كاش أو تقسيط" },
    ],
    price_periods: [
      { value: "monthly", label: "شهرياً" },
      { value: "yearly", label: "سنوياً" },
    ],
    currencies: [
      { value: "USD", label: "دولار أمريكي", symbol: "$" },
      { value: "SYP", label: "ليرة سورية", symbol: "ل.س" },
    ],
    property_types: [],
    governorates: [],
    vehicle_brands: [],
    vehicle_conditions: [
      { value: "new", label: "جديد" },
      { value: "used", label: "مستعمل" },
    ],
    vehicle_transmissions: [
      { value: "automatic", label: "أوتوماتيك" },
      { value: "manual", label: "عادي (جير عادي)" },
    ],
    vehicle_fuels: [
      { value: "gasoline", label: "بنزين" },
      { value: "diesel", label: "مازوت (ديزل)" },
      { value: "hybrid", label: "هايبرد" },
      { value: "electric", label: "كهربائي" },
    ],
    vehicle_body_types: [
      { value: "sedan", label: "سيدان" },
      { value: "suv", label: "دفع رباعي / SUV" },
      { value: "hatchback", label: "هاتشباك" },
      { value: "pickup", label: "بيك آب" },
      { value: "van", label: "فان" },
      { value: "coupe", label: "كوبيه" },
      { value: "convertible", label: "كشف" },
      { value: "wagon", label: "ستيشن" },
      { value: "truck", label: "شاحنة" },
      { value: "other", label: "أخرى" },
    ],
    vehicle_years: [],
  },
  stats: {
    available_properties: 0,
    sold_properties: 0,
    archived_sold: 0,
    offplan_projects: 0,
    governorates_count: 0,
    years_experience: 1,
    available_cars: 0,
    sold_cars: 0,
    archived_sold_cars: 0,
  },
};

interface JsonResource<T> {
  data: T;
}

export const EMPTY_PAGE = <T,>(): { data: T[]; meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null } } => ({
  data: [],
  meta: { current_page: 1, last_page: 1, per_page: 12, total: 0, from: null, to: null },
});

async function apiGet<T>(path: string, revalidate: number = REVALIDATE): Promise<T | null> {
  const {demo}=await storefront();
  if(demo) {
    if(path==="/api/v1/site") {
      const office_name=demo==="platform"?"منصة عقار":"دار الياسمين";
      return {data:{...FALLBACK_SITE,settings:{...FALLBACK_SITE.settings,design:demo,office_name,meta_title:office_name,
        meta_description:"",office_logo:null,hero_title:"مساحات تشبهك",hero_subtitle:"اكتشف مجموعة مختارة من المنازل في دمشق",
        phone_primary:"",phone_secondary:"",whatsapp_number:"",email:"",address_text:""}}} as T;
    }
    if(path.startsWith("/api/v1/properties?") && !path.includes("sold_archive")) {
      const {examples}=await import("./examples");
      const search=new URLSearchParams(path.split("?")[1]);
      const data=examples.filter(p=>(!search.get("listing_type")||p.listing_type===search.get("listing_type"))&&p.title.includes(search.get("q")||""));
      if(demo==="modern" && data.length>1) data.push(data.shift()!);
      return {data,meta:{...EMPTY_PAGE().meta,total:data.length,from:1,to:data.length}} as T;
    }
    if(path.startsWith("/api/v1/properties/")){
      const {examples}=await import("./examples");
      const item=examples.find(p=>path.endsWith("/"+p.code));
      if(item) return {data:{...item,images:[{id:1,url:item.cover?.large,thumb:item.cover?.thumb,is_cover:true}],
        videos:[],blueprints:[],tours:[],similar:examples.filter(p=>p!==item)}} as T;
    }
    return null;
  }
  const tenant = await agencyHeaders();
  try {
    const res = await fetch(`${API_URL}${path}`, {
      headers: { ...tenant, Accept: "application/json" },
      redirect: "error",
      ...(process.env.PLATFORM_PROXY_KEY ? { cache: "no-store" as const } : { next: { revalidate } }),
    });

    if (!res.ok) {
      return null;
    }

    return (await res.json()) as T;
  } catch {
    return null;
  }
}

export function buildQuery(params: Record<string, string | number | undefined | null>): string {
  const sp = new URLSearchParams();

  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === "") continue;
    sp.set(key, String(value));
  }

  const qs = sp.toString();

  return qs ? `?${qs}` : "";
}

/** بيانات الموقع العامة (الإعدادات + الفلاتر + الإحصائيات) */
export async function getSite(): Promise<SiteData> {
  // لا نُخزّن إعدادات الموقع في كاش Next.js لكي تظهر تعديلات لوحة التحكم (الألوان/الهوية) فوراً.
  // الكاش موجود على جهة الخادم (Laravel) ويُمسح تلقائياً عند حفظ الإعدادات.
  const json = await apiGet<JsonResource<SiteData>>("/api/v1/site", 0);

  if (!json?.data) {
    if (process.env.PLATFORM_PROXY_KEY) notFound();
    return FALLBACK_SITE;
  }

  // دمج احتياطي مع الافتراضيات لضمان وجود كل المفاتيح
  return {
    settings: { ...FALLBACK_SITE.settings, ...json.data.settings },
    filters: { ...FALLBACK_SITE.filters, ...json.data.filters },
    stats: { ...FALLBACK_SITE.stats, ...json.data.stats },
  };
}

export async function getProperties(
  params: Record<string, string | number | undefined | null> = {},
  revalidate: number = REVALIDATE,
): Promise<import("./types").Paginated<import("./types").PropertyCardData>> {
  const json = await apiGet<import("./types").Paginated<import("./types").PropertyCardData>>(
    `/api/v1/properties${buildQuery(params)}`,
    revalidate,
  );

  if (!json?.data) {
    return EMPTY_PAGE();
  }

  return json;
}

export async function getProperty(
  code: string,
  revalidate: number = REVALIDATE,
): Promise<import("./types").PropertyDetailData | null> {
  const json = await apiGet<JsonResource<import("./types").PropertyDetailData>>(
    `/api/v1/properties/${encodeURIComponent(code)}`,
    revalidate,
  );

  return json?.data ?? null;
}

export async function getProjects(
  params: Record<string, string | number | undefined | null> = {},
): Promise<import("./types").Paginated<import("./types").ProjectCardData>> {
  const json = await apiGet<import("./types").Paginated<import("./types").ProjectCardData>>(
    `/api/v1/projects${buildQuery(params)}`,
  );

  if (!json?.data) {
    return EMPTY_PAGE();
  }

  return json;
}

export async function getProject(slug: string): Promise<import("./types").ProjectDetailData | null> {
  const json = await apiGet<JsonResource<import("./types").ProjectDetailData>>(
    `/api/v1/projects/${encodeURIComponent(slug)}`,
  );

  return json?.data ?? null;
}

export async function getVehicles(
  params: Record<string, string | number | undefined | null> = {},
  revalidate: number = REVALIDATE,
): Promise<import("./types").Paginated<import("./types").VehicleCardData>> {
  const json = await apiGet<import("./types").Paginated<import("./types").VehicleCardData>>(
    `/api/v1/vehicles${buildQuery(params)}`,
    revalidate,
  );

  if (!json?.data) {
    return EMPTY_PAGE();
  }

  return json;
}

export async function getVehicle(
  code: string,
  revalidate: number = REVALIDATE,
): Promise<import("./types").VehicleDetailData | null> {
  const json = await apiGet<JsonResource<import("./types").VehicleDetailData>>(
    `/api/v1/vehicles/${encodeURIComponent(code)}`,
    revalidate,
  );

  return json?.data ?? null;
}

export async function getTestimonials(): Promise<import("./types").TestimonialData[]> {
  const json = await apiGet<JsonResource<import("./types").TestimonialData[]>>("/api/v1/testimonials");

  return json?.data ?? [];
}
