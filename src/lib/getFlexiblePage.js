import fetchAPI from "./api";

const FLEXIBLE_CONTENT_QUERY = `
  query getFlexiblePage($id: ID!, $asPreview: Boolean!) {
    page(id: $id, idType: DATABASE_ID, asPreview: $asPreview) {
      content(format: RENDERED)
      title(format: RENDERED)
      flexibleContent {
        fieldGroupName
        flexibleContent {
          ... on Page_Flexiblecontent_FlexibleContent_HeroVideo {
            fieldGroupName
            introMovie {
              mediaItemUrl
            }
            mobileMovie {
              mediaItemUrl
            }
            fullMovie {
              mediaItemUrl
            }
            desktopImage {
              mediaItemUrl
            }
            mobileImage {
              mediaItemUrl
            }
            headings {
              heading
            }
              copyOnTheLeft
              ctaLabel
              fullMovieVimeo
              introMovieMobileVimeo
              introMovieVimeo
          }
          ... on Page_Flexiblecontent_FlexibleContent_TitleAndCopy {
            copy
            sectionLabel
            fieldGroupName
            headings {
              heading
              position
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_FullScreenPanel {
            fieldGroupName
            sectionLabel
            mainTitle
            autoHeight
            heading
            copy
            ctaLabel
            ctaUrl
            darkOverlay
            backgroundImage {
              mediaItemUrl
              altText
              caption
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_InfographicMap {
            copy
            fieldGroupName
            heading
            headings {
              heading
              position
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_WhatWeDo {
            fieldGroupName
            sectionLabel
            stats {
              title
              copy
              credits
              stats {
                description
                postStat
                preStat
                statValue
              }
            }
            investorsHeading
            investorsDesktopImage {
              altText
              caption
              mediaItemUrl
              mediaDetails {
                height
                width
              }
            }
            investorsMobileImage {
              altText
              caption
              mediaItemUrl
              mediaDetails {
                height
                width
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Stats {
            fieldGroupName
            sectionLabel
            stats {
              fieldGroupName
              title
              stats {
                description
                postStat
                preStat
                statValue
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_InfographicEcosystem {
            copy
            fieldGroupName
            sectionLabel
            title
            spinoutDesktopImage {
              mediaItemUrl
              altText
              caption
              mediaDetails {
                height
                width
              }
            }
            spinoutMobileImage {
              mediaItemUrl
              altText
              caption
              mediaDetails {
                height
                width
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Expertise {
            fieldGroupName
            title
            sectionLabel
            headings {
              heading
              position
            }
            columns {
              copy
            }
            expertise {
              copy
              title
              who
              backgroundImage {
                mediaItemUrl
              }
              photo {
                altText
                caption
                mediaItemUrl
                mediaDetails {
                  height
                  width
                }
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Sectors {
            copy
            copyFullWidth
            fieldGroupName
            sectionLabel
            title
            headings {
              heading
            }
            sectors {
              copy
              title
              url
              icon
              image {
                mediaItemUrl
                mediaDetails {
                  height
                  width
                }
                altText
                caption
              }
              video {
                mediaItemUrl
              }
            }
            bottomHeading
            ctaLabel
            ctaUrl
          }
          ... on Page_Flexiblecontent_FlexibleContent_Portfolio {
            copy
            fieldGroupName
            sectionLabel
            portfolio {
              ... on Portfolio {
                id
                title(format: RENDERED)
                link
                uri
                featuredImage {
                  node {
                    altText
                    caption
                    mediaItemUrl
                    mediaDetails {
                      height
                      width
                    }
                  }
                }
                portfolioCategories {
                  nodes {
                    name
                    taxonomyName
                  }
                }
                portfolioFields {
                  authorName
                  portfolioTitle
                }
              }
            }
            title
          }
          ... on Page_Flexiblecontent_FlexibleContent_Cta {
            copy
            fieldGroupName
            sectionLabel
            title
            cta {
              smallTitle
              largeTitle
              copy
              ctaLabel
              ctaUrl
              modalForm
              backgroundImage {
                altText
                caption
                mediaDetails {
                  height
                  width
                }
                mediaItemUrl
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Story {
            fieldGroupName
            sectionLabel
            story {
              ... on Post {
                id
                slug
                content(format: RENDERED)
                title(format: RENDERED)
                uri
                isStory
                featuredImage {
                  node {
                    mediaItemUrl
                  }
                }
                story {
                  secondCopyBlock
                  author
                  quote
                  quoteImage {
                    mediaItemUrl
                    mediaDetails {
                      height
                      width
                    }
                    altText
                    caption
                  }
                }
              }
              ... on Story {
                id
                slug
                content(format: RENDERED)
                title(format: RENDERED)
                uri
                featuredImage {
                  node {
                    mediaItemUrl
                  }
                }
                story {
                  secondCopyBlock
                  author
                  quote
                  quoteImage {
                    mediaItemUrl
                    mediaDetails {
                      height
                      width
                    }
                    altText
                    caption
                  }
                }
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_OneColumnCopyAlternate {
            fieldGroupName
            sectionLabel
            backgroundMedia
            copy
            ctaLabel
            ctaLink {
              ... on Page {
                id
                link
                uri
              }
              ... on Portfolio {
                id
                link
                uri
              }
              ... on Post {
                __typename
                id
                link
                uri
                slug
                isStory
              }
            }
            heading
            headingSize
            copyLast
            subheading
            darkOverlay
            credits
            image {
              mediaItemUrl
              altText
              caption
            }
            imageMobile {
              mediaItemUrl
              altText
              caption
            }
            videoMp4 {
              mediaItemUrl
            }
            videoMp4Mobile {
              mediaItemUrl
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Stories {
            fieldGroupName
            sectionLabel
            stories {
              ... on Post {
                id
                slug
                content(format: RENDERED)
                title(format: RENDERED)
                link
                uri
                isStory
                featuredImage {
                  node {
                    altText
                    caption
                    mediaItemUrl
                  }
                }
                story {
                  cardExcerpt
                }
              }
              ... on Story {
                id
                slug
                content(format: RENDERED)
                title(format: RENDERED)
                link
                uri
                featuredImage {
                  node {
                    altText
                    caption
                    mediaItemUrl
                  }
                }
                story {
                  cardExcerpt
                }
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_News {
            fieldGroupName
            sectionLabel
            news {
              ... on Post {
                __typename
                id
                date
                link
                uri
                slug
                title(format: RENDERED)
                isStory
                news {
                  externalUrl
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
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_InspirationalQuotes {
            carousel
            fieldGroupName
            sectionLabel
            title
            ctaLabel
            ctaUrl
            quotes {
              author
              darkOverlay
              quoteOnTheRight
              quote
              image {
                altText
                caption
                mediaItemUrl
              }
              mobile {
                altText
                caption
                mediaItemUrl
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Cards {
            fieldGroupName
            sectionLabel
            title
            copy
            carousel
            tabs
            cards {
              description
              heading
              field
              bio
              image {
                altText
                caption
                mediaItemUrl
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Founders {
            fieldGroupName
            sectionLabel
            title
            copy
          }
          ... on Page_Flexiblecontent_FlexibleContent_FullPanelCarousel {
            fieldGroupName
            sectionLabel
            heading
            slides {
              copy
              accordionCopy
              accordionList {
                listItem
              }
              title
              imageOverlay
              backgroundImage {
                altText
                caption
                mediaItemUrl
              }
              backgroundImageMobile {
                altText
                caption
                mediaItemUrl
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_FullScreenList {
            fieldGroupName
            sectionLabel
            copy
            heading
            listCopy
            listPosition
            backgroundImage {
              altText
              caption
              mediaItemUrl
            }
            backgroundImageMobile {
              altText
              caption
              mediaItemUrl
            }
            list {
              description
              title
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Faqs {
            sectionLabel
            copy
            fieldGroupName
            title
            faqs {
              answer
              question
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Team {
            fieldGroupName
            sectionLabel
          }
          ... on Page_Flexiblecontent_FlexibleContent_ExampleProjects {
            fieldGroupName
            bottomHeading
            ctaLabel
            ctaUrl
            title
            sectionLabel
            projects {
              copy
              title
              video {
                mediaItemUrl
              }
              image {
                altText
                caption
                mediaItemUrl
                mediaDetails {
                  height
                  width
                }
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_LogosGrid {
            fieldGroupName
            sectionLabel
            title
            gallery {
              mediaItemUrl
              caption
              altText
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_LogosSlider {
            fieldGroupName
            sectionLabel
            title
            logos {
              url
              image {
                mediaItemUrl
                caption
                altText
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_Exits {
            copy
            fieldGroupName
            sectionLabel
            title
            exitRows {
              cards {
                description
                title
                url
                logo {
                  altText
                  caption
                  mediaItemUrl
                  mediaDetails {
                    height
                    width
                  }
                }
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_TwoColumnsTitleCopy {
            fieldGroupName
            sectionLabel
            title
            blocks {
              copy
              heading
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_FullWidthLargeHeading {
            copy
            fieldGroupName
            sectionLabel
          }
          ... on Page_Flexiblecontent_FlexibleContent_Advantages {
            fieldGroupName
            sectionLabel
            title
            copy
            backgroundImage {
              mediaItemUrl
            }
            backgroundImageMobile {
              mediaItemUrl
            }
            advantages {
              copy
              heading
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_IconSteps {
            fieldGroupName
            sectionLabel
            title
            steps {
              heading
              copy
              icon {
                mediaItemUrl
                altText
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_HoverImageCards {
            fieldGroupName
            sectionLabel
            title
            copy
            cards {
              title
              hoverCopy
              image {
                mediaItemUrl
                altText
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_CenteredCta {
            fieldGroupName
            sectionLabel
            title
            copy
            ctaLabel
            ctaUrl
            modalForm
          }
          ... on Page_Flexiblecontent_FlexibleContent_CenteredCtaBlue {
            fieldGroupName
            sectionLabel
            title
            copy
            ctaLabel
            ctaUrl
            modalForm
          }
          ... on Page_Flexiblecontent_FlexibleContent_IntroHeadingCopy {
            fieldGroupName
            sectionLabel
            heading
            copy
          }
          ... on Page_Flexiblecontent_FlexibleContent_IconColumnsPanel {
            fieldGroupName
            sectionLabel
            title
            columns {
              copy
              icon {
                mediaItemUrl
                altText
              }
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_HeroPanel {
            fieldGroupName
            sectionLabel
            heading
            copy
            backgroundImage {
              mediaItemUrl
            }
            backgroundImageMobile {
              mediaItemUrl
            }
          }
          ... on Page_Flexiblecontent_FlexibleContent_PortfolioHighlights {
            fieldGroupName
            sectionLabel
            title
            portfolio {
              ... on Portfolio {
                id
                slug
                title(format: RENDERED)
                featuredImage {
                  node {
                    altText
                    mediaItemUrl
                  }
                }
                portfolioFields {
                  portfolioTitle
                  logo {
                    altText
                    mediaItemUrl
                    mediaDetails {
                      height
                      width
                    }
                  }
                  logoThumbnail {
                    altText
                    mediaItemUrl
                    mediaDetails {
                      height
                      width
                    }
                  }
                  gridThumbnail {
                    mediaItemUrl
                  }
                }
              }
            }
          }
        }
      }
    }
  }
`;

export default async function getFlexiblePage(pageId, preview = false) {
  const data = await fetchAPI(FLEXIBLE_CONTENT_QUERY, {
    variables: { id: String(pageId), asPreview: preview },
    preview,
  });

  // Only throw when the CMS fetch actually failed (fetchAPI returns null on
  // network error, timeout, WAF block, or GraphQL errors). In that case the
  // error boundary (src/app/error.js) catches the render so Next.js doesn't
  // cache an empty shell for the whole revalidate window.
  //
  // A SUCCESSFUL response with zero flexible modules is legitimate — some
  // pages (e.g. /stories id=1254, /news id=1573) are container pages whose
  // content is rendered by sibling components, not ACF flexible content.
  //
  // Skipped during `next build` and preview mode so transient WP blips don't
  // fail the whole build and drafts can render empty.
  const isBuildPhase = process.env.NEXT_PHASE === 'phase-production-build';
  if (!preview && !isBuildPhase && data === null) {
    throw new Error(`CMS_FETCH_FAILED: page ${pageId}`);
  }

  return data?.page?.flexibleContent?.flexibleContent || [];
}
