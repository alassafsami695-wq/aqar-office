export function storePath(url:string) {
  return (typeof document === "undefined" ? "" : document.documentElement.dataset.prefix || "") + url;
}
