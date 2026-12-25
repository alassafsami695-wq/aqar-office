"use client";

import { useContext } from "react";
import { Prefix } from "@/components/StoreLink";

import Link from "@/components/StoreLink";
import { useEffect, useState, type FormEvent } from "react";
import { ArrowLeft, Eye, EyeOff, KeyRound } from "lucide-react";

export default function LoginForm({ office, admin }: { office: string; admin: string }) {
  const prefix = useContext(Prefix);
  const [mode, setMode] = useState<"login" | "forgot" | "reset">("login");
  const [resetToken, setResetToken] = useState("");
  const [notice, inform] = useState("");
  useEffect(() => {
    const token = new URLSearchParams(window.location.hash.slice(1)).get("reset");
    if (token) {
      setResetToken(token);
      setMode("reset");
      window.history.replaceState(null, "", window.location.pathname);
    }
  }, []);
  const [visible, show] = useState(false);
  const [busy, pending] = useState(false);
  const [error, report] = useState("");

  async function login(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const form = new FormData(event.currentTarget);
    if (mode === "reset") form.set("token", resetToken);
    inform("");
    pending(true);
    report("");
    try {
      const options = { cache: "no-store", redirect: "error", headers: { Accept: "application/json" } } as const;
      const session = await fetch(prefix + "/office-api/session", options);
      if (!session.ok) throw session.status;
      const { token } = await session.json();
      if (!token) throw new Error();
      const response = await fetch(prefix + "/office-api/" + mode, {
        ...options, method: "POST", body: form,
        headers: { ...options.headers, "X-CSRF-TOKEN": token },
      });
      if (!response.ok) throw response.status;
      if (mode !== "login") {
        inform(mode === "forgot" ? "إذا كان الحساب مفعّلاً فسيصلك رابط الاستعادة عبر البريد." : "تم تغيير كلمة المرور. سجّل الدخول مجدداً.");
        setResetToken("");
        setMode("login");
        pending(false);
        return;
      }
      if (!(await response.json()).name) throw 401;
      window.location.replace(prefix + "/office");
    } catch (status) {
      report(status === 429 ? "محاولات كثيرة. حاول بعد دقيقة." :
        status === 503 ? "خدمة البريد غير متاحة حالياً. تواصل مع مسؤول المكتب." :
        status === 422 && mode === "reset" ? "تحقق من صلاحية الرابط والبريد وتطابق كلمتي المرور." :
        status === 419 ? "انتهت الجلسة. أعد المحاولة." :
        status === 401 || status === 422 ? "تحقق من البريد وكلمة المرور ورمز المصادقة إن كان مفعّلاً." :
        "تعذر الاتصال بالمكتب. أعد المحاولة أو استخدم دخول الإدارة المتقدمة.");
      pending(false);
    }
  }

  return <div className="grid min-h-dvh !bg-[#f6f5ef] !text-[#182321] lg:grid-cols-2">
    <div className="flex flex-col justify-center p-6 sm:p-14">
      <div className="mx-auto w-full max-w-md">
        <Link href="/" className="flex items-center gap-3 font-bold"><KeyRound/> {office}</Link>
        <h1 className="mt-12 text-3xl font-black">{mode === "login" ? "تسجيل دخول المكتب" : mode === "forgot" ? "استعادة كلمة المرور" : "تعيين كلمة مرور جديدة"}</h1>
        <p className="mt-3 text-sm text-slate-600">لإدارة الإعلانات ومتابعة طلبات العملاء</p>
        <form key={mode} onSubmit={login} className="mt-9 grid gap-3" aria-busy={busy}>
          <label htmlFor="email">البريد الإلكتروني</label>
          <input className="mb-3 rounded-xl border border-slate-300 !bg-white !text-[#182321] p-4" id="email" dir="ltr" type="email" name="email" autoComplete="username" required/>
          {mode !== "forgot" && <>
          <label htmlFor="password">كلمة المرور</label>
          <div className="relative">
            <input className="w-full rounded-xl border border-slate-300 !bg-white !text-[#182321] p-4 pr-14" id="password" name="password" dir="ltr" type={visible ? "text" : "password"} autoComplete={mode === "reset" ? "new-password" : "current-password"} required/>
            <button type="button" className="absolute inset-y-0 right-0 px-4" onClick={() => show(!visible)} aria-label={visible ? "إخفاء كلمة المرور" : "إظهار كلمة المرور"}>
              {visible ? <EyeOff/> : <Eye/>}
            </button>
          </div>
          {mode === "login" && <>
            <label htmlFor="otp">رمز المصادقة أو الاستعادة إن كان مفعّلاً</label>
            <input className="rounded-xl border border-slate-300 !bg-white !text-[#182321] p-3" id="otp" name="otp" dir="ltr" maxLength={64} autoComplete="one-time-code"/>
          </>}
          {mode === "reset" && <>
            <p className="text-sm">استخدم ١٢ حرفاً على الأقل، تتضمن حروفاً وأرقاماً.</p>
            <label htmlFor="confirmation">تأكيد كلمة المرور</label>
            <input className="rounded-xl border border-slate-300 !bg-white !text-[#182321] p-4" id="confirmation" name="password_confirmation" dir="ltr" type="password" minLength={12} autoComplete="new-password" required/>
          </>}
          </>}
          {notice && <p role="status" className="text-sm text-green-800">{notice}</p>}
          {error && <p role="alert" className="text-sm text-red-800">{error}</p>}
          <button disabled={busy} className="mt-3 flex items-center justify-between rounded-xl bg-[#164c43] p-4 font-bold text-white disabled:opacity-60">
            {busy ? "جارٍ التنفيذ…" : mode === "forgot" ? "إرسال رابط الاستعادة" : mode === "reset" ? "حفظ كلمة المرور" : "دخول لوحة المكتب"} <ArrowLeft/>
          </button>
          <button type="button" className="min-h-11 text-sm underline" disabled={busy} onClick={() => {
            inform(""); report(""); show(false); setResetToken(""); setMode(mode === "login" ? "forgot" : "login");
          }}>{mode === "login" ? "نسيت كلمة المرور؟" : "العودة لتسجيل الدخول"}</button>
        </form>
        <div className="mt-7 flex justify-between gap-4 text-sm underline">
          <Link href="/">العودة للموقع</Link><a href={admin + "/login"}>دخول الإدارة المتقدمة</a>
        </div>
      </div>
    </div>
    <div aria-hidden="true" className="hidden bg-cover bg-center lg:block" style={{backgroundImage:"url(/designs/luxury.jpg)"}}/>
  </div>;
}
