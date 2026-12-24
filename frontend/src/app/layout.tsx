import { DesignHeader, DesignFooter, StoreDesign } from "@/components/StoreDesign";
import { StoreProvider } from "@/components/StoreLink";
import { storefront,agencyUrl } from "@/lib/agency";
import type { Metadata, Viewport } from "next";
import type { CSSProperties, ReactNode } from "react";
import "./globals.css";
import "./designs.css";
import "./storefronts.css";
import { getSite } from "@/lib/api";
import { buildThemeVars } from "@/lib/theme";
import { AppProviders } from "@/components/AppProviders";
import { SiteHeader } from "@/components/SiteHeader";
import { SiteFooter } from "@/components/SiteFooter";
import { CompareBar } from "@/components/CompareBar";
import PublicOnly from "./PublicOnly";

export async function generateMetadata(): Promise<Metadata> {
  const { settings: s } = await getSite();
  const title = s.meta_title || `${s.office_name} | ${s.office_tagline || ""}`;
  const description = s.meta_description || s.office_tagline || undefined;

  return {
    metadataBase: new URL(await agencyUrl()),
    title: {
      default: title,
      template: `%s | ${s.office_name}`,
    },
    description,
    applicationName: s.office_name,
    keywords: ["عقارات سوريا", "شقق للبيع", "عقارات دمشق", "مكتب عقاري", "للإيجار", "طابو أخضر", s.office_name],
    openGraph: {
      type: "website",
      locale: "ar_SY",
      siteName: s.office_name,
      title,
      description,
      images: s.office_logo ? [{ url: s.office_logo }] : undefined,
    },
    twitter: {
      card: "summary_large_image",
      title,
      description,
    },
    robots: { index: !(await storefront()).prefix.startsWith("/preview/"), follow: true },
    icons: { icon: "/favicon.ico" },
  };
}

export async function generateViewport(): Promise<Viewport> {
  const { settings: s } = await getSite();

  return {
    width: "device-width",
    initialScale: 1,
    themeColor: s.primary_color || "#0b5d4e",
  };
}

export default async function RootLayout({ children }: Readonly<{ children: ReactNode }>) {
  const {demo,prefix}=await storefront();
  const site = await getSite();
  const design=site.settings.design||"classic";
  const premium=design==="luxury";
  const modern=design==="modern";
  const login=prefix&&!demo?"https://office-"+prefix.slice(1)+"."+process.env.PLATFORM_DOMAIN+"/login":"/login";
  const { settings } = site;
  const themeVars = buildThemeVars(premium?"#785827":modern?"#354bc6":settings.primary_color,
    premium?"#cfac68":modern?"#10ab8a":settings.accent_color,
    modern?"#f5f8ff":settings.background_color, settings.dark_background_color) as CSSProperties;

  return (
    <html data-prefix={prefix} data-design={design} lang="ar" dir="rtl" style={themeVars} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: `(() => {
          let mode;
          try { mode = localStorage.getItem("aqar-theme"); } catch {}
          document.documentElement.dataset.theme = mode === "light" || mode === "dark"
            ? mode : document.documentElement.dataset.design==="modern" ? "light" : matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
        })();` }} />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        {/* eslint-disable-next-line @next/next/no-page-custom-font */}
        <link
          href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet"
        />
      </head>
      <body className="flex min-h-screen flex-col antialiased">
        <StoreProvider prefix={prefix}><AppProviders prefix={prefix}><StoreDesign design={design}>
          {demo && demo!=="platform"&&<div className="preview-bar">معاينة ببيانات تجريبية · <a href={String("/#designs")}>العودة إلى التصاميم</a></div>}
          <PublicOnly>{premium||modern?<DesignHeader s={settings}/>:demo!=="platform"&&<SiteHeader settings={settings} />}</PublicOnly>
          <main className="flex-1">{children}</main>
          <PublicOnly>
          {premium||modern?<DesignFooter s={settings} login={demo?"/#designs":login}/>:demo!=="platform"&&<SiteFooter site={site} login={demo?"/#designs":login} />}
          <CompareBar />
          </PublicOnly>
        </StoreDesign></AppProviders></StoreProvider>
      </body>
    </html>
  );
}
