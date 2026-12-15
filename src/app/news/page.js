import generateMetadataFromLib from "@/lib/generateMetadata";
import NewsPageView from "./NewsPageView";

export async function generateMetadata() {
  return await generateMetadataFromLib("1573");
}

export default async function NewsPage() {
  return <NewsPageView preview={false} pageId="1573" />;
}
