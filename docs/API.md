# توثيق واجهة البرمجة (REST API) — الإصدار v1

واجهة REST عامة (JSON) يقدّمها مشروع Laravel في المجلد `backend/` وتستهلكها واجهة Next.js في المجلد `frontend/` (وأي عميل آخر).

- **الرابط الأساسي محلياً:** `http://127.0.0.1:8000/api/v1`
- **عبر واجهة Next.js (نفس الأصل، دون CORS):** `/api/v1/...` (تُمرَّر تلقائياً بفضل `rewrites` في `next.config.ts`)
- **الترويسات المطلوبة:** `Accept: application/json`
- **الترميز:** UTF-8، والتواريخ بصيغة ISO-8601، والوسائط بروابط نسبية تبدأ بـ `/storage/...`

## قاعدة الاستجابة

| الحالة | الشكل |
|---|---|
| نجاح عنصر واحد | `{ "data": { ... } }` |
| نجاح قائمة مُصفَّحة | `{ "data": [ ... ], "links": { first, last, prev, next }, "meta": { current_page, last_page, per_page, total, from, to, path, links[] } }` |
| خطأ تحقق (422) | `{ "message": "…", "errors": { "الحقل": ["رسالة عربية…"] } }` |
| غير موجود (404) | `{ "message": "…" }` |
| تجاوز الحد (429) | `{ "message": "…" }` مع ترويسة `Retry-After` |

## حدود الطلبات (Rate Limiting)

| المجموعة | الحد | المُعرّف |
|---|---|---|
| قراءة (`site`, `testimonials`, `sitemap-data`, `properties`, `properties/{code}`, `projects`, `projects/{slug}`) | 120 طلب/دقيقة لكل IP | `throttle:120,1,read` |
| أحداث (`POST .../events`) | 90 طلب/دقيقة لكل IP | `throttle:90,1,events` |
| عملاء محتملون (`POST leads`) | 10 طلبات/دقيقة لكل IP | `throttle:10,1,leads` |

> ملاحظة: `GET /api/v1/site` و`GET /api/v1/testimonials` و`GET /api/v1/sitemap-data` بلا حد صريح (تعتمد حد Laravel الافتراضي إن وُجد).

---

## 1) `GET /api/v1/site`

بيانات الموقع الأساسية: إعدادات المكتب + خيارات الفلاتر + الإحصائيات. مُخزَّنة مؤقتاً 5 دقائق (`cache`).

```json
{
  "data": {
    "settings": {
      "office_name": "مكتب الشام العقاري",
      "default_currency": "USD",
      "office_tagline": "…",
      "office_logo": null,
      "primary_color": "#0b5d4e",
      "accent_color": "#c8963e",
      "phone_primary": "+963 11 234 5678",
      "phone_secondary": "+963 933 123 456",
      "whatsapp_number": "963933123456",
      "email": "info@alsham-realestate.com",
      "address_text": "دمشق - شارع بغداد - بناء الأمانة - طابق أول",
      "working_hours": "…",
      "facebook_url": "…", "instagram_url": "…", "telegram_url": "", "youtube_url": "",
      "office_latitude": 33.5138, "office_longitude": 36.2765,
      "hero_title": "…", "hero_subtitle": "…", "about_text": "…",
      "experience_since": "2008", "diaspora_text": "…",
      "meta_title": "…", "meta_description": "…"
    },
    "filters": {
      "listing_types": [{ "value": "sale", "label": "للبيع" }],
      "ownership_types": [{ "value": "green_tabo", "label": "طابو أخضر" }],
      "finishings": [{ "value": "super_deluxe", "label": "سوبر ديلوكس" }],
      "orientations": [{ "value": "qibli", "label": "قبلي" }],
      "elevators": [{ "value": "battery", "label": "مصعد يعمل بالبطارية" }],
      "payment_methods": [{ "value": "cash", "label": "كاش" }],
      "price_periods": [{ "value": "monthly", "label": "شهرياً" }],
      "currencies": [{ "value": "USD", "label": "دولار أمريكي", "symbol": "$" }],
      "property_types": [{ "id": 1, "name_ar": "شقة", "slug": "apartment", "icon": "building" }],
      "vehicle_brands": [{ "id": 1, "name_ar": "تويوتا", "slug": "toyota", "models": [{ "id": 1, "name_ar": "كورولا", "slug": "corolla" }] }],
      "vehicle_conditions": [{ "value": "new", "label": "جديد" }, { "value": "used", "label": "مستعمل" }],
      "vehicle_transmissions": [{ "value": "automatic", "label": "أوتوماتيك" }],
      "vehicle_fuels": [{ "value": "gasoline", "label": "بنزين" }],
      "vehicle_body_types": [{ "value": "sedan", "label": "سيدان" }],
      "vehicle_years": [2024, 2023, 2022],
      "governorates": [
        {
          "id": 1, "name_ar": "دمشق", "slug": "damascus",
          "latitude": 33.5138, "longitude": 36.2765,
          "areas": [{ "id": 1, "name_ar": "المزة", "slug": "al-mazzeh" }]
        }
      ]
    },
    "stats": {
      "available_properties": 25, "sold_properties": 5, "archived_sold": 4,
      "offplan_projects": 4, "governorates_count": 6, "years_experience": 18,
      "available_cars": 9, "sold_cars": 2, "archived_sold_cars": 1
    }
  }
}
```

### القيم المعتمدة (Enums)

| الحقل | القيم |
|---|---|
| `listing_type` | `sale` (للبيع)، `rent` (للإيجار) |
| `status` | `available` (متاح)، `reserved` (محجوز)، `sold` (مباع) |
| `ownership_type` | `green_tabo` (طابو أخضر)، `court_judgment` (حكم محكمة)، `irrevocable_poa` (وكالة كاتب عدل غير قابلة للعزل)، `shares_tabo` (طابو أسهم / شيوع)، `housing_tabo` (طابو إسكان)، `agricultural` (زراعي) |
| `finishing` | `on_skeleton` (على العظم)، `old` (إكساء قديم)، `good` (إكساء جيد)، `semi_deluxe` (نصف ديلوكس)، `super_deluxe` (سوبر ديلوكس) |
| `orientation` | `qibli` (قبلي)، `bahri` (بحري)، `sharqi` (شرقي)، `gharbi` (غربي) |
| `elevator` | `none` (لا يوجد مصعد)، `normal` (مصعد يعمل)، `battery` (مصعد يعمل بالبطارية) |
| `payment_method` | `cash` (كاش)، `installment` (تقسيط)، `both` (كاش أو تقسيط) |
| `price_period` | `monthly` (شهرياً)، `yearly` (سنوياً) — للإيجار فقط |
| `currency` | `USD` (دولار أمريكي)، `SYP` (ليرة سورية) |
| `property_type` (slug) | `apartment`, `house`, `land`, `commercial`, `office`, `warehouse`, `farm`, `building`, `studio` |
| `governorate` (slug) | `damascus`, `rif-dimashq`, `aleppo`, `homs`, `hama`, `latakia`, `tartus`, `idlib`, `deir-ez-zor`, `ar-raqqah`, `al-hasakah`, `daraa`, `as-suwayda`, `quneitra` |
| `vehicle.condition` | `new` (جديد)، `used` (مستعمل) |
| `vehicle.status` | `available` (متاح)، `reserved` (محجوز)، `sold` (مباع) |
| `vehicle.transmission` | `automatic` (أوتوماتيك)، `manual` (عادي) |
| `vehicle.fuel_type` | `gasoline` (بنزين)، `diesel` (مازوت/ديزل)، `hybrid` (هايبرد)، `electric` (كهربائي) |
| `vehicle.body_type` | `sedan`, `suv`, `hatchback`, `pickup`, `van`, `coupe`, `convertible`, `wagon`, `truck`, `other` |

---

## 2) `GET /api/v1/testimonials`

آراء العملاء المنشورة (مرتبة حسب `sort_order`).

```json
{ "data": [{ "id": 1, "name": "…", "area": "…", "content": "…", "rating": 5, "avatar": "/storage/…" }] }
```

---

## 3) `GET /api/v1/sitemap-data`

بيانات مختصرة لخريطة الموقع (`sitemap.xml`) في Next.js.

```json
{
  "data": {
    "properties": [{ "code": "AQ-1001", "slug": "…", "is_archived": false, "updated_at": "2026-…" }],
    "projects": [{ "slug": "mshroaa-brg-alyasmyn-alskny", "updated_at": "2026-…" }],
    "vehicles": [{ "code": "CAR-1001", "slug": "…", "is_archived": false, "updated_at": "2026-…" }]
  }
}
```

---

## 4) `GET /api/v1/properties`

قائمة العقارات مع فلاتر دقيقة وترقيم صفحات. **العقارات المتاحة والمحجوزة فقط** تظهر افتراضياً (المباعة المؤرشفة لها `sold_archive=1`).

### معاملات الاستعلام

| المعامل | النوع | الوصف |
|---|---|---|
| `page` | int | رقم الصفحة (افتراضي 1) |
| `per_page` | int | 1–48 (افتراضي 12) |
| `sort` | string | `newest` (افتراضي)، `oldest`، `price_asc`، `price_desc`، `area_desc`، `area_asc` |
| `ids` | string | قائمة معرّفات مفصولة بفواصل (حتى 30)، مثل `ids=25,24` — تُستخدم للمفضلة والمقارنة، وتسمح بأي حالة للعقار |
| `sold_archive` | 0/1 | `1` = أرشيف المبيعات «إنجازاتنا» فقط |
| `q` | string | بحث نصي في العنوان والكود والوصف والعنوان الجغرافي |
| `listing_type` | enum | `sale` / `rent` |
| `property_type` | slug | نوع العقار (مثل `apartment`) |
| `property_type_id` | int | بديل عن `property_type` |
| `governorate` | slug أو id | المحافظة |
| `area` | slug أو id | المنطقة (السلاجات فريدة داخل المحافظة فقط؛ عند الفلترة بالسلاج يُفضَّل تمرير `governorate` معه) |
| `ownership_type` | enum | نوع الملكية |
| `finishing` | enum | حالة الإكساء |
| `orientation` | enum | الجهة |
| `elevator` | enum | نوع المصعد |
| `payment_method` | enum | طريقة الدفع |
| `currency` | enum | `USD` / `SYP` (يُستخدم مع حدود السعر) |
| `furnished`, `has_solar`, `has_water_well`, `has_mains_water`, `suitable_for_diaspora`, `is_featured` | 0/1 | فلاتر منطقية |
| `diaspora` | 0/1 | اختصار لـ `suitable_for_diaspora=1` |
| `min_price`, `max_price` | number | حدّا السعر؛ عند تمريرهما تُستبعد العقارات ذات السعر المخفي ويجب أن تطابق العملة `currency` (افتراضياً USD) |
| `min_area`, `max_area` | number | حدّا المساحة (م²) |
| `min_bedrooms`, `min_bathrooms` | int | الحد الأدنى لعدد الغرف / الحمامات |
| `floor` | int | رقم الطابق |

> أي قيمة enum غير معروفة تُتجاهل بهدوء (لا تُرجع خطأ).

### مثال

```
GET /api/v1/properties?listing_type=rent&governorate=damascus&area=al-shaalan&per_page=12&sort=price_asc
```

### بنية بطاقة العقار (`PropertyCardResource`)

```json
{
  "id": 25, "code": "AQ-1025", "slug": "…", "title": "…",
  "listing_type": "rent", "listing_type_label": "للإيجار",
  "status": "available", "status_label": "متاح", "is_sold": false,
  "property_type": { "id": 4, "name_ar": "محل تجاري", "slug": "commercial", "icon": "store" },
  "governorate": { "id": 1, "name_ar": "دمشق", "slug": "damascus", "latitude": 33.51, "longitude": 36.27 },
  "area": { "id": 5, "name_ar": "الشعلان", "slug": "al-shaalan" },
  "address": "…", "latitude": 33.51, "longitude": 36.28,
  "price": 600, "price_formatted": "600 $ / شهرياً", "price_hidden": false, "price_note": null,
  "currency": "USD", "currency_label": "دولار أمريكي", "currency_symbol": "$",
  "price_period": "monthly", "price_period_label": "شهرياً",
  "payment_method": "cash", "payment_method_label": "كاش",
  "area_sqm": 45, "floor": 0, "floors_count": 5, "bedrooms": null, "bathrooms": 1,
  "ownership_type": "green_tabo", "ownership_type_label": "طابو أخضر",
  "finishing": "good", "finishing_label": "إكساء جيد", "furnished": false,
  "orientation": "qibli", "orientation_label": "قبلي",
  "elevator": "normal", "elevator_label": "مصعد يعمل",
  "has_solar": true, "solar_amps": 10, "has_water_well": false, "has_mains_water": true,
  "suitable_for_diaspora": false, "is_featured": false, "is_archived": false,
  "cover": { "thumb": "/storage/properties/25/…_thumb.webp", "large": "/storage/properties/25/….webp" },
  "images_count": 3, "views_count": 42,
  "created_at": "2026-…", "published_at": "2026-…"
}
```

**السعر المخفي:** عندما يكون السعر `null` تكون `price_hidden: true` و`price_formatted: "السعر عند التواصل"` و`price_note: "السعر عند التواصل"` (لا يوجد `price_period_label` حينها).

---

## 5) `GET /api/v1/properties/{code}`

تفاصيل عقار كاملة + عقارات مشابهة (حتى 4 عقارات متاحة من نفس المحافظة ونفس نوع المعاملة — بيع/إيجار — مع تفضيل نفس نوع العقار).

- `{code}` هو الكود المرجعي للعقار مثل `AQ-1001` (يُعاد 404 إن لم يوجد أو لم يكن منشوراً).

**الاستجابة:** نفس حقول بطاقة العقار + الحقول الإضافية التالية:

```json
{
  "data": {
    "…حقول البطاقة…": "…",
    "description": "…",
    "images": [{ "id": 1, "url": "/storage/properties/1/….webp", "thumb": "…_thumb.webp", "is_cover": true }],
    "videos": [{ "id": 9, "url": "/storage/properties/1/….mp4", "mime": "video/mp4", "thumb": "…" }],
    "blueprints": [{ "id": 10, "url": "/storage/properties/1/….webp", "thumb": "…" }],
    "tours": [{ "id": 11, "url": "https://…" }],
    "similar": [ /* بطاقات عقارات (PropertyCardResource) */ ]
  }
}
```

> الصور: أول صورة تحمل `is_cover: true`.

---

## 6) `POST /api/v1/properties/{code}/events`

تتبّع حدث تفاعلي على العقار (يُستخدم في صفحة تفاصيل العقار وبطاقات العقارات).

**الجسم (JSON):**

```json
{ "type": "view" }
```

| `type` | المعنى |
|---|---|
| `view` | مشاهدة (تُحتسب مرة واحدة لنفس الزائر خلال 6 ساعات حسب IP) |
| `whatsapp_click` | نقرة زر واتساب |
| `call_click` | نقرة زر الاتصال |
| `share` | مشاركة (بطاقة/رابط/واتساب/تويتر/تيليجرام/نسخ رابط) |

**الاستجابة (200):**

```json
{ "data": { "counted": true, "views_count": 43, "whatsapp_clicks": 5, "call_clicks": 2, "shares_count": 1 } }
```

- `counted: false` تعني أن المشاهدة لم تُحتسب (تكرار خلال فترة المنع) لكن بقية العدّادات تُعاد.
- خطأ 422 إذا كان `type` غير صالح.

---

## 7) `GET /api/v1/projects`

قائمة المشاريع قيد الإنشاء (Off-plan) المنشورة، مرتبة: المميز أولاً ثم الأقرب تاريخ تسليم.

| المعامل | الوصف |
|---|---|
| `featured` | `1` = المميزة فقط |
| `governorate` | slug أو id المحافظة |
| `per_page` | 1–36 (افتراضي 9) |
| `page` | رقم الصفحة |

**بطاقة المشروع (`ProjectCardResource`):**

```json
{
  "id": 1, "slug": "mshroaa-brg-alyasmyn-alskny", "title": "…", "developer": "…",
  "status": "under_construction", "status_label": "قيد الإنشاء",
  "completion_percentage": 65, "delivery_date": "2027-06-30T00:00:00.000000Z", "delivery_date_label": "منتصف 2027",
  "price_from": 150000, "price_from_formatted": "150,000 $", "currency": "USD",
  "currency_label": "دولار أمريكي", "currency_symbol": "$",
  "down_payment_percent": 30, "installment_months": 24,
  "governorate": { … }, "area": { … }, "address": "…", "latitude": 33.5, "longitude": 36.3,
  "cover": { "thumb": "…", "large": "…" }, "is_featured": true,
  "created_at": "…"
}
```

---

## 8) `GET /api/v1/projects/{slug}`

تفاصيل المشروع + جدول الأقساط.

**الاستجابة:** حقول بطاقة المشروع +:

```json
{
  "data": {
    "…حقول البطاقة…": "…",
    "description": "…",
    "installment_notes": "…",
    "features": ["مسبح", "موقف سيارات", "…"],
    "images": [{ "id": 1, "url": "…", "thumb": "…" }],
    "installments": [
      { "id": 1, "label": "الدفعة الأولى (عند التعاقد)", "percentage": 30, "amount": 45000, "amount_formatted": "45,000 $", "due_note": "عند توقيع العقد" }
    ],
    "views_count": 120
  }
}
```

---

## 9) `POST /api/v1/projects/{slug}/events`

نفس آلية أحداث العقارات (`view`, `whatsapp_click`, `call_click`, `share`) لكن على مسار المشروع، مع نفس شكل الاستجابة.

---

## 10) `GET /api/v1/vehicles`

قائمة السيارات المعروضة للبيع (**جديد ومستعمل — كاش فقط**) مع فلاتر وترقيم صفحات. تظهر افتراضياً السيارات المنشورة غير المؤرشفة بحالة `available` أو `reserved`؛ استخدم `sold_archive=1` لعرض أرشيف السيارات المباعة، أو `ids=1,2` لجلب سيارات محددة.

### معاملات الاستعلام

| المعامل | النوع | الوصف |
|---|---|---|
| `q` | نص | بحث في العنوان، الكود، الوصف، اللون، العنوان، الماركة والموديل |
| `brand` / `brand_id` | slug / رقم | الماركة |
| `model` / `model_id` | slug / رقم | الموديل |
| `condition` | enum | `new` / `used` |
| `governorate` / `area` | slug | المحافظة / المنطقة |
| `transmission` | enum | `automatic` / `manual` |
| `fuel_type` | enum | `gasoline` / `diesel` / `hybrid` / `electric` |
| `body_type` | enum | نوع الهيكل |
| `currency` | enum | `USD` / `SYP` (تُطابق مع فلتر السعر) |
| `min_price` / `max_price` | رقم | حدّا السعر؛ عند استخدامهما تُستثنى السيارات ذات السعر «عند التواصل» |
| `min_mileage` / `max_mileage` | رقم | نطاق الممشى (كم) |
| `year_from` / `year_to` | رقم | نطاق سنة الصنع |
| `is_featured` / `negotiable` | 0/1 | تصفية حسب الإبراز أو قابلية التفاوض |
| `sold_archive` | 0/1 | أرشيف السيارات المباعة والمؤرشفة |
| `sort` | enum | `newest` (افتراضي)، `price_asc`، `price_desc`، `year_desc`، `year_asc`، `mileage_asc`، `mileage_desc`، `oldest` |
| `page` / `per_page` | رقم | الترقيم (الحد الأقصى `per_page=48`) |

### بنية بطاقة السيارة (`VehicleCardResource`)

```json
{
  "id": 1, "code": "CAR-1001", "slug": "toyota-corolla-2022-carr-1001", "title": "تويوتا كورولا 2022 فل كامل",
  "brand": { "id": 4, "name_ar": "تويوتا", "slug": "toyota" },
  "vehicle_model": { "id": 13, "name_ar": "كورولا", "slug": "corolla" },
  "year": 2022, "condition": "used", "condition_label": "مستعمل",
  "status": "available", "status_label": "متاح", "is_sold": false,
  "price": 21500, "price_formatted": "21,500 $", "price_hidden": false, "price_note": null,
  "currency": "USD", "currency_label": "دولار أمريكي", "currency_symbol": "$", "negotiable": true,
  "mileage": 38000, "transmission": "automatic", "transmission_label": "أوتوماتيك",
  "fuel_type": "gasoline", "fuel_type_label": "بنزين", "body_type": "sedan", "body_type_label": "سيدان",
  "engine_capacity": 1800, "color": "أبيض لؤلؤي",
  "governorate": { "id": 1, "name_ar": "دمشق", "slug": "damascus" },
  "area": { "id": 1, "name_ar": "المزة", "slug": "al-mazzeh" },
  "address": "المزة — أوتستراد المزة", "latitude": null, "longitude": null,
  "is_featured": true, "is_archived": false,
  "cover": { "thumb": "/storage/vehicles/1/…_thumb.webp", "large": "/storage/vehicles/1/….webp" },
  "images_count": 3, "views_count": 0, "created_at": "…", "published_at": "…"
}
```

- السيارات ذات السعر المخفي تُعيد `"price": null` و`"price_hidden": true` و`"price_note": "السعر عند التواصل"`.

### مثال

```
GET /api/v1/vehicles?brand=toyota&condition=used&sort=price_asc&per_page=12
```

---

## 11) `GET /api/v1/vehicles/{code}`

تفاصيل سيارة منشورة حسب الكود (مثل `CAR-1001`): نفس حقول البطاقة + `description` + `images` (مصفوفة صور WebP مع `is_cover`) + `similar` (حتى 4 سيارات مشابهة من المعروض حالياً).

---

## 12) `POST /api/v1/vehicles/{code}/events`

تتبّع حدث على السيارة (`view`, `whatsapp_click`, `call_click`, `share`) بنفس آلية أحداث العقارات.

---

## 13) `POST /api/v1/leads`

إرسال طلب تواصل / استفسار (نموذج التواصل، استفسار عقار، استفسار مشروع، استفسار سيارة). الحد: 10 طلبات/دقيقة لكل IP.

**الجسم (JSON):**

| الحقل | إلزامي | القواعد | ملاحظات |
|---|---|---|---|
| `name` | نعم | نص 2–120 | |
| `phone` | نعم | نص 7–20 يطابق `^[0-9+()\-]+$` | تُحوَّل الأرقام العربية/الفارسية تلقائياً إلى لاتينية وتُحذف المسافات |
| `message` | لا | نص حتى 2000 | تُزال وسوم HTML قبل الحفظ |
| `property_code` | لا | موجود في `properties.code` | يربط الطلب بالعقار |
| `project_slug` | لا | موجود في `projects.slug` | يربط الطلب بالمشروع |
| `vehicle_code` | لا | موجود في `vehicles.code` | يربط الطلب بالسيارة (`vehicle_id`) |
| `source` | لا | `contact_form` / `property_inquiry` / `project_inquiry` / `vehicle_inquiry` / `other` | إن غاب يُستنتج من `property_code` / `project_slug` / `vehicle_code` |
| `website` | لا | نص حتى 255 | **Honeypot**: يجب أن يبقى فارغاً؛ إن امتلأ تُعاد استجابة نجاح وهمية دون حفظ |

**الاستجابة (201):**

```json
{ "data": { "id": 9, "message": "تم إرسال طلبك بنجاح، سيتواصل معك فريق المكتب قريباً." } }
```

**مثال خطأ تحقق (422):**

```json
{
  "message": "الرجاء إدخال الاسم. (and 1 more error)",
  "errors": {
    "name": ["الرجاء إدخال الاسم."],
    "phone": ["رقم الهاتف غير صالح، أدخل أرقاماً فقط مع رمز الدولة إن أردت."]
  }
}
```

---

## ملاحظات تكامل مع الواجهة الأمامية

- **Next.js rewrites** في `frontend/next.config.ts`:
  - `/api/v1/:path*` → `${API_URL}/api/v1/:path*`
  - `/storage/:path*` → `${API_URL}/storage/:path*`
- **المكوّنات الخادمية (SSR/ISR)** تجلب من `API_URL` مباشرة (`frontend/src/lib/api.ts`) مع `next: { revalidate: 300 }`.
- **المكوّنات العميلية** تجلب من المسارات النسبية `/api/v1/...`.
- **CORS**: مسموح لأصل الواجهة `FRONTEND_URL` (راجع `backend/config/cors.php` و`.env`).
- **صور WebP**: يولّدها الـ Backend تلقائياً عند الرفع (نسخة كاملة + مصغّرة `_thumb`) عبر `ImageService` (Intervention Image).
- **الوسائط**: كل الملفات المرفوعة تُخزَّن في `backend/storage/app/public` ويجب إنشاء الرابط الرمزي بـ `php artisan storage:link`.

## رموز أخطاء شائعة

| الرمز | السبب |
|---|---|
| 404 | عقار/مشروع/سيارة غير موجودة أو غير منشورة، أو مسار غير معروف |
| 422 | فشل التحقق من المدخلات (انظر `errors`) |
| 429 | تجاوز حد الطلبات (انظر `Retry-After`) |
| 500 | خطأ خادم — راجع `backend/storage/logs/laravel.log` |
