import fetchAPI from "./api";

/** Primary tags for the unified News hub filters (exclude Uncategorized / legacy noise). */
const PRIMARY_CATEGORY_SLUGS = new Set([
  "ose-news",
  "portfolio-news",
  "ecosystem-news",
  "spotlight",
  "thought-leadership",
]);

const NEWS_CATEGORIES_QUERY = `
  query NewsCategories {
    categories(first: 100) {
      nodes {
        id
        name
        slug
      }
    }
  }
`;

export default async function getNewsCategories() {
  const data = await fetchAPI(NEWS_CATEGORIES_QUERY);
  const nodes = data?.categories?.nodes || [];
  const primary = nodes.filter((c) => PRIMARY_CATEGORY_SLUGS.has(c.slug));
  // Prefer curated list; if CMS terms not seeded yet, fall back (minus uncategorized)
  if (primary.length > 0) return primary;
  return nodes.filter((c) => c.slug !== "uncategorized");
}
