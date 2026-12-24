"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "@/components/StoreLink";
import { Palette } from "lucide-react";
import { pageColorVars } from "@/lib/theme";

export type Colors = { background_color: string; dark_background_color: string };
const defaults: Colors = { background_color: "#f7f4ee", dark_background_color: "#101918" };
const fields = [
  ["background_color", "الوضع النهاري"],
  ["dark_background_color", "الوضع الليلي"],
] as const;

export default function BackgroundSettings({ initial, token }: { initial: Colors; token: string }) {
  const router = useRouter();
  const [colors, setColors] = useState(initial);
  const [saved, setSaved] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");

  function change(next: Colors) {
    setMessage("");
    setColors(next);
  }

  async function save(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setMessage("");
    try {
      const response = await fetch("/office-api/settings/background", {
        method: "PATCH", body: JSON.stringify(colors),
        headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": token },
      });
      if ([401, 419].includes(response.status)) {
        window.location.replace("/login");
        return;
      }
      if (!response.ok) throw new Error();
      const result: Colors = await response.json();
      const vars = pageColorVars(result.background_color, result.dark_background_color);
      for (const [name, value] of Object.entries(vars)) {
        document.documentElement.style.setProperty(name, value);
      }
      setSaved(result);
      setMessage("تم حفظ خلفية الموقع.");
      router.refresh();
    } catch {
      setMessage("تعذر حفظ الألوان. حاول مرة أخرى.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <details className="rounded-2xl border border-line bg-white p-5">
      <summary className="cursor-pointer font-bold">
        <Palette className="mx-2 inline" size={20} /> إعدادات خلفية الموقع
      </summary>
      <form onSubmit={save}>
        <fieldset disabled={busy} className="mt-5 grid gap-4 sm:grid-cols-2">
          {fields.map(([key, label]) => (
            <label key={key} className="flex flex-wrap items-center gap-3 rounded-xl border border-line p-3">
              <input type="color" aria-label={label} value={colors[key]}
                className="h-12 w-16 cursor-pointer" onChange={e => change({ ...colors, [key]: e.target.value })} />
              <span>{label}</span>
              <code className="ms-auto rounded-lg border border-line px-3 py-2" dir="ltr"
                style={{ backgroundColor: colors[key], color: pageColorVars(colors[key])["--page-light-ink"] }}>
                {colors[key]}
              </code>
            </label>
          ))}
          <div className="flex flex-wrap items-center gap-4 sm:col-span-2">
            <button className="btn btn-primary" disabled={fields.every(([key]) => colors[key] === saved[key])}>
              {busy ? "جارٍ الحفظ…" : "حفظ الألوان"}
            </button>
            <button type="button" onClick={() => change(defaults)}>استعادة الألوان الافتراضية</button>
            <button type="button" onClick={() => change(saved)}>إلغاء التغييرات</button>
            <span role="status">{message}</span>
          </div>
        </fieldset>
      </form>
    </details>
  );
}
