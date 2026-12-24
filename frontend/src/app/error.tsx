"use client";

import { useEffect } from "react";
import Link from "@/components/StoreLink";
import { AlertTriangle, RotateCcw, Home } from "lucide-react";

export default function ErrorPage({ error, reset }: { error: Error & { digest?: string }; reset: () => void }) {
  useEffect(() => {
    console.error(error);
  }, [error]);

  return (
    <section className="section">
      <div className="container-app">
        <div className="card mx-auto max-w-xl px-6 py-14 text-center">
          <div className="mx-auto grid size-20 place-items-center rounded-3xl bg-amber-50 text-amber-600">
            <AlertTriangle className="size-9" />
          </div>
          <h1 className="mt-5 text-2xl font-extrabold text-ink">حدث خطأ غير متوقع</h1>
          <p className="mx-auto mt-3 max-w-md text-sm leading-8 text-ink/60">
            تعذّر تحميل هذه الصفحة حالياً. قد تكون المشكلة مؤقتة في الاتصال بالخادم — حاول مجدداً بعد لحظات، أو عد إلى
            الصفحة الرئيسية.
          </p>
          {error.digest && (
            <p className="mt-3 font-mono text-[11px] text-ink/35" dir="ltr">
              {error.digest}
            </p>
          )}
          <div className="mt-7 flex flex-wrap items-center justify-center gap-3">
            <button type="button" onClick={reset} className="btn btn-primary btn-lg">
              <RotateCcw className="size-4" />
              إعادة المحاولة
            </button>
            <Link href="/" className="btn btn-outline btn-lg">
              <Home className="size-4" />
              الصفحة الرئيسية
            </Link>
          </div>
        </div>
      </div>
    </section>
  );
}
