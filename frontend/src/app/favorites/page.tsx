import type { Metadata } from "next";
import { getSite } from "@/lib/api";
import { PageHeader } from "@/components/Breadcrumbs";
import { FavoritesList } from "@/components/FavoritesList";

export const metadata: Metadata = {
  title: "المفضلة",
  description: "العقارات التي حفظتها في مفضلتك للعودة إليها ومقارنتها لاحقاً.",
  robots: { index: false, follow: true },
};

export default async function FavoritesPage() {
  const { settings } = await getSite();

  return (
    <>
      <PageHeader
        title="العقارات المفضلة"
        description="العقارات التي حفظتها للعودة إليها لاحقاً — تُحفظ قائمتك في متصفح جهازك ولا تحتاج إلى تسجيل دخول."
        crumbs={[{ label: "المفضلة" }]}
      />

      <section className="store-favorites section !pt-8">
        <div className="container-app">
          <FavoritesList settings={settings} />
        </div>
      </section>
    </>
  );
}
