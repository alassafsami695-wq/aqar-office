"use client";

import { Moon, Sun } from "lucide-react";
import { useEffect } from "react";

const key = "aqar-theme";

function applyTheme(value: string | null) {
  const dark = value === "dark" || (value !== "light" && matchMedia("(prefers-color-scheme: dark)").matches);
  document.documentElement.dataset.theme = dark ? "dark" : "light";
}

export function ThemeToggle() {
  useEffect(() => {
    const media = matchMedia("(prefers-color-scheme: dark)");
    function sync() {
      try { applyTheme(localStorage.getItem(key)); }
      catch { applyTheme(null); }
    }
    function onStorage(event: StorageEvent) {
      if (event.key === key || event.key === null) sync();
    }
    media.addEventListener("change", sync);
    window.addEventListener("storage", onStorage);
    return () => {
      media.removeEventListener("change", sync);
      window.removeEventListener("storage", onStorage);
    };
  }, []);

  function toggle() {
    const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
    applyTheme(next);
    try { localStorage.setItem(key, next); } catch { /* Storage may be blocked. */ }
  }

  return (
    <button type="button" onClick={toggle} className="theme-toggle grid size-10 shrink-0 place-items-center rounded-xl border border-current/20 transition-colors hover:bg-current/10 focus-visible:outline-2">
      <span className="theme-moon"><Moon size={19} /><span className="sr-only">تفعيل الوضع الليلي</span></span>
      <span className="theme-sun"><Sun size={20} /><span className="sr-only">تفعيل الوضع النهاري</span></span>
    </button>
  );
}
