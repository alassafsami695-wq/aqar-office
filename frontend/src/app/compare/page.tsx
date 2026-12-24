import type { Metadata } from "next";
import { PageHeader } from "@/components/Breadcrumbs";
import { CompareTable } from "@/components/CompareTable";

export const metadata: Metadata = {
  title: "مقارنة العقارات",
  description: "قارن بين حتى 3 عقارات جنباً إلى جنب: السعر، المساحة، نوع الملكية، الإكساء، الطاقة والخدمات.",
  robots: { index: false, follow: true },
};

export default function ComparePage() {
  return (
    <>
      <PageHeader
        title="مقارنة العقارات"
        description="قارن بين العقارات التي أعجبتك في جدول واحد واضح: السعر، المساحة، نوع الملكية، الإكساء، الطاقة الشمسية، المياه، والمزيد — حتى 3 عقارات في آن واحد."
        crumbs={[{ label: "مقارنة العقارات" }]}
      />

      <section className="store-compare section !pt-8">
        <div className="container-app">
          <CompareTable />
        </div>
      </section>
    </>
  );
}
