/**
 * اشتقاق ألوان الهوية البصرية من اللونين الأساسي والثانوي المخزنين في إعدادات المكتب،
 * وحقنها كمتغيرات CSS على عنصر <html> (لتعمل مع Tailwind v4 عبر bg-brand و text-accent ...).
 */

function normalizeHex(input: string | null | undefined, fallback: string): string {
  const value = (input || "").trim();

  if (/^#[0-9a-fA-F]{6}$/.test(value)) return value.toLowerCase();
  if (/^#[0-9a-fA-F]{3}$/.test(value)) {
    return (
      "#" +
      value
        .slice(1)
        .split("")
        .map((c) => c + c)
        .join("")
        .toLowerCase()
    );
  }

  return fallback;
}

function hexToRgb(hex: string): [number, number, number] {
  const clean = hex.replace("#", "");

  return [
    parseInt(clean.slice(0, 2), 16),
    parseInt(clean.slice(2, 4), 16),
    parseInt(clean.slice(4, 6), 16),
  ];
}

function rgbToHex(rgb: [number, number, number]): string {
  return (
    "#" +
    rgb
      .map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, "0"))
      .join("")
  );
}

/** مزج لونين: weight هي نسبة اللون الثاني (0..1) */
export function mixHex(base: string, other: string, weight: number): string {
  const a = hexToRgb(base);
  const b = hexToRgb(other);

  return rgbToHex([
    a[0] * (1 - weight) + b[0] * weight,
    a[1] * (1 - weight) + b[1] * weight,
    a[2] * (1 - weight) + b[2] * weight,
  ]);
}

function luminance(hex: string) {
  const [r, g, b] = hexToRgb(hex).map(channel => {
    const value = channel / 255;
    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function pageColorVars(light?: string, dark?: string): Record<string, string> {
  const vars: Record<string, string> = {};
  for (const [mode, bg] of [
    ["light", normalizeHex(light, "#f7f4ee")],
    ["dark", normalizeHex(dark, "#101918")],
  ]) {
    const level = luminance(bg);
    const blackContrast = (level + 0.05) / 0.05;
    const whiteContrast = 1.05 / (level + 0.05);
    const ink = blackContrast >= whiteContrast ? "#000000" : "#ffffff";
    vars[`--page-${mode}`] = bg;
    vars[`--page-${mode}-ink`] = ink;
    vars[`--page-${mode}-rgb`] = hexToRgb(ink).join(" ");
  }
  return vars;
}

export function buildThemeVars(primaryColor: string | null | undefined, accentColor: string | null | undefined, light?: string, dark?: string) {
  const brand = normalizeHex(primaryColor, "#0b5d4e");
  const accent = normalizeHex(accentColor, "#c8963e");
  const accentsDark = "#14231f";

  return {
    ...pageColorVars(light, dark),
    "--brand": brand,
    "--brand-rgb": hexToRgb(brand).join(" "),
    "--brand-dark": mixHex(brand, "#000000", 0.22),
    "--brand-darker": mixHex(brand, "#000000", 0.42),
    "--brand-soft": mixHex(brand, "#ffffff", 0.92),
    "--brand-tint": mixHex(brand, "#ffffff", 0.84),
    "--brand-muted": mixHex(brand, "#ffffff", 0.62),
    "--accent": accent,
    "--accent-rgb": hexToRgb(accent).join(" "),
    "--accent-dark": mixHex(accent, "#000000", 0.2),
    "--accent-soft": mixHex(accent, "#ffffff", 0.86),
    "--ink": accentsDark,
    "--ink-rgb": hexToRgb(accentsDark).join(" "),
  } as Record<string, string>;
}
