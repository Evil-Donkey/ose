const COLOUR_FALLBACKS = ["bg-white", "bg-blue-02", "bg-lightblue"];

/** Used when a news item has no featured / thumbnail image. */
export const NEWS_IMAGE_PLACEHOLDER = "/news-placeholder.jpg";

export function getPostImage(item) {
  return (
    item?.news?.thumbnailImage?.mediaItemUrl ||
    item?.featuredImage?.node?.mediaItemUrl ||
    NEWS_IMAGE_PLACEHOLDER
  );
}

export function getPostImageAlt(item) {
  return (
    item?.news?.thumbnailImage?.altText ||
    item?.featuredImage?.node?.altText ||
    item?.title ||
    ""
  );
}

export function getPostHref(item) {
  if (item?.news?.externalUrl) return item.news.externalUrl;
  if (item?.isStory) return `/stories/${item.slug}`;
  return `/news/${item.slug}`;
}

export function getPostTarget(item) {
  return item?.news?.externalUrl ? "_blank" : "_self";
}

export function getPrimaryCategory(item) {
  return item?.categories?.nodes?.[0]?.name || null;
}

export function getColourFallback(index) {
  return COLOUR_FALLBACKS[index % COLOUR_FALLBACKS.length];
}

export function sortByDateDesc(items) {
  return [...(items || [])].sort(
    (a, b) => new Date(b.date).getTime() - new Date(a.date).getTime()
  );
}
