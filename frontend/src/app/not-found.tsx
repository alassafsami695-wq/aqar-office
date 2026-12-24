import Link from "@/components/StoreLink";
import { Home, Search, PhoneOff } from "lucide-react";

export default function NotFound() {
  return (
    <section className="section">
      <div className="container-app">
        <div className="card mx-auto max-w-xl px-6 py-14 text-center">
          <div className="mx-auto grid size-20 place-items-center rounded-3xl bg-brand-soft text-brand">
            <Search className="size-9" />
          </div>
          <p className="mt-5 text-6xl font-black leading-none text-brand-tint" dir="ltr">
            404
          </p>
          <h1 className="mt-3 text-2xl font-extrabold text-ink">الصفحة التي تبحث عنها غير موجودة</h1>
          <p className="mx-auto mt-3 max-w-md text-sm leading-8 text-ink/60">
            ربما تم نقل العقار إلى الأرشيف أو تغيّر الرابط، أو أن العنوان مكتوب بشكل غير صحيح. يمكنك العودة للرئيسية أو
            تصفّح العقارات المتاحة.
          </p>
          <div className="mt-7 flex flex-wrap items-center justify-center gap-3">
            <Link href="/" className="btn btn-primary btn-lg">
              <Home className="size-4" />
              الصفحة الرئيسية
            </Link>
            <Link href="/properties" className="btn btn-outline btn-lg">
              <Search className="size-4" />
              تصفّح العقارات المتاحة
            </Link>
          </div>
          <p className="mt-6 flex items-center justify-center gap-1.5 text-xs text-ink/45">
            <PhoneOff className="size-3.5" />
            هل الرابط يخص عقاراً محدداً؟ تواصل معنا عبر واتساب وسنرسل لك تفاصيل العقارات المشابهة.
          </p>
        </div>
      </div>
    </section>
  );
}
