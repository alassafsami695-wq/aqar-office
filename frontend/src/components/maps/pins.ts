import L from "leaflet";

const GLYPHS: Record<string, string> = {
  home: '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M12 2.6 2.4 10.8h2.9V21h5.1v-5.6h3.2V21h5.1V10.8h2.9L12 2.6z"/></svg>',
  building:
    '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M4 21V4.6L12 2l8 2.6V21h-5.2v-5H9.2v5H4zm5-11.4h2.1V7.4H9v2.2zm3.9 0H15V7.4h-2.1v2.2zM9 13.4h2.1v-2.2H9v2.2zm3.9 0H15v-2.2h-2.1v2.2z"/></svg>',
  office:
    '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M12 2 3 8.6V21h6.2v-5.4h5.6V21H21V8.6L12 2zm0 3.1 5.2 3.8H6.8L12 5.1z"/></svg>',
};

/** علامة دبوس مخصصة على شكل قطرة ملوّنة مع رمز داخلها */
export function pinIcon(color: string, glyph: keyof typeof GLYPHS | string = "home", size = 34): L.DivIcon {
  const inner = GLYPHS[glyph] || GLYPHS.home;

  return L.divIcon({
    className: "aqar-pin",
    html: `<div class="aqar-pin-inner" style="--pin-color:${color};width:${size}px;height:${size}px"><span>${inner}</span></div>`,
    iconSize: [size, size],
    iconAnchor: [size / 2, size],
    popupAnchor: [0, -size + 4],
  });
}

/** تهريب النصوص المستخدمة داخل HTML الخاص بالنوافذ المنبثقة */
export function esc(value: unknown): string {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

export const TILE_URL = "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png";
export const TILE_ATTRIBUTION =
  '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
