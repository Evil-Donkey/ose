import getNewsItems from "./getNewsItems";
import fetchAPI from "./api";

const LEGACY_STORIES_QUERY = `
  query Stories {
    stories(first: 1000, where: {orderby: {field: MENU_ORDER, order: ASC}}) {
      nodes {
        title
        slug
        databaseId
        menuOrder
        content(format: RENDERED)
        featuredImage {
          node {
            caption
            altText
            mediaItemUrl
          }
        }
        mobileFeaturedImage {
          mobileFeaturedImage {
            mediaItemUrl
            altText
            caption
          }
        }
        story {
          cardExcerpt
        }
        storiesTypes {
          nodes {
            id
            name
            slug
          }
        }
        storiesSectors {
          nodes {
            id
            name
            slug
          }
        }
      }
    }
  }
`;

/**
 * Story list for prev/next and any remaining story consumers.
 * Prefers unified News posts with isStory; falls back to legacy CPT.
 */
export default async function getStoriesItems(preview = false) {
  const posts = await getNewsItems(preview);
  const storyPosts = (posts || []).filter((p) => p.isStory);

  if (storyPosts.length > 0) {
    return storyPosts;
  }

  const data = await fetchAPI(LEGACY_STORIES_QUERY, { preview });
  const isBuildPhase = process.env.NEXT_PHASE === "phase-production-build";
  if (!preview && !isBuildPhase && data === null) {
    throw new Error("CMS_FETCH_FAILED: stories list");
  }

  return data?.stories?.nodes || [];
}
