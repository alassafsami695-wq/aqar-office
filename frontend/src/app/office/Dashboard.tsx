"use client";

import { useEffect, useState } from "react";
import Link from "@/components/StoreLink";
import { ThemeToggle } from "@/components/ThemeToggle";
import BackgroundSettings, { type Colors } from "./BackgroundSettings";
import Image from "next/image";
import { Building2, Car, Home, Users, LogOut, ExternalLink } from "lucide-react";

const tabs = [
  ["properties", "العقارات", Home],
  ["vehicles", "السيارات", Car],
  ["projects", "المشاريع", Building2],
  ["leads", "العملاء", Users],
] as const;
type Section = typeof tabs[number][0];
type Session = { name: string; token: string };
type Listing = { title: string };
type Row = {
  thumbnail?: string | null; image?: string | null;
  id: number; status: string; title?: string; code?: string; views_count?: number;
  is_published?: boolean; is_featured?: boolean; is_archived?: boolean;
  name?: string; phone?: string; message?: string; notes?: string;
  project?: Listing; property?: Listing; vehicle?: Listing;
};
type Results = {
  counts: Record<Section, number>; statuses: Record<string, string>; rows: Row[]; pages: number;
};
const field = "rounded-xl border border-line bg-white px-3 py-2 min-w-0";
const button = "rounded-xl bg-brand px-5 py-2 font-bold text-white disabled:opacity-50";
const offline = "تعذر إتمام الطلب. تحقق من الاتصال وأعد المحاولة.";

async function request<T>(path: string, token?: string, body?: object): Promise<T> {
  const response = await fetch("/office-api/" + path, {
    method: body ? (path.includes("/") ? "PATCH" : "POST") : "GET",
    headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": token ?? "" },
    body: JSON.stringify(body), cache: "no-store",
  });
  if (!response.ok) throw response.status;
  return response.json();
}

function PropertyPhoto({ row }: { row: Row }) {
  const [src, setSrc] = useState(row.thumbnail || row.image);
  return src ? (
    <Image src={src} alt={row.title ?? ""} width={96} height={72} unoptimized
      className="h-16 w-20 shrink-0 rounded-xl object-cover sm:h-18 sm:w-24"
      onError={() => setSrc(src === row.image ? null : row.image)} />
  ) : (
    <span className="grid h-16 w-20 place-items-center rounded-xl bg-sand text-xs text-slate-500 sm:h-18 sm:w-24">
      بدون صورة
    </span>
  );
}

export default function Dashboard({ filament, session, colors }: { filament: string; session: Session; colors: Colors }) {
  const [section, setSection] = useState<Section>("properties");
  const [page, setPage] = useState(1);
  const [query, setQuery] = useState("");
  const [data, setData] = useState<Results>();
  const [editing, setEditing] = useState<Row>();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [revision, refresh] = useState(0);

  useEffect(() => {
    let active = true;
    async function load() {

        const result = await request<Results>(section + "?" + new URLSearchParams({ page: String(page), q: query }));
        if (active) setData(result);
    }
    load().catch(code => {
      if (!active) return;
      if (code === 401) window.location.replace("/login");
      setError(code === 401 ? "انتهت الجلسة. سجّل الدخول من جديد." : offline);
    });
    return () => { active = false; };
  }, [session, section, page, query, revision]);

  function reset() {
    setData(undefined);
    setEditing(undefined);
    setError("");
    refresh(n => n + 1);
  }

  async function submit(action: string, body: object) {
    setBusy(true);
    setError("");
    try {
      const result = await request<Session | { saved: boolean }>(action, session?.token, body);
      if ("token" in result) {
        window.location.replace("/login");
        return;
      }
      reset();
    } catch (code) {
      if (code === 419 || code === 401) {
        reset();
        window.location.replace("/login");
        setError("انتهت الجلسة. يرجى إعادة المحاولة.");
      } else {
        setError(code === 429 ? "محاولات كثيرة. حاول بعد دقيقة." :
          code === 422 ? "تحقق من البيانات المدخلة." : offline);
      }
    } finally {
      setBusy(false);
    }
  }

  return <div className="min-h-screen text-ink">
    <header className="bg-brand-darker text-white">
      <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-5 px-5 py-5">
        <h1 className="me-auto text-xl font-bold">لوحة المكتب</h1>
        <ThemeToggle />
        <Link href="/">الموقع</Link>
        <a className="flex items-center gap-2" href={filament}>الإدارة المتقدمة <ExternalLink size={16}/></a>
        {session?.name && <button disabled={busy} className="flex gap-2" onClick={() => submit("logout", {})}>
          <LogOut size={18}/> خروج
        </button>}
      </div>
    </header>
    <div className="mx-auto max-w-6xl space-y-5 p-5">
      {error && <div role="alert" className="rounded-xl bg-red-50 p-4 text-red-800">{error}
        {!data && <button className="ms-4 underline" onClick={reset}>تحديث</button>}
      </div>}
      <>
          <h2 className="text-xl font-bold">أهلاً، {session.name}</h2>
          <BackgroundSettings initial={colors} token={session.token} />
          <nav className="grid grid-cols-2 gap-3 md:grid-cols-4">
            {tabs.map(([key, label, Icon]) => <button key={key} disabled={busy} aria-pressed={section === key}
              className={"flex flex-wrap items-center gap-3 rounded-2xl p-4 shadow-soft " + (section === key ? "bg-brand text-white" : "bg-white")}
              onClick={() => { setSection(key); setQuery(""); setPage(1); reset(); }}>
              <Icon size={21}/>{label}<b className="ms-auto text-xl">{data?.counts[key] ?? "—"}</b>
            </button>)}
          </nav>
          <form key={section} className="flex gap-2" onSubmit={e => {
            e.preventDefault(); setQuery(String(new FormData(e.currentTarget).get("q")).trim()); setPage(1); reset();
          }}>
            <input className={field + " flex-1"} name="q" aria-label="البحث" maxLength={100} defaultValue={query}
              placeholder={section === "leads" ? "الاسم أو الهاتف" : section === "projects" ? "عنوان المشروع" : "العنوان أو الرمز"}/>
            <button disabled={busy} className={button}>بحث</button>
          </form>
          {!data ? !error && "جارٍ التحميل…" : <div className="divide-y divide-line rounded-2xl bg-white px-5 shadow-soft">
            {!data.rows.length && <p className="py-8 text-center">لا توجد نتائج</p>}
            {data.rows.map(row => <article key={row.id} className="py-5">
              <div className="flex flex-wrap items-center gap-4">
                {section === "properties" && <PropertyPhoto row={row} />}
                <div className="me-auto min-w-0 flex-1 basis-36 break-words">
                  <h3 className="font-bold">{row.title || row.name || "استفسار"}</h3>
                  {section === "leads" ? <>
                    <a dir="ltr" className="text-brand underline" href={"tel:" + row.phone}>{row.phone}</a>
                    <p>{row.property?.title || row.project?.title || row.vehicle?.title}</p>
                    <p className="whitespace-pre-wrap">{row.message}</p>
                  </> : <p className="text-sm text-slate-500">{row.code} · {row.views_count} مشاهدة · {row.is_published ? "منشور" : "مسودة"} {row.is_featured && "★"}</p>}
                </div>
                <span className="rounded-full bg-brand-soft px-3 py-1 text-sm text-brand">{data.statuses[row.status]}</span>
                <button className={field} disabled={busy} onClick={() => setEditing(editing?.id === row.id ? undefined : row)}>
                  {editing?.id === row.id ? "إلغاء" : "تعديل"}
                </button>
              </div>
              {editing?.id === row.id && <form className="mt-4 flex flex-wrap items-center gap-4 rounded-xl bg-sand p-4"
                onSubmit={e => {
                  e.preventDefault();
                  const form = new FormData(e.currentTarget);
                  const body = section === "leads" ? { notes: form.get("notes") } : {
                    is_featured: form.has("featured"), is_published: form.has("published"), is_archived: form.has("archive"),
                  };
                  void submit(section + "/" + row.id, { ...body, status: editing.status });
                }}>
                <select aria-label="الحالة" className={field} value={editing.status} onChange={e => setEditing({...editing, status: e.target.value})}>
                  {Object.entries(data.statuses).map(([value,label]) => <option key={value} value={value}>{label}</option>)}
                </select>
                {section === "leads" ? <textarea className={field + " w-full"} aria-label="ملاحظات" placeholder="ملاحظات المتابعة" name="notes" maxLength={5000} defaultValue={row.notes ?? ""}/> : <>
                  <label><input type="checkbox" name="published" defaultChecked={row.is_published}/> منشور</label>
                  <label><input type="checkbox" name="featured" defaultChecked={row.is_featured}/> مميز</label>
                  {editing.status === "sold" && <label><input type="checkbox" name="archive" defaultChecked={row.is_archived}/> عرض في إنجازاتنا</label>}
                </>}
                <button disabled={busy} className={button}>حفظ</button>
              </form>}
            </article>)}
            {data.pages > 1 && <div className="flex justify-center gap-5 py-4">
              <button disabled={busy || page === 1} onClick={() => { setPage(page-1); reset(); }}>السابق</button>
              <span>{page} / {data.pages}</span>
              <button disabled={busy || page >= data.pages} onClick={() => { setPage(page+1); reset(); }}>التالي</button>
            </div>}
          </div>}
        </>
    </div>
  </div>;
}
