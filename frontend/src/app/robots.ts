import { agencyUrl } from "@/lib/agency";
import type { MetadataRoute } from "next";


export default async function robots(): Promise<MetadataRoute.Robots> {
  const base = await agencyUrl();

  return {
    rules: [
      {
        userAgent: "*",
        allow: "/",
        disallow: ["/admin", "/login", "/api/", "/compare", "/favorites"],
      },
    ],
    sitemap: `${base}/sitemap.xml`,
    host: base,
  };
}
