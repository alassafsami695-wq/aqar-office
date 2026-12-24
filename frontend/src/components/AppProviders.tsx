"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from "react";
import { Heart, Scale, CheckCircle2, Info, AlertTriangle } from "lucide-react";



export const MAX_COMPARE = 3;

type ToastTone = "success" | "info" | "warning";
interface ToastItem {
  id: number;
  message: string;
  tone: ToastTone;
}

interface AppContextValue {
  favorites: number[];
  compare: number[];
  ready: boolean;
  isFavorite: (id: number) => boolean;
  isCompared: (id: number) => boolean;
  toggleFavorite: (id: number, title?: string) => void;
  toggleCompare: (id: number, title?: string) => void;
  removeCompare: (id: number) => void;
  clearCompare: () => void;
  clearFavorites: () => void;
  notify: (message: string, tone?: ToastTone) => void;
}

const AppContext = createContext<AppContextValue | null>(null);

function readIds(key: string): number[] {
  try {
    const raw = window.localStorage.getItem(key);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed.map(Number).filter((n) => Number.isFinite(n)) : [];
  } catch {
    return [];
  }
}

export function AppProviders({ children,prefix="" }: { children: ReactNode;prefix?:string }) {
  const FAV_KEY = prefix+"aqar_favorites_v1";
  const CMP_KEY = prefix+"aqar_compare_v1";
  const [favorites, setFavorites] = useState<number[]>([]);
  const [compare, setCompare] = useState<number[]>([]);
  const [ready, setReady] = useState(false);
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const toastId = useRef(0);
  const timers = useRef<Map<number, ReturnType<typeof setTimeout>>>(new Map());

  useEffect(() => {
    setFavorites(readIds(FAV_KEY));
    setCompare(readIds(CMP_KEY).slice(0, MAX_COMPARE));
    setReady(true);
  }, [FAV_KEY, CMP_KEY]);

  useEffect(() => {
    if (!ready) return;
    try {
      window.localStorage.setItem(FAV_KEY, JSON.stringify(favorites));
    } catch {
      /* التخزين المحلي غير متاح */
    }
  }, [favorites, ready,FAV_KEY]);

  useEffect(() => {
    if (!ready) return;
    try {
      window.localStorage.setItem(CMP_KEY, JSON.stringify(compare));
    } catch {
      /* التخزين المحلي غير متاح */
    }
  }, [compare, ready,CMP_KEY]);

  // مزامنة بين تبويبات المتصفح
  useEffect(() => {
    const onStorage = (e: StorageEvent) => {
      if (e.key === FAV_KEY) setFavorites(readIds(FAV_KEY));
      if (e.key === CMP_KEY) setCompare(readIds(CMP_KEY).slice(0, MAX_COMPARE));
    };
    window.addEventListener("storage", onStorage);
    return () => window.removeEventListener("storage", onStorage);
  }, [FAV_KEY, CMP_KEY]);

  useEffect(() => {
    const map = timers.current;
    return () => {
      map.forEach((t) => clearTimeout(t));
    };
  }, []);

  const notify = useCallback((message: string, tone: ToastTone = "success") => {
    const id = ++toastId.current;
    setToasts((prev) => [...prev.slice(-2), { id, message, tone }]);
    const timer = setTimeout(() => {
      setToasts((prev) => prev.filter((t) => t.id !== id));
      timers.current.delete(id);
    }, 2800);
    timers.current.set(id, timer);
  }, []);

  const toggleFavorite = useCallback(
    (id: number, title?: string) => {
      setFavorites((prev) => {
        const exists = prev.includes(id);
        notify(
          exists ? "تمت إزالة العقار من المفضلة" : title ? `تمت إضافة «${title}» إلى المفضلة` : "تمت الإضافة إلى المفضلة",
          exists ? "info" : "success",
        );
        return exists ? prev.filter((x) => x !== id) : [...prev, id];
      });
    },
    [notify],
  );

  const toggleCompare = useCallback(
    (id: number, title?: string) => {
      setCompare((prev) => {
        if (prev.includes(id)) {
          notify("تمت إزالة العقار من المقارنة", "info");
          return prev.filter((x) => x !== id);
        }
        if (prev.length >= MAX_COMPARE) {
          notify(`يمكنك مقارنة ${MAX_COMPARE} عقارات كحد أقصى. أزل أحد العقارات أولاً.`, "warning");
          return prev;
        }
        notify(
          title ? `تمت إضافة «${title}» إلى المقارنة (${prev.length + 1}/${MAX_COMPARE})` : `تمت الإضافة إلى المقارنة (${prev.length + 1}/${MAX_COMPARE})`,
          "success",
        );
        return [...prev, id];
      });
    },
    [notify],
  );

  const removeCompare = useCallback((id: number) => {
    setCompare((prev) => prev.filter((x) => x !== id));
  }, []);

  const clearCompare = useCallback(() => {
    setCompare([]);
  }, []);

  const clearFavorites = useCallback(() => {
    setFavorites([]);
  }, []);

  const value = useMemo<AppContextValue>(
    () => ({
      favorites,
      compare,
      ready,
      isFavorite: (id) => favorites.includes(id),
      isCompared: (id) => compare.includes(id),
      toggleFavorite,
      toggleCompare,
      removeCompare,
      clearCompare,
      clearFavorites,
      notify,
    }),
    [favorites, compare, ready, toggleFavorite, toggleCompare, removeCompare, clearCompare, clearFavorites, notify],
  );

  return (
    <AppContext.Provider value={value}>
      {children}

      {/* التنبيهات */}
      <div className="pointer-events-none fixed inset-x-0 bottom-24 z-[1300] flex flex-col items-center gap-2 px-4 sm:bottom-8">
        {toasts.map((t) => (
          <div
            key={t.id}
            role="status"
            className="animate-toast pointer-events-auto flex max-w-md items-center gap-2.5 rounded-2xl bg-ink px-4 py-3 text-sm font-semibold text-white shadow-[0_18px_40px_-12px_rgb(0_0_0/0.5)]"
          >
            {t.tone === "success" && <CheckCircle2 className="size-5 shrink-0 text-emerald-400" />}
            {t.tone === "info" && <Info className="size-5 shrink-0 text-sky-400" />}
            {t.tone === "warning" && <AlertTriangle className="size-5 shrink-0 text-amber-400" />}
            <span>{t.message}</span>
          </div>
        ))}
      </div>
    </AppContext.Provider>
  );
}

export function useApp(): AppContextValue {
  const ctx = useContext(AppContext);
  if (!ctx) throw new Error("useApp must be used within AppProviders");
  return ctx;
}

/** زر المفضلة (قلب) — يُستخدم داخل بطاقات العقارات وصفحة التفاصيل */
export function FavoriteButton({
  id,
  title,
  variant = "floating",
  className = "",
}: {
  id: number;
  title?: string;
  variant?: "floating" | "inline" | "pill";
  className?: string;
}) {
  const { isFavorite, toggleFavorite, ready } = useApp();
  const active = ready && isFavorite(id);

  if (variant === "pill") {
    return (
      <button
        type="button"
        onClick={() => toggleFavorite(id, title)}
        aria-pressed={active}
        aria-label={active ? "إزالة من المفضلة" : "إضافة إلى المفضلة"}
        className={`btn ${active ? "btn-primary" : "btn-outline"} ${className}`}
      >
        <Heart className={`size-4 ${active ? "fill-current" : ""}`} />
        {active ? "في المفضلة" : "أضف للمفضلة"}
      </button>
    );
  }

  if (variant === "inline") {
    return (
      <button
        type="button"
        onClick={() => toggleFavorite(id, title)}
        aria-pressed={active}
        aria-label={active ? "إزالة من المفضلة" : "إضافة إلى المفضلة"}
        className={`inline-flex items-center gap-1.5 text-xs font-bold transition-colors ${active ? "text-rose-600" : "text-ink/60 hover:text-rose-600"} ${className}`}
      >
        <Heart className={`size-4 ${active ? "fill-current" : ""}`} />
        {active ? "محفوظ" : "حفظ"}
      </button>
    );
  }

  return (
    <button
      type="button"
      onClick={(e) => {
        e.preventDefault();
        e.stopPropagation();
        toggleFavorite(id, title);
      }}
      aria-pressed={active}
      aria-label={active ? "إزالة من المفضلة" : "إضافة إلى المفضلة"}
      title={active ? "إزالة من المفضلة" : "إضافة إلى المفضلة"}
      className={`grid size-9 place-items-center rounded-full bg-white/95 shadow-md backdrop-blur transition-all hover:scale-105 ${active ? "text-rose-600" : "text-ink/70 hover:text-rose-600"} ${className}`}
    >
      <Heart className={`size-[18px] ${active ? "fill-current" : ""}`} />
    </button>
  );
}

/** زر المقارنة (ميزان) — حتى 3 عقارات */
export function CompareButton({
  id,
  title,
  variant = "floating",
  className = "",
}: {
  id: number;
  title?: string;
  variant?: "floating" | "inline" | "pill";
  className?: string;
}) {
  const { isCompared, toggleCompare, ready } = useApp();
  const active = ready && isCompared(id);

  if (variant === "pill") {
    return (
      <button
        type="button"
        onClick={() => toggleCompare(id, title)}
        aria-pressed={active}
        aria-label={active ? "إزالة من المقارنة" : "إضافة إلى المقارنة"}
        className={`btn ${active ? "btn-dark" : "btn-outline"} ${className}`}
      >
        <Scale className="size-4" />
        {active ? "في المقارنة" : "أضف للمقارنة"}
      </button>
    );
  }

  if (variant === "inline") {
    return (
      <button
        type="button"
        onClick={() => toggleCompare(id, title)}
        aria-pressed={active}
        aria-label={active ? "إزالة من المقارنة" : "إضافة إلى المقارنة"}
        className={`inline-flex items-center gap-1.5 text-xs font-bold transition-colors ${active ? "text-brand" : "text-ink/60 hover:text-brand"} ${className}`}
      >
        <Scale className="size-4" />
        {active ? "في المقارنة" : "قارن"}
      </button>
    );
  }

  return (
    <button
      type="button"
      onClick={(e) => {
        e.preventDefault();
        e.stopPropagation();
        toggleCompare(id, title);
      }}
      aria-pressed={active}
      aria-label={active ? "إزالة من المقارنة" : "إضافة إلى المقارنة"}
      title={active ? "إزالة من المقارنة" : "إضافة إلى المقارنة"}
      className={`grid size-9 place-items-center rounded-full bg-white/95 shadow-md backdrop-blur transition-all hover:scale-105 ${active ? "bg-brand text-white" : "text-ink/70 hover:text-brand"} ${className}`}
    >
      <Scale className="size-[17px]" />
    </button>
  );
}
