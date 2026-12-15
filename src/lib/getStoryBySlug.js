import fetchAPI from "./api";

const POST_STORY_FLEXIBLE = `
  ... on Post_Story_FlexibleContent_CopyBlock {
    copy
    fieldGroupName
  }
  ... on Post_Story_FlexibleContent_ImageBlock {
    fieldGroupName
    fullWidth
    image {
      caption
      altText
      mediaItemUrl
      mediaDetails {
        height
        width
      }
    }
  }
  ... on Post_Story_FlexibleContent_QuoteBlock {
    author
    fieldGroupName
    quote
  }
`;

const CPT_STORY_FLEXIBLE = `
  ... on Story_Story_FlexibleContent_CopyBlock {
    copy
    fieldGroupName
  }
  ... on Story_Story_FlexibleContent_ImageBlock {
    fieldGroupName
    fullWidth
    image {
      caption
      altText
      mediaItemUrl
      mediaDetails {
        height
        width
      }
    }
  }
  ... on Story_Story_FlexibleContent_QuoteBlock {
    author
    fieldGroupName
    quote
  }
`;

const POST_STORY_FIELDS = `
  databaseId
  title(format: RENDERED)
  slug
  content(format: RENDERED)
  isStory
  featuredImage {
    node {
      caption
      altText
      mediaItemUrl
    }
  }
  story {
    cardExcerpt
    flexibleContent {
      ${POST_STORY_FLEXIBLE}
    }
  }
`;

const CPT_STORY_FIELDS = `
  databaseId
  title(format: RENDERED)
  slug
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
    flexibleContent {
      ${CPT_STORY_FLEXIBLE}
    }
  }
`;

const POST_BY_SLUG_QUERY = `
  query StoryPostBySlug($slug: ID!) {
    post(id: $slug, idType: SLUG) { ${POST_STORY_FIELDS} }
  }
`;

const POST_BY_ID_QUERY = `
  query StoryPostById($id: ID!, $asPreview: Boolean!) {
    post(id: $id, idType: DATABASE_ID, asPreview: $asPreview) { ${POST_STORY_FIELDS} }
  }
`;

const CPT_BY_SLUG_QUERY = `
  query StoryBySlug($slug: ID!) {
    story(id: $slug, idType: URI) { ${CPT_STORY_FIELDS} }
  }
`;

const CPT_BY_ID_QUERY = `
  query StoryById($id: ID!, $asPreview: Boolean!) {
    story(id: $id, idType: DATABASE_ID, asPreview: $asPreview) { ${CPT_STORY_FIELDS} }
  }
`;

/** Mobile hero field group is not on Post yet — optional overlay from legacy CPT. */
const CPT_MOBILE_BY_SLUG_QUERY = `
  query StoryMobileBySlug($slug: ID!) {
    story(id: $slug, idType: URI) {
      mobileFeaturedImage {
        mobileFeaturedImage {
          mediaItemUrl
          altText
          caption
        }
      }
    }
  }
`;

function isBuildPhase() {
  return process.env.NEXT_PHASE === "phase-production-build";
}

/**
 * Resolve a Story for /stories/[slug].
 * Prefers unified News posts (isStory) with Post_Story_* flexible blocks.
 * Falls back to legacy stories CPT; optionally merges mobile hero from CPT.
 */
export default async function getStoryBySlug(slugOrId, { preview = true } = {}) {
  const idMatch = typeof slugOrId === "string" && slugOrId.match(/^(?:id|draft)-(\d+)$/);

  if (idMatch) {
    const postData = await fetchAPI(POST_BY_ID_QUERY, {
      variables: { id: idMatch[1], asPreview: preview },
      preview,
    });
    if (!preview && !isBuildPhase() && postData === null) {
      throw new Error(`CMS_FETCH_FAILED: story post id ${idMatch[1]}`);
    }
    if (postData?.post?.isStory) {
      const post = postData.post;
      if (post.slug) {
        const mobileData = await fetchAPI(CPT_MOBILE_BY_SLUG_QUERY, {
          variables: { slug: post.slug },
          preview,
        });
        if (mobileData?.story?.mobileFeaturedImage) {
          return {
            ...post,
            mobileFeaturedImage: mobileData.story.mobileFeaturedImage,
          };
        }
      }
      return post;
    }

    const cptData = await fetchAPI(CPT_BY_ID_QUERY, {
      variables: { id: idMatch[1], asPreview: preview },
      preview,
    });
    if (!preview && !isBuildPhase() && cptData === null && postData === null) {
      throw new Error(`CMS_FETCH_FAILED: story id ${idMatch[1]}`);
    }
    return cptData?.story ?? null;
  }

  const postData = await fetchAPI(POST_BY_SLUG_QUERY, {
    variables: { slug: slugOrId },
    preview,
  });
  if (!preview && !isBuildPhase() && postData === null) {
    throw new Error(`CMS_FETCH_FAILED: story post slug ${slugOrId}`);
  }

  if (postData?.post?.isStory) {
    const post = postData.post;
    const mobileData = await fetchAPI(CPT_MOBILE_BY_SLUG_QUERY, {
      variables: { slug: slugOrId },
      preview,
    });
    if (mobileData?.story?.mobileFeaturedImage) {
      return {
        ...post,
        mobileFeaturedImage: mobileData.story.mobileFeaturedImage,
      };
    }
    return post;
  }

  const cptData = await fetchAPI(CPT_BY_SLUG_QUERY, {
    variables: { slug: slugOrId },
    preview,
  });
  if (!preview && !isBuildPhase() && cptData === null && postData === null) {
    throw new Error(`CMS_FETCH_FAILED: story slug ${slugOrId}`);
  }
  return cptData?.story ?? null;
}
