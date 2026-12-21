import getFlexiblePage from "@/lib/getFlexiblePage";
import getPopOutData from "@/lib/getPopOutData";
import FlexiblePageClient from "@/components/Templates/FlexiblePageClient";
import CTA from "@/components/CTA";
import getFooterData from "@/lib/getFooterData";
import getNewsItems from "@/lib/getNewsItems";
import getNewsCategories from "@/lib/getNewsCategories";
import getNewsSectors from "@/lib/getNewsSectors";
import News from "@/components/News";
import getMeganavLinksLite from "@/lib/getMeganavLinksLite";
import getMeganavDataLite from "@/lib/getMeganavDataLite";

/** Shared News hub shell for /news and CMS preview (incl. legacy stories page id 1254). */
export default async function NewsPageView({ preview = false, pageId = "1573" }) {
  const [
    flexibleContent,
    popOutData,
    footerData,
    newsItems,
    newsCategories,
    newsSectors,
    meganavLinks,
    meganavData,
  ] = await Promise.all([
    getFlexiblePage(pageId, preview),
    getPopOutData(),
    getFooterData(),
    getNewsItems(preview),
    getNewsCategories(),
    getNewsSectors(),
    getMeganavLinksLite(),
    getMeganavDataLite(),
  ]);

  const ctaData = {
    copy: footerData.ctaCopy,
    title: footerData.ctaTitle,
    cta: footerData.cta,
  };

  return (
    <>
      <News
        newsItems={newsItems}
        newsCategories={newsCategories}
        newsSectors={newsSectors}
      />
      <FlexiblePageClient
        flexibleContent={flexibleContent}
        popOutData={popOutData}
        fixedHeader={false}
        meganavLinks={meganavLinks}
        meganavData={meganavData}
      />
      <CTA data={ctaData} imageHoverZoom={false} />
    </>
  );
}
