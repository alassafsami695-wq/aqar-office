# منصة المكتب العقاري المستقل — سوريا

## لوحة المكتب الجديدة

بعد تشغيل Laravel وNext.js سجّل الدخول بحساب مدير نشط عبر `http://localhost:3000/login`. يعيد المسار `/office` الزوار غير المسجلين إلى صفحة الدخول.
تتيح اللوحة البحث في العقارات والسيارات والمشاريع، وتغيير الحالة والنشر والتمييز، ومتابعة العملاء وتدوين الملاحظات.
لإضافة الإعلانات وإدارة الصور والمستخدمين والإعدادات استخدم رابط «الإدارة المتقدمة» الذي يفتح Filament على `ADMIN_URL`. قد يلزم تسجيل الدخول مرة أخرى عند اختلاف المضيف.

عند النشر، وجّه `/office` إلى Next.js واترك `/admin` لخادم Laravel. يمرّر Next.js طلبات `/office-api/*` إلى `API_URL` عبر نفس أصل الموقع. يجب تمرير ملفات تعريف الارتباط وترويسة `X-CSRF-TOKEN` وتعطيل التخزين المؤقت لهذه الطلبات. أعد بناء الواجهة بعد تعديل `API_URL`.

منصة متكاملة لموقع مكتب عقاري مستقل في السوق السوري، مبنية كمجموعتين مستقلتين:

- **`backend/`** — Laravel 12 (REST API) + MySQL + لوحة تحكم Filament 3.
- **`frontend/`** — Next.js 15 (App Router) + React 19 + TypeScript + Tailwind CSS v4 بواجهة عربية RTL متجاوبة (Mobile-first).

الموقع موجّه للمشتري المحلي وللمغترب السوري على حد سواء: كل عقار يُعرض بملف واضح يبيّن **نوع الملكية (الفراغ)** و**حالة الإكساء** وتفاصيل الطاقة والمياه والمصعد والاتجاه، مع تواصل مباشر عبر واتساب واتصال هاتفي، وبطاقات مشاركة جاهزة، وخريطة تفاعلية، ومقارنة ومفضلة.

---

## 1) المزايا الرئيسية

### العقارات
- **نوع الملكية إلزامي**: طابو أخضر، حكم محكمة، وكالة كاتب عدل غير قابلة للعزل، طابو أسهم / شيوع، طابو إسكان، زراعي.
- **الإكساء**: على العظم، إكساء قديم، جيد، نصف ديلوكس، سوبر ديلوكس.
- تفاصيل الطاقة والخدمات: ألواح شمسية + عدد الأمبيرات، بئر ماء / مياه أسالة، مصعد (لا يوجد / يعمل / يعمل بالبطارية)، الاتجاه (قبلي / بحري / شرقي / غربي)، مفروش.
- العملة **دولار أمريكي / ليرة سورية**، ونمط الدفع (كاش / تقسيط / كلاهما)، وفترة السعر للإيجار (شهرياً / سنوياً).
- **السعر اختياري**: عند تركه فارغاً يظهر «السعر عند التواصل» مع زر واتساب مباشر.
- **كود مرجعي فريد تلقائي** لكل عقار بصيغة `AQ-1001` يُستخدم في الروابط ورسائل واتساب.
- **حالة العقار**: متاح / محجوز / مباع (تبديل سريع من لوحة التحكم)، ونقل العقار المباع إلى **أرشيف «إنجازاتنا»**.
- وسائط متعددة: صور متعددة (تحويل تلقائي إلى **WebP** + نسخة مصغّرة)، فيديو قصير، مخطط (بلوبرنت)، جولة افتراضية (رابط خارجي).
- مشاركة اجتماعية: بطاقة مشاركة تُرسم تلقائياً (1200×630) قابلة للتنزيل + نسخ الرابط + مشاركة أصلية + واتساب/تيليجرام/فيسبوك/إكس.
- **مقارنة** حتى 3 عقارات و**مفضلة** (تُحفظ في المتصفح `localStorage`).

### البحث والخرائط
- فلاتر دقيقة: نوع المعاملة، نوع العقار، المحافظة، المنطقة، نوع الملكية، الإكساء، الاتجاه، المصعد، الدفعة، المفروش، الطاقة الشمسية، بئر الماء، أسالة الماء، ملائم للمغتربين، السعر، المساحة، عدد الغرف والحمامات، الطابق، بحث نصي، وترتيب.
- فلاتر عبر رابط الصفحة (قابلة للمشاركة ومحركات البحث).
- **خريطة تفاعلية** (Leaflet + OpenStreetMap) لاستكشاف العقارات والمشاريع مع فلاتر ومزامنة القائمة الجانبية.
- خريطة لكل عقار + **الخدمات القريبة** خلال 1500م (مدارس، مستشفيات وعيادات، صيدليات، سوبرماركت، مساجد، مطاعم ومقاهي، مواصلات، مصارف) عبر Overpass API مع حساب المسافة وحساب بديل تلقائي.

### المغتربون والمشاريع قيد الإنشاء
- قسم خاص بالمغتربين (`/diaspora`) مع شارة على العقارات الملائمة وزر واتساب برسالة جاهزة تتضمن كود العقار.
- **مشاريع قيد الإنشاء (Off-plan)**: نسبة الإنجاز، تاريخ التسليم المتوقع، السعر يبدأ من، الدفعة الأولى، عدد الأشهر، جدول الأقساط، مميزات المشروع، صور، واستفسار مباشر.

### السيارات للبيع
- قسم مستقل «سيارات للبيع» (`/cars`) للسيارات **الجديدة والمستعملة** — البيع **كاش فقط** دون أي خيارات تقسيط.
- دعم جميع الماركات (16 ماركة و58 موديلاً تجريبياً) مع زرّي **«إضافة ماركة جديدة»** و«إضافة موديل» سريعاً من نموذج السيارة في لوحة التحكم.
- فلاتر: الماركة، الموديل، الحالة (جديد/مستعمل)، المحافظة والمنطقة، سنة الصنع، ناقل الحركة، نوع الوقود، نوع الهيكل، السعر، الممشى، البحث النصي والترتيب.
- صفحة تفاصيل `/car/{code}` بمعرض صور، مواصفات كاملة، شارة «كاش فقط»، سيارات مشابهة، استفسار مباشر، ومشاركة الرابط — مع أرشيف `/cars/sold` للسيارات المباعة.
- أكواد تلقائية `CAR-1001+`، صور WebP، تتبّع المشاهدات ونقرات واتساب والاتصال والمشاركة، JSON-LD من نوع `Car`، وإدراج تلقائي في `sitemap.xml`.

### المحتوى والثقة
- صفحة «من نحن»: قصة المكتب، الخبرة، الإحصائيات، آراء العملاء، خريطة موقع المكتب، وسائل التواصل.
- أرشيف «إنجازاتنا» للعقارات المباعة.
- نموذج تواصل / استفسار عن عقار / استفسار عن مشروع / استفسار عن سيارة يُنشئ **Lead** في لوحة التحكم (مع Honeypot ضد الروبوتات وتحويل الأرقام العربية).
- **العملة:** من «إعدادات الموقع ← العملة والأسعار» يختار صاحب المكتب العملة الافتراضية (**دولار أمريكي** أو **ليرة سورية**)، وتُقترح تلقائياً لكل عقار أو مشروع أو سيارة جديدة، مع إمكانية تغيير عملة كل إعلان على حدة من نموذجه.
- **SEO**: metadata لكل صفحة، Open Graph، JSON-LD (`RealEstateListing` / `Residence` / `Car`)، `sitemap.xml` ديناميكي، `robots.txt`، صفحة 404 عربية، وصفحات ISR.

### لوحة التحكم (Filament) والتحليلات
- إدارة كاملة: العقارات (مع وسائط متعددة)، **السيارات وماركاتها وموديلاتها**، المشاريع (مع الصور والأقساط)، المحافظات والمناطق، أنواع العقارات، العملاء المحتملون (Leads)، آراء العملاء، المستخدمون (مدير / وكيل)، وصفحة إعدادات الموقع (الهوية، الألوان، التواصل، النصوص، الإحداثيات).
- تتبّع لكل عقار ومشروع وسيارة: **المشاهدات** (مع منع التكرار من نفس الزائر خلال 6 ساعات)، **نقرات واتساب**، **نقرات الاتصال**، **المشاركات**.
- لوحة إحصائيات: نظرة عامة، مخطط النشاط، أحدث Leads، وأكثر العقارات تفاعلاً.

---

## 2) هيكل المجلدات

```
aqar-office/
├── backend/                     # Laravel 12 + MySQL + Filament 3
│   ├── app/
│   │   ├── Enums/               # كل القيم (نوع الملكية، الإكساء، الحالة …)
│   │   ├── Filament/            # Resources + Widgets + SettingsPage
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/   # Site, Property, Project, Lead, Testimonial, Sitemap
│   │   │   ├── Requests/Api/         # LeadRequest, TrackEventRequest
│   │   │   └── Resources/Api/V1/     # أشكال الاستجابات
│   │   ├── Models/  Services/ (EventTracker, ImageService)  Support/ (Settings, PriceFormatter)
│   │   └── Providers/
│   ├── database/
│   │   ├── migrations/          # 21 جدولاً
│   │   ├── seeders/             # بيانات تجريبية واقعية + صور عرض في seeders/images/
│   │   └── schema.sql?          # (انظر docs/schema.sql)
│   ├── routes/api.php           # /api/v1/*
│   ├── storage/app/public/      # الوسائط (صور WebP كاملة + مصغّرات)
│   ├── tests/Feature/AdminSmokeTest.php
│   └── .env.example             # DB_PORT=3306
├── frontend/                    # Next.js 15 (App Router) — RTL عربي
│   ├── src/
│   │   ├── app/                 # الصفحات (home, properties, property/[code], projects, map, …)
│   │   ├── components/          # البطاقات، الفلاتر، الخرائط، نماذج التواصل، المشاركة …
│   │   └── lib/                 # api.ts, types.ts, utils.ts, theme.ts, track.ts
│   ├── next.config.ts           # rewrites: /api/v1 و /storage → Laravel
│   └── .env.example             # API_URL, NEXT_PUBLIC_SITE_URL, ADMIN_URL
├── docs/
│   ├── API.md                   # توثيق كامل لواجهة REST
│   ├── ADMIN-GUIDE.md           # دليل مصوّر لاستخدام لوحة التحكم
│   ├── screenshots/             # صور شاشات لوحة التحكم
│   └── schema.sql               # بنية قاعدة البيانات (CREATE TABLE فقط)
└── README.md
```

---

## 3) المتطلبات

| المكوّن | الإصدار الموصى به | ملاحظات |
|---|---|---|
| PHP | 8.2+ (مُختبر على 8.2.12) | يجب تفعيل الامتدادات: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` أو `imagick`, **`intl`** (يحتاجه Filament) |
| Composer | 2.x | |
| MySQL | 8.0 | (MariaDB 10.6+ تعمل غالباً) |
| Node.js | 20 LTS (الحد الأدنى 18.18) | Next.js 15 |
| npm | 10+ | |

> **XAMPP:** لتشغيل `intl` افتح `C:\xampp\php\php.ini` وأزل الفاصلة من السطر `;extension=intl` ثم أعد التشغيل. في بيئة التطوير الحالية تم ذلك (نسخة احتياطية: `php.ini.bak-opencode`).

---

## 4) تشغيل الخادم الخلفي (Backend)

### 4.1 إعداد قاعدة البيانات

أنشئ قاعدة بيانات فارغة باسم `aqar_office`:

```sql
CREATE DATABASE aqar_office CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4.2 الإعداد والتشغيل

```powershell
cd C:\Users\iyadh\Desktop\aqar-office\backend
composer install
copy .env.example .env
C:\xampp\php\php.exe artisan key:generate
```

عدّل `backend\.env` حسب بيئتك:

```env
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://localhost:3000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306            # غيّرها إلى 3307 فقط إذا كنت تستخدم نسخة MySQL التطويرية المؤقتة
DB_DATABASE=aqar_office
DB_USERNAME=root
DB_PASSWORD=
```

ثم:

```powershell
# رابط المجلد العام لخدمة الوسائط (/storage/...)
C:\xampp\php\php.exe artisan storage:link

# إنشاء الجداول + البيانات التجريبية الكاملة (يعيد بناء الجداول!)
C:\xampp\php\php.exe artisan migrate:fresh --seed --force

# تشغيل الخادم
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

> **ملاحظة حول المنفذ 3307:** ملف `backend/.env` في هذه النسخة يشير إلى `DB_PORT=3307` لأن التطوير جرى على نسخة MySQL مؤقتة على المنفذ 3307 (بياناتها في `C:\Users\iyadh\AppData\Local\Temp\opencode\mysql-dev\data`). أما `.env.example` فيشير إلى المنفذ القياسي **3306**. عند النقل إلى جهاز آخر أو إلى خادم الإنتاج غيّر `DB_PORT` إلى 3306 (أو منفذ MySQL لديك) وبعدها نفّذ `php artisan config:clear`.

### 4.3 ما يزرعه `migrate:fresh --seed`؟

| البيانات | العدد |
|---|---|
| المستخدمون | مدير + وكيل |
| المحافظات السورية | 14 (6 منها فيها عقارات وعروض) |
| المناطق | 90 |
| أنواع العقارات | 9 (شقة، منزل/فيلا، أرض، محل تجاري، مكتب، مستودع، مزرعة، بناء/عمارة، استوديو) |
| العقارات | 31: منها 23 متاحة منشورة + 2 محجوزة + مسودة غير منشورة + 5 مباعة (4 منها في أرشيف «إنجازاتنا») — أي 25 عقاراً معروضاً + 4 في الأرشيف |
| وسائط العقارات | 90 صورة WebP (نسخة كاملة + مصغّرة لكل صورة، مع مخططات ضمن بيانات العرض) |
| المشاريع قيد الإنشاء | 4 (3 قيد الإنشاء + 1 مكتمل للعرض) + 19 صورة + 16 قسطاً |
| ماركات وموديلات السيارات | 16 ماركة + 58 موديلاً |
| السيارات للبيع | 12 سيارة: 9 متاحة/محجوزة معروضة (منها 3 مميزة) + 2 مباعة (إحداها في الأرشيف) + مسودة غير منشورة — مع 26 صورة WebP |
| آراء العملاء | 6 |
| عملاء محتملون تجريبيون | 8 (ويزداد العدد عند تجربة نماذج التواصل) |
| أحداث تحليلية تجريبية | ~3224 موزعة على مشاهدات ونقرات واتساب واتصال ومشاركة |

- كلمات مرور الحسابات التجريبية: `password`.
- صور العرض التجريبية موجودة في `backend/database/seeders/images/` (41 صورة) وتُحوَّل إلى WebP أثناء الزرع، فلا يحتاج الزرع إلى إنترنت.
- لإعادة الزرع في أي وقت: `php artisan migrate:fresh --seed --force` (يمسح البيانات الحالية).

### 4.4 حسابات لوحة التحكم

| الرابط | البريد | كلمة المرور | الدور |
|---|---|---|---|
| http://127.0.0.1:8000/admin | `admin@aqar.test` | `password` | مدير (كل الصلاحيات + الإعدادات والمستخدمون) |
| http://127.0.0.1:8000/admin | `agent@aqar.test` | `password` | وكيل (العقارات والمشاريع وLeads) |

> غيّر كلمات المرور فوراً في الإنتاج. لوحة التحكم بواجهة عربية RTL بخط Cairo وهوية Emerald/Slate.

**وصول سهل لصاحب المكتب (دون كتابة `/admin` يدوياً):**
- في أسفل كل صفحة من الموقع زر **«دخول الموظفين»** يفتح صفحة تسجيل الدخول مباشرة.
- الرابط المختصر **`/login`** (مثل `http://localhost:3000/login`) يحوّل تلقائياً إلى صفحة دخول لوحة التحكم.
- بعد الدخول فعّل **«تذكرني»** ليبقى الحساب مفتوحاً على جهاز المكتب، وأضف الصفحة إلى المفضلة (أو إلى الشاشة الرئيسية على الجوال).
- في الإنتاج يكفي ضبط `ADMIN_URL` في `.env.local` للواجهة (مثال: `https://admin.example.com/admin`) ليعمل الزر والرابط المختصر دون إعادة بناء الواجهة — لأن `/login` يُقرأ وقت الطلب.

📘 **دليل مصوّر لصاحب المكتب:** خطوات تسجيل الدخول وإضافة العقارات والوسائط والمشاريع وإدارة Leads والإعدادات في **[`docs/ADMIN-GUIDE.md`](docs/ADMIN-GUIDE.md)**.

### 4.5 اختبارات الخادم

```powershell
cd C:\Users\iyadh\Desktop\aqar-office\backend
$env:DB_CONNECTION="mysql"; $env:DB_PORT="3307"; $env:DB_DATABASE="aqar_office"; $env:DB_USERNAME="root"; $env:DB_PASSWORD=""
C:\xampp\php\php.exe artisan test --filter=AdminSmokeTest
```

يغطي الاختبار: فتح لوحة التحكم، وصفحات الموارد الرئيسية، وواجهات API العامة. (اضبط `DB_PORT` حسب بيئتك، ويمكن إضافة `DB_DATABASE=aqar_office_test` لقاعدة اختبار منفصلة.)

---

## 5) تشغيل الواجهة الأمامية (Frontend)

```powershell
cd C:\Users\iyadh\Desktop\aqar-office\frontend
npm install
```

أنشئ ملف `frontend\.env.local`:

```env
# عنوان خادم Laravel (يُستخدم في SSR/ISR وفي rewrites)
API_URL=http://127.0.0.1:8000

# العنوان العام للموقع (روابط المشاركة، metadataBase، sitemap/robots)
NEXT_PUBLIC_SITE_URL=http://localhost:3000

# رابط لوحة التحكم الكامل كما يراه المتصفح (زر «دخول الموظفين» + الرابط المختصر /login)
ADMIN_URL=http://127.0.0.1:8000/admin
```

ثم:

```powershell
# تطوير
npm run dev            # http://localhost:3000

# إنتاج
npm run build
npm run start -- -H 127.0.0.1 -p 3000
```

- يجب أن يكون الخادم الخلفي (`http://127.0.0.1:8000`) يعمل قبل تشغيل الواجهة لأن الصفحات الرئيسية تُبنى/تُحدَّث (ISR كل 5 دقائق) بجلب البيانات منه. إن كان الخادم متوقفاً تُستخدم بيانات احتياطية محدودة في بعض الأقسام.
- **المسارات:** `src/app`:
  - `/` الرئيسية · `/properties` البحث والفلاتر · `/property/[code]` تفاصيل العقار
  - `/projects` و `/projects/[slug]` المشاريع قيد الإنشاء
  - `/map` الخريطة التفاعلية · `/diaspora` قسم المغتربين · `/sold` أرشيف «إنجازاتنا»
  - `/about` من نحن · `/contact` تواصل معنا
  - `/compare` المقارنة · `/favorites` المفضلة
  - `/sitemap.xml` · `/robots.txt` · صفحة 404 عربية · `error.tsx`

### كيف تتصل الواجهة بالخادم؟

- **Server Components** تجلب من `API_URL` مباشرة (`src/lib/api.ts`) مع `next: { revalidate: 300 }`.
- **Client Components** تجلب من مسارات نسبية `/api/v1/...` (تُمرَّر عبر rewrites في `next.config.ts`) وكذلك `/storage/...`.
- **الثيم**: يُحقن لونا `primary_color` و`accent_color` من إعدادات لوحة التحكم كمتغيرات CSS على `<html>` لحظة العرض.
- **تتبّع الأحداث**: `src/lib/track.ts` يرسل `POST .../events` بعد نقرة واتساب/اتصال/مشاركة، و`TrackView` يسجّل المشاهدة مرة واحدة لكل جلسة.

---

## 6) توثيق واجهة API

التوثيق الكامل (كل المسارات، المعاملات، أشكال الاستجابات، حدود الطلبات، الأخطاء) في:

📄 **[`docs/API.md`](docs/API.md)**

ملخص سريع:

| الطريقة | المسار | الوصف |
|---|---|---|
| GET | `/api/v1/site` | الإعدادات + خيارات الفلاتر + الإحصائيات |
| GET | `/api/v1/testimonials` | آراء العملاء |
| GET | `/api/v1/sitemap-data` | بيانات sitemap |
| GET | `/api/v1/properties` | العقارات مع الفلاتر والترقيم |
| GET | `/api/v1/properties/{code}` | تفاصيل عقار + مشابهة |
| POST | `/api/v1/properties/{code}/events` | تتبّع حدث (`view`/`whatsapp_click`/`call_click`/`share`) |
| GET | `/api/v1/projects` | المشاريع قيد الإنشاء |
| GET | `/api/v1/projects/{slug}` | تفاصيل مشروع + الأقساط |
| POST | `/api/v1/projects/{slug}/events` | تتبّع حدث على مشروع |
| GET | `/api/v1/vehicles` | السيارات للبيع (جديد/مستعمل — كاش فقط) مع الفلاتر |
| GET | `/api/v1/vehicles/{code}` | تفاصيل سيارة + سيارات مشابهة |
| POST | `/api/v1/vehicles/{code}/events` | تتبّع حدث على سيارة |
| POST | `/api/v1/leads` | إرسال طلب تواصل / استفسار |

بنية قاعدة البيانات (الجداول والفهارس) موجودة في [`docs/schema.sql`](docs/schema.sql).

---

## 7) الإعدادات والهوية

- كل نصوص وهوية الموقع (اسم المكتب، الشعار، اللونان الأساسي والثانوي، الهاتف وواتساب، البريد، العنوان، أوقات العمل، روابط التواصل، إحداثيات المكتب، نصوص الصفحة الرئيسية و«من نحن» ونص المغتربين، Meta) تُدار من **لوحة التحكم ← الإعدادات** وتنعكس على الواجهة مباشرة (مع إعادة توليد ISR كل 5 دقائق).
- الخط: **Cairo** عبر Google Fonts (يتطلب إنترنت من متصفح الزائر؛ يمكن استضافته محلياً في الإنتاج إن لزم).
- الخرائط: بلاطات **OpenStreetMap** و**Overpass API** تتطلب إنترنت من متصفح الزائر.
- المسافة: 1500 متر للخدمات القريبة (قابلة للتعديل في `src/components/maps/PropertyMapInner.tsx`).

---

## 8) النشر في بيئة الإنتاج (مختصر)

### الخادم الخلفي (Laravel)
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env        # عدّل APP_ENV=production, APP_DEBUG=false, APP_URL, FRONTEND_URL, DB_*
php artisan key:generate
php artisan migrate --force --seed   # أو بدون seed في الإنتاج
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
- اجعل مجلد `public/` هو جذر الموقع في nginx/Apache، واضبط صلاحيات الكتابة على `storage/` و`bootstrap/cache/`.
- PHP-FPM مع `upload_max_filesize` و`post_max_size` مناسبين (يُنصح 64M+ للفيديوهات القصيرة).
- لا تفوّت: `SESSION_SECURE_COOKIE=true` مع HTTPS، وتحديث `FRONTEND_URL` لأصل الواجهة (يُستخدم لـ CORS وروابط المشاركة).

### الواجهة الأمامية (Next.js)
```bash
npm ci
npm run build
npm run start            # خلف reverse proxy على المنفذ 3000
```
- اضبط `API_URL` ليشير إلى عنوان الخادم الخلفي (داخلياً) و`NEXT_PUBLIC_SITE_URL` للنطاق العام و`ADMIN_URL` إلى رابط لوحة التحكم العام (كما يراه المتصفح، مع `/admin`).
- `ADMIN_URL` يُقرأ وقت الطلب في الرابط `/login`، لذا يمكن تغييره دون إعادة بناء الواجهة.

### الوصول السهل إلى لوحة التحكم في الإنتاج (اقتراح النشر)

**الخيار الموصى به — نطاق فرعي للوحة التحكم:** اجعل الموقع العام على `https://example.com` ولوحة التحكم/الـ API على `https://admin.example.com` (جذر الموقع في nginx هو `backend/public`):

```nginx
# الموقع العام (Next.js)
server {
    listen 443 ssl http2;
    server_name example.com www.example.com;
    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}

# Laravel: لوحة التحكم + API + الوسائط
server {
    listen 443 ssl http2;
    server_name admin.example.com;
    root /var/www/aqar-office/backend/public;
    index index.php;
    client_max_body_size 80M;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
}
```

- `backend/.env`: `APP_URL=https://admin.example.com` و`FRONTEND_URL=https://example.com`.
- `frontend/.env.local`: `API_URL=https://admin.example.com` (أو عنوان داخلي) و`NEXT_PUBLIC_SITE_URL=https://example.com` و`ADMIN_URL=https://admin.example.com/admin`.

بهذا:
- صاحب المكتب يضغط زر **«دخول الموظفين»** أسفل الموقع، أو يفتح **`https://example.com/login`**، فيُحوَّل مباشرة إلى `https://admin.example.com/admin/login`.
- لا يحتاج لكتابة `/admin` أو تعديل العنوان يدوياً؛ يكفي حفظ الرابط في المفضلة أو الشاشة الرئيسية.

**بديل — نفس النطاق:** إذا فضّلت `https://example.com/admin` فوجّه في nginx مسارات `/admin` و`/livewire` و`/css` و`/js` و`/fonts` و`/storage` و`/api` إلى Laravel (`backend/public`) وبقية المسارات إلى Next.js، واضبط `ADMIN_URL=https://example.com/admin`. (النطاق الفرعي أبسط وأقل عرضة لمشاكل مسارات Livewire.)

> يمكن أيضاً تغيير مسار اللوحة نفسه من `backend/app/Providers/Filament/AdminPanelProvider.php` عبر `->path('admin')`، لكن الإبقاء على `/admin` مع الزر والرابط المختصر يكفي ولا يحتاج أي تعديل.

### ملاحظات
- `composer audit` وقت البناء أظهر 17 تنبيهاً في 6 حزم (معظمها في حزم تطوير أو غير قابلة للاستغلال المباشر في هذا السياق)؛ يُنصح بمراجعتها وتحديث الحزم قبل النشر العام.
- الواجهة الأمامية تعتمد على `next/image` لتحسين الصور، وتُخدَّم ملفات `/storage` عبر rewrites — في الإنتاج يمكن لـ nginx خدمة `/storage` مباشرة من `backend/storage/app/public` لتسريعها.

---

## 9) استكشاف الأخطاء

| المشكلة | الحل |
|---|---|
| `could not find driver` أو خطأ اتصال MySQL | تأكد من تشغيل MySQL وأن `DB_PORT` في `.env` صحيح (3306 للخدمة القياسية، 3307 لنسخة التطوير المؤقتة). إذا كانت نسخة 3307 متوقفة شغّل: `"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqld.exe" --datadir="C:\Users\iyadh\AppData\Local\Temp\opencode\mysql-dev\data" --port=3307 --mysqlx=OFF --console` |
| خطأ `The intl extension is required` | فعّل `extension=intl` في `C:\xampp\php\php.ini` ثم أعد تشغيل الطرفية. |
| الصور لا تظهر (404 على `/storage/...`) | نفّذ `php artisan storage:link` وتأكد من وجود `backend/public/storage`. |
| الصفحات الرئيسية بلا بيانات | شغّل الخادم الخلفي على `http://127.0.0.1:8000` وتحقق من `API_URL` في `frontend/.env.local`، ثم أعد بناء/تشغيل الواجهة. |
| تعديلات الإعدادات لا تظهر فوراً | انتظر انتهاء ISR (5 دقائق) أو أعد تشغيل `npm run build && npm run start`، ولـ API: `php artisan cache:clear`. |
| الخريطة فارغة | تحتاج إنترنت لبلاطات OpenStreetMap (وحساب Overpass للخدمات القريبة)؛ افتح Console المتصفح للتفاصيل. |
| بعد تعديل `.env` لا يتغير السلوك | `php artisan config:clear` (أو `optimize:clear`). |
| 429 Too Many Requests | حدود الطلبات: القراءة 120/دقيقة، الأحداث 90/دقيقة، الـ Leads 10/دقيقة لكل IP — راجع `docs/API.md`. |

---

## 10) تراخيص وملاحظات

- بيانات العقارات والمشاريع والصور التجريبية المرفقة هي **بيانات عرض (Demo)** وليست عروضاً عقارية حقيقية.
- Laravel / Filament / Next.js / Leaflet / Tailwind / Lucide تخضع لتراخيصها مفتوحة المصدر المذكورة في حزمها.
#   a q a r - o f f i c e  
 #   a q a r - o f f i c e  
 
