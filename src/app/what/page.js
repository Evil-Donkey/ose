import generateMetadataFromLib from "@/lib/generateMetadata";
import WhatPageView, { LIVE_WHAT_PAGE_ID } from "./WhatPageView";

export async function generateMetadata() {
  return await generateMetadataFromLib(LIVE_WHAT_PAGE_ID);
}

export default async function WhatPage() {
  return <WhatPageView preview={false} pageId={LIVE_WHAT_PAGE_ID} />;
}
