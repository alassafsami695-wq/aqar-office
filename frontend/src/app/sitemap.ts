import { sectionEnabled } from "@/lib/sections";
import { agencyUrl } from "@/lib/agency";
import { agencyHeaders } from "@/lib/agency";
import type { MetadataRoute } from "next";
import { API_URL, REVALIDATE, getSite } from "@/lib/api";


interface SitemapData {
  properties: { code: string; slug: string; is_archived: boolean; updated_at: string | null }[];
  projects: { slug: string; updated_at: string | null }[];
  vehicles: { code: string; slug: string; is_archived: boolean; updated_at: string | null }[];
}

const EMPTY_SITEMAP: SitemapData = { properties: [], projects: [], vehicles: [] };

async function getSitemapData(): Promise<SitemapData> {
  const tenant = await agencyHeaders();
  try {
    const res = await fetch(`${API_URL}/api/v1/sitemap-data`, {
      headers: { ...tenant, Accept: "application/json" },
      redirect: "error",
      ...(process.env.PLATFORM_PROXY_KEY ? { cache: "no-store" as const } : { next: { revalidate: REVALIDATE } }),
    });
    if (!res.ok) return EMPTY_SITEMAP;
    const json = (await res.json()) as { data?: SitemapData };
    return {
      properties: Array.isArray(json.data?.properties) ? json.data.properties : [],
      projects: Array.isArray(json.data?.projects) ? json.data.projects : [],
      vehicles: Array.isArray(json.data?.vehicles) ? json.data.vehicles : [],
    };
  } catch {
    return EMPTY_SITEMAP;
  }
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const base = await agencyUrl();
  const now = new Date();
  if ((await getSite()).settings.design==="platform") return [{url:base}];
  const [data, { settings }] = await Promise.all([getSitemapData(), getSite()]);

  const staticRoutes: { path: string; priority: number; freq: "daily" | "weekly" | "monthly" }[] = [
    { path: "/", priority: 1, freq: "daily" },
    { path: "/properties", priority: 0.9, freq: "daily" },
    { path: "/cars", priority: 0.9, freq: "daily" },
    { path: "/cars/sold", priority: 0.5, freq: "weekly" },
    { path: "/map", priority: 0.7, freq: "weekly" },
    { path: "/projects", priority: 0.8, freq: "weekly" },
    { path: "/diaspora", priority: 0.8, freq: "weekly" },
    { path: "/sold", priority: 0.6, freq: "weekly" },
    { path: "/about", priority: 0.6, freq: "monthly" },
    { path: "/contact", priority: 0.7, freq: "monthly" },
  ];

  return [
    ...staticRoutes.filter(({ path }) => sectionEnabled(settings, path)).map((r) => ({
      url: `${base}${r.path}`,
      lastModified: now,
      changeFrequency: r.freq,
      priority: r.priority,
    })),
    ...data.properties
      .filter((p) => Boolean(p.code))
      .map((p) => ({
        url: `${base}/property/${encodeURIComponent(p.code)}`,
        lastModified: p.updated_at ? new Date(p.updated_at) : now,
        changeFrequency: "weekly" as const,
        priority: p.is_archived ? 0.4 : 0.8,
      })),
    ...data.projects
      .filter((p) => Boolean(p.slug))
      .map((p) => ({
        url: `${base}/projects/${encodeURIComponent(p.slug)}`,
        lastModified: p.updated_at ? new Date(p.updated_at) : now,
        changeFrequency: "weekly" as const,
        priority: 0.7,
      })),
    ...data.vehicles
      .filter((v) => Boolean(v.code))
      .map((v) => ({
        url: `${base}/car/${encodeURIComponent(v.code)}`,
        lastModified: v.updated_at ? new Date(v.updated_at) : now,
        changeFrequency: "weekly" as const,
        priority: v.is_archived ? 0.4 : 0.8,
      })),
  ];
}
