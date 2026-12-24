"use client";

import Link from "next/link";
import { ThemeToggle } from "@/components/ThemeToggle";
import { useState } from "react";

const field = "rounded-xl border border-line bg-white px-3 py-2 min-w-0";
const button = "rounded-xl bg-brand px-5 py-2 font-bold text-white disabled:opacity-50";
const offline = "تعذر إتمام الطلب. تحقق من الاتصال وأعد المحاولة.";

export default function Login() {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function login(body: object) {
    setBusy(true);
    setError("");
    try {
      const response = await fetch("/office-api/session", { cache: "no-store" });
      if (!response.ok) throw new Error();
      const { token } = await response.json();
      const result = await fetch("/office-api/login", {
        method: "POST", body: JSON.stringify(body),
        headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": token },
      });
      if (result.ok) {
        window.location.replace("/office");
        return;
      }
      setError(result.status === 429 ? "محاولات كثيرة. حاول بعد دقيقة." :
        [401, 422].includes(result.status) ? "تعذر تسجيل الدخول. تحقق من بيانات حساب المدير." : offline);
    } catch {
      setError(offline);
    }
    setBusy(false);
  }

  return <div className="min-h-screen p-5 text-ink">
        <form className="mx-auto mt-16 grid max-w-md gap-5 rounded-3xl bg-white p-8 shadow-card"
          onSubmit={e => { e.preventDefault(); void login(Object.fromEntries(new FormData(e.currentTarget))); }}>
          <div className="flex items-center justify-between gap-3">
            <h2 className="text-2xl font-bold">دخول المدير</h2>
            <ThemeToggle />
          </div>
          <label className="grid gap-2">البريد الإلكتروني<input className={field} dir="ltr" name="email" type="email" autoComplete="username" required/></label>
          <label className="grid gap-2">كلمة المرور<input className={field} dir="ltr" name="password" type="password" autoComplete="current-password" required/></label>
          <button disabled={busy} className={button}>تسجيل الدخول</button>
          {error && <p role="alert" className="text-red-800">{error}</p>}
          <Link className="text-center text-brand" href="/">العودة إلى الموقع</Link>
        </form>
  </div>;
}
