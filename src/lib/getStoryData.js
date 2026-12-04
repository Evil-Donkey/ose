import fetchAPI from "./api";

const POST_FLEXIBLE = `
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

const CPT_FLEXIBLE = `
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

const POST_STORY_DATA_QUERY = `
  query StoryPostData($id: ID!) {
    post(id: $id, idType: DATABASE_ID) {
      isStory
      story {
        flexibleContent {
          ${POST_FLEXIBLE}
        }
      }
    }
  }
`;

const CPT_STORY_DATA_QUERY = `
  query Story($id: ID!) {
    story(id: $id, idType: DATABASE_ID) {
      story {
        flexibleContent {
          ${CPT_FLEXIBLE}
        }
      }
    }
  }
`;

const CPT_STORY_BY_SLUG_QUERY = `
  query StoryBySlug($slug: ID!) {
    story(id: $slug, idType: URI) {
      story {
        flexibleContent {
          ${CPT_FLEXIBLE}
        }
      }
    }
  }
`;

const EMPTY_STORY_DATA = {
  flexibleContent: [],
};

/**
 * Story flexible blocks from unified Post (Post_Story_*), with legacy CPT fallback.
 */
export default async function getStoryData(id, preview = false, slugHint = null) {
  const postData = await fetchAPI(POST_STORY_DATA_QUERY, {
    variables: { id: String(id) },
    preview,
  });

  if (postData?.post?.isStory && postData.post.story?.flexibleContent?.length) {
    return postData.post.story;
  }

  if (slugHint) {
    const bySlug = await fetchAPI(CPT_STORY_BY_SLUG_QUERY, {
      variables: { slug: slugHint },
      preview,
    });
    if (bySlug?.story?.story?.flexibleContent?.length) {
      return bySlug.story.story;
    }
  }

  const cptData = await fetchAPI(CPT_STORY_DATA_QUERY, {
    variables: { id: String(id) },
    preview,
  });
  return cptData?.story?.story || EMPTY_STORY_DATA;
}
