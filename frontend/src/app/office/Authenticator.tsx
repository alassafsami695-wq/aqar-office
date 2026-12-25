"use client";

import { useContext } from "react";
import { Prefix } from "@/components/StoreLink";

import { useState, type FormEvent } from "react";

export default function Authenticator({ initial, token }: { initial: boolean; token: string }) {
  const prefix = useContext(Prefix);
  const [enabled, setEnabled] = useState(initial);
  const [secret, setSecret] = useState("");
  const [recovery, setRecovery] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const form = event.currentTarget;
    setBusy(true);
    setError("");
    try {
      const response = await fetch(prefix + "/office-api/authenticator", {
        method: "POST", headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
        body: new FormData(form), cache: "no-store", redirect: "error",
      });
      if (!response.ok) throw response.status;
      const data = await response.json();
      if (data.secret) {
        setSecret(data.secret);
      } else {
        setEnabled(data.enabled);
        setRecovery(data.recovery || "");
        setSecret("");
        form.reset();
      }
    } catch (status) {
      if (status === 419 || status === 401) window.location.replace(prefix + "/login");
      setError(status === 429 ? "حاول بعد دقيقة." : "تحقق من كلمة المرور والرمز. إذا انتهت صلاحية المفتاح، ابدأ مجدداً.");
    } finally {
      setBusy(false);
    }
  }

  return <details className="rounded-2xl border border-line bg-white p-5">
    <summary className="cursor-pointer font-bold">المصادقة بخطوتين · {enabled ? "مفعّلة" : "غير مفعّلة"}</summary>
    {recovery ? <div className="mt-4 space-y-3" role="status">
      <p>احفظ رمز الاستعادة في مكان آمن. يظهر مرة واحدة واستخدامه مع كلمة المرور يلغي ربط التطبيق.</p>
      <code dir="ltr" className="block break-all rounded-xl bg-sand p-3">{recovery}</code>
      <button className="btn btn-primary" onClick={() => setRecovery("")}>حفظت الرمز</button>
    </div> : <form onSubmit={submit} className="mt-4 grid max-w-lg gap-3">
      <label>كلمة المرور الحالية
        <input required name="password" type="password" autoComplete="current-password" className="field" dir="ltr"/>
      </label>
      {secret && <>
        <p>أدخل المفتاح في تطبيق المصادقة واختر رمزاً زمنياً. أكمل الربط خلال خمس دقائق.</p>
        <code dir="ltr" className="break-all rounded-xl bg-sand p-3">{secret}</code>
      </>}
      {(secret || enabled) && <label>رمز التطبيق
        <input required name="otp" autoComplete="one-time-code" inputMode="numeric" maxLength={6} className="field" dir="ltr"/>
      </label>}
      {error && <p role="alert">{error}</p>}
      <button disabled={busy} className="btn btn-primary">
        {enabled ? "إلغاء المصادقة بخطوتين" : secret ? "تأكيد الربط" : "ربط تطبيق المصادقة"}
      </button>
      {secret && <button type="button" disabled={busy} onClick={() => { setSecret(""); setError(""); }}>البدء مجدداً</button>}
    </form>}
  </details>;
}
