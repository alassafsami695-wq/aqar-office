// أنواع البيانات المشتركة مع واجهة Laravel API (v1)

export interface Option {
  value: string;
  label: string;
}

export interface CurrencyOption {
  value: string;
  label: string;
  symbol: string;
}

export interface Settings {
  enable_properties: string;
  enable_vehicles: string;
  enable_projects: string;
  office_name: string;
  default_currency: string;
  office_tagline: string | null;
  office_logo: string | null;
  primary_color: string;
  accent_color: string;
  background_color: string;
  dark_background_color: string;
  phone_primary: string | null;
  phone_secondary: string | null;
  whatsapp_number: string;
  email: string | null;
  address_text: string | null;
  working_hours: string | null;
  facebook_url: string | null;
  instagram_url: string | null;
  telegram_url: string | null;
  youtube_url: string | null;
  office_latitude: string | null;
  office_longitude: string | null;
  hero_title: string | null;
  hero_subtitle: string | null;
  about_text: string | null;
  experience_since: string | null;
  diaspora_text: string | null;
  meta_title: string | null;
  meta_description: string | null;
  [key: string]: string | null;
}

export interface AreaBrief {
  id: number;
  name_ar: string;
  slug: string;
}

export interface GovernorateBrief {
  id: number;
  name_ar: string;
  slug: string;
  latitude?: number | null;
  longitude?: number | null;
}

export interface GovernorateFull extends GovernorateBrief {
  latitude: number | null;
  longitude: number | null;
  areas: AreaBrief[];
}

export interface PropertyTypeBrief {
  id: number;
  name_ar: string;
  slug: string;
  icon: string | null;
}

export interface VehicleBrandBrief {
  id: number;
  name_ar: string;
  name_en?: string | null;
  slug: string;
}

export interface VehicleModelBrief {
  id: number;
  name_ar: string;
  slug: string;
}

export interface VehicleBrandWithModels extends VehicleBrandBrief {
  models: VehicleModelBrief[];
}

export interface Filters {
  listing_types: Option[];
  ownership_types: Option[];
  finishings: Option[];
  orientations: Option[];
  elevators: Option[];
  payment_methods: Option[];
  price_periods: Option[];
  currencies: CurrencyOption[];
  property_types: PropertyTypeBrief[];
  governorates: GovernorateFull[];

  // خيارات فلاتر «سيارات للبيع»
  vehicle_brands: VehicleBrandWithModels[];
  vehicle_conditions: Option[];
  vehicle_transmissions: Option[];
  vehicle_fuels: Option[];
  vehicle_body_types: Option[];
  vehicle_years: number[];
}

export interface Stats {
  available_properties: number;
  sold_properties: number;
  archived_sold: number;
  offplan_projects: number;
  governorates_count: number;
  years_experience: number;
  available_cars: number;
  sold_cars: number;
  archived_sold_cars: number;
}

export interface SiteData {
  settings: Settings;
  filters: Filters;
  stats: Stats;
}

export interface ImageVariant {
  thumb: string | null;
  large: string | null;
}

export interface PropertyCardData {
  id: number;
  code: string;
  slug: string;
  title: string;
  listing_type: 'sale' | 'rent';
  listing_type_label: string;
  status: 'available' | 'reserved' | 'sold';
  status_label: string;
  is_sold: boolean;
  property_type: PropertyTypeBrief | null;
  governorate: GovernorateBrief | null;
  area: AreaBrief | null;
  address: string | null;
  latitude: number | null;
  longitude: number | null;
  price: number | null;
  price_formatted: string | null;
  price_hidden: boolean;
  price_note: string | null;
  currency: string | null;
  currency_label: string | null;
  currency_symbol: string | null;
  price_period: string | null;
  price_period_label: string | null;
  payment_method: string | null;
  payment_method_label: string | null;
  area_sqm: number | null;
  floor: number | null;
  floors_count: number | null;
  bedrooms: number | null;
  bathrooms: number | null;
  ownership_type: string | null;
  ownership_type_label: string | null;
  finishing: string | null;
  finishing_label: string | null;
  furnished: boolean;
  orientation: string | null;
  orientation_label: string | null;
  elevator: string | null;
  elevator_label: string | null;
  has_solar: boolean;
  solar_amps: number | null;
  has_water_well: boolean;
  has_mains_water: boolean;
  suitable_for_diaspora: boolean;
  is_featured: boolean;
  is_archived: boolean;
  cover: ImageVariant | null;
  images_count: number;
  views_count: number;
  created_at: string | null;
  published_at: string | null;
}

export interface PropertyImage {
  id: number;
  url: string | null;
  thumb: string | null;
  is_cover: boolean;
}

export interface PropertyDetailData extends PropertyCardData {
  description: string | null;
  images: PropertyImage[];
  videos: { id: number; url: string | null; mime: string | null; thumb: string | null }[];
  blueprints: { id: number; url: string | null; thumb: string | null }[];
  tours: { id: number; url: string | null }[];
  similar: PropertyCardData[];
}

export interface ProjectCardData {
  id: number;
  slug: string;
  title: string;
  developer: string | null;
  status: 'under_construction' | 'completed';
  status_label: string;
  completion_percentage: number;
  delivery_date: string | null;
  delivery_date_label: string | null;
  price_from: number | null;
  price_from_formatted: string | null;
  currency: string | null;
  currency_label: string | null;
  currency_symbol: string | null;
  down_payment_percent: number | null;
  installment_months: number | null;
  governorate: GovernorateBrief | null;
  area: AreaBrief | null;
  address: string | null;
  latitude: number | null;
  longitude: number | null;
  cover: ImageVariant | null;
  is_featured: boolean;
  created_at: string | null;
}

export interface ProjectInstallmentData {
  id: number;
  label: string;
  percentage: number | null;
  amount: number | null;
  amount_formatted: string | null;
  due_note: string | null;
}

export interface ProjectDetailData extends ProjectCardData {
  description: string | null;
  installment_notes: string | null;
  features: string[];
  images: { id: number; url: string | null; thumb: string | null }[];
  installments: ProjectInstallmentData[];
  views_count: number;
}

/** بطاقة سيارة للبيع (جديد أو مستعمل — كاش فقط) */
export interface VehicleCardData {
  listing_type: "sale" | "rent";
  rent_period: "hour" | "day" | "week" | "month" | "year" | null;
  price_decimal: string | null;
  deposit_amount: string | null;
  min_rental_duration: number | null;
  mileage_limit: number | null;
  id: number;
  code: string;
  slug: string;
  title: string;
  brand: VehicleBrandBrief | null;
  vehicle_model: VehicleModelBrief | null;
  year: number | null;
  condition: "new" | "used" | null;
  condition_label: string | null;
  status: "available" | "reserved" | "sold" | null;
  status_label: string | null;
  is_sold: boolean;
  price: number | null;
  price_formatted: string | null;
  price_hidden: boolean;
  price_note: string | null;
  currency: string | null;
  currency_label: string | null;
  currency_symbol: string | null;
  negotiable: boolean;
  mileage: number | null;
  transmission: string | null;
  transmission_label: string | null;
  fuel_type: string | null;
  fuel_type_label: string | null;
  body_type: string | null;
  body_type_label: string | null;
  engine_capacity: number | null;
  color: string | null;
  governorate: GovernorateBrief | null;
  area: AreaBrief | null;
  address: string | null;
  latitude: number | null;
  longitude: number | null;
  is_featured: boolean;
  is_archived: boolean;
  cover: ImageVariant | null;
  images_count: number;
  views_count: number;
  created_at: string | null;
  published_at: string | null;
}

export interface VehicleDetailData extends VehicleCardData {
  description: string | null;
  images: PropertyImage[];
  similar: VehicleCardData[];
}

export type VehicleQuery = Record<string, string | number | undefined | null>;

export interface TestimonialData {
  id: number;
  name: string;
  area: string | null;
  content: string;
  rating: number;
  avatar: string | null;
}

export interface PaginationMeta {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
}

export interface Paginated<T> {
  data: T[];
  meta: PaginationMeta;
}

export type PropertyQuery = Record<string, string | number | undefined | null>;
