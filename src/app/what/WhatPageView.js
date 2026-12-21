import getFlexiblePage from "@/lib/getFlexiblePage";
import getPopOutData from "@/lib/getPopOutData";
import FlexiblePageClient from "@/components/Templates/FlexiblePageClient";
import CTA from "@/components/CTA";
import getFooterData from "@/lib/getFooterData";
import getMeganavLinksLite from "@/lib/getMeganavLinksLite";
import getMeganavDataLite from "@/lib/getMeganavDataLite";
import getTeamMembers from "@/lib/getTeamMembers";
import getFounders from "@/lib/getFounders";
import { hasTeamComponent, hasFoundersComponent } from "@/lib/checkFlexibleComponents";

export const LIVE_WHAT_PAGE_ID = "4349";
export const WHAT_CLONE_PAGE_ID = "5547";

/** Shared What page shell for /what and CMS preview of the cloned test page. */
export default async function WhatPageView({
  preview = false,
  pageId = LIVE_WHAT_PAGE_ID,
}) {
  const [flexibleContent, popOutData, footerData, meganavLinks, meganavData] = await Promise.all([
    getFlexiblePage(pageId, preview),
    getPopOutData(),
    getFooterData(),
    getMeganavLinksLite(),
    getMeganavDataLite()
  ]);

  // Conditionally fetch team/founders data if components are present
  const teamData = hasTeamComponent(flexibleContent) ? await getTeamMembers(preview) : null;
  const foundersData = hasFoundersComponent(flexibleContent) ? await getFounders(preview) : null;

  const ctaData = {
    copy: footerData.ctaCopy,
    title: footerData.ctaTitle,
    cta: footerData.cta
  };

  return (
    <FlexiblePageClient 
      flexibleContent={flexibleContent} 
      popOutData={popOutData}
      meganavLinks={meganavLinks}
      meganavData={meganavData}
      teamData={teamData}
      foundersData={foundersData}
    >
      <CTA data={ctaData} />
    </FlexiblePageClient>
  );
}

/** Preview wrapper so the cloned test page (5547) uses the What layout, not the generic fallback. */
export function WhatClonePageView({ preview = false }) {
  return <WhatPageView preview={preview} pageId={WHAT_CLONE_PAGE_ID} />;
}
