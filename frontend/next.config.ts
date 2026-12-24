import type { NextConfig } from "next";

const API_URL = (process.env.API_URL || "http://127.0.0.1:8000").replace(/\/+$/, "");

const nextConfig: NextConfig = {
  poweredByHeader: false,
  // Preserve the internal origin when Next.js runs behind a loopback proxy.
  skipMiddlewareUrlNormalize: true,
  images: {
    unoptimized: Boolean(process.env.PLATFORM_PROXY_KEY),
    formats: ["image/webp"],
    minimumCacheTTL: 86400,
  },

  /**
   * تمرير طلبات الوسائط وواجهة الـ API إلى خادم Laravel،
   * ليعمل المتصفح (والـ fetch من جهة العميل) على نفس الأصل دون مشاكل CORS.
   */
  async rewrites() {
    if (process.env.PLATFORM_PROXY_KEY) return [];
    return [
      { source: "/office-api/:path*", destination: `${API_URL}/office-api/:path*` },
      { source: "/storage/:path*", destination: `${API_URL}/storage/:path*` },
      { source: "/api/v1/:path*", destination: `${API_URL}/api/v1/:path*` },
    ];
  },
};

export default nextConfig;
