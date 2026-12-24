import { notFound } from "next/navigation";
import { sectionEnabled } from "@/lib/sections";
import type { Metadata } from "next";
import { getSite, getProperties, getProjects } from "@/lib/api";
import { PageHeader } from "@/components/Breadcrumbs";
import { MapExplorer } from "@/components/MapExplorer";

export const metadata: Metadata = {
  title: "البحث عن العقارات على الخريطة",
  description:
    "استكشف العقارات والمشاريع العقارية المتاحة في سوريا على خريطة تفاعلية، وصفِّ النتائج حسب نوع العرض ونوع العقار والمحافظة.",
};

export const revalidate = 300;

export default async function MapPage() {
  const [site, properties, projects] = await Promise.all([
    getSite(),
    getProperties({ per_page: 48 }),
    getProjects({ per_page: 36 }),
  ]);
  if (!sectionEnabled(site.settings, "/map")) notFound();

  return (
    <>
      <PageHeader
        title="البحث على الخريطة"
        description="استكشف العقارات والمشاريع على خريطة تفاعلية: قرّب على المنطقة التي تهمك، اضغط على العلامة لعرض ملخص العقار، أو صفِّ النتائج حسب نوع العرض ونوع العقار والمحافظة."
        crumbs={[{ label: "البحث على الخريطة" }]}
      />

      <section className="store-map section !pt-8">
        <div className="container-app">
          <MapExplorer
            filters={site.filters}
            initialProperties={properties.data}
            initialProjects={projects.data}
          />
        </div>
      </section>
    </>
  );
}
