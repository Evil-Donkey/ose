import fetchAPI from "./api";

const NEWS_NODE_CORE = `
  title
  slug
  databaseId
  date
  content(format: RENDERED)
  news {
    shortDescription
    externalUrl
    thumbnailImage {
      altText
      caption
      mediaItemUrl
    }
  }
  featuredImage {
    node {
      altText
      caption
      mediaItemUrl
    }
  }
  categories {
    nodes {
      id
      name
      slug
    }
  }
`;

const NEWS_NODE_EXTENDED = `
  ${NEWS_NODE_CORE}
  isStory
  isFeatured
  story {
    cardExcerpt
  }
  newsSectors {
    nodes {
      id
      name
      slug
    }
  }
`;

const NEWS_ITEMS_PAGE_QUERY = `
  query NewsPage($first: Int!, $after: String) {
    posts(first: $first, after: $after) {
      pageInfo {
        hasNextPage
        endCursor
      }
      nodes {
        ${NEWS_NODE_EXTENDED}
      }
    }
  }
`;

const NEWS_ITEMS_PAGE_FALLBACK_QUERY = `
  query NewsPageFallback($first: Int!, $after: String) {
    posts(first: $first, after: $after) {
      pageInfo {
        hasNextPage
        endCursor
      }
      nodes {
        ${NEWS_NODE_CORE}
      }
    }
  }
`;

const BATCH_SIZE = 100; // WPGraphQL default max unless raised on the CMS
const HARD_CAP = 10000;

function normaliseNodes(nodes) {
  return (nodes || []).map((node) => ({
    ...node,
    isStory: Boolean(node?.isStory),
    isFeatured: Boolean(node?.isFeatured),
    newsSectors: node?.newsSectors || { nodes: [] },
  }));
}

async function fetchAllPosts(query, preview) {
  const allItems = [];
  let hasNextPage = true;
  let after = null;

  while (hasNextPage) {
    const data = await fetchAPI(query, {
      preview,
      variables: { first: BATCH_SIZE, after },
    });

    if (data === null) {
      return null;
    }

    const connection = data?.posts;
    if (!connection) {
      break;
    }

    const { nodes, pageInfo } = connection;
    if (nodes?.length) {
      allItems.push(...nodes);
    }

    hasNextPage = Boolean(pageInfo?.hasNextPage);
    after = pageInfo?.endCursor || null;

    if (allItems.length >= HARD_CAP) {
      console.warn("[getNewsItems] Reached hard cap, stopping pagination");
      break;
    }

    // Guard against a stuck cursor
    if (hasNextPage && !after) {
      break;
    }
  }

  return allItems;
}

export default async function getNewsItems(preview = false) {
  let nodes = await fetchAllPosts(NEWS_ITEMS_PAGE_QUERY, preview);

  // Schema without isStory / newsSectors — retry with core fields only
  if (nodes === null) {
    nodes = await fetchAllPosts(NEWS_ITEMS_PAGE_FALLBACK_QUERY, preview);
  }

  const isBuildPhase = process.env.NEXT_PHASE === "phase-production-build";
  if (!preview && !isBuildPhase && nodes === null) {
    throw new Error("CMS_FETCH_FAILED: news items list");
  }

  return normaliseNodes(nodes || []);
}
