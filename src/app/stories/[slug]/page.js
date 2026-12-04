import getStoryBySlug from "@/lib/getStoryBySlug";
import getStoryData from "@/lib/getStoryData";
import getNewsBySlug from "@/lib/getNewsBySlug";
import getPopOutData from "@/lib/getPopOutData";
import FlexiblePageClient from "@/components/Templates/FlexiblePageClient";
import getStoriesItems from "@/lib/getStoriesItems";
import { notFound, redirect } from "next/navigation";
import Container from "@/components/Container";
import Button from "@/components/Button";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import getFooterData from "@/lib/getFooterData";
import CTA from "@/components/CTA";
import { proxyImageUrl } from "@/lib/proxyImage";

gsap.registerPlugin(ScrollTrigger);

export const revalidate = 60;

export async function generateMetadata({ params }) {
  const { slug } = await params;
  const story = await getStoryBySlug(slug, { preview: false });

  if (!story) {
    return {
      title: 'Story Not Found',
    };
  }

  return {
    title: story.title,
    description: story.content ? story.content.replace(/<[^>]*>/g, '').substring(0, 160) : '',
  };
}

export default async function StoryPage({ params }) {
  const { slug } = await params;

  // Non-story News posts should live under /news/[slug]
  const newsPost = await getNewsBySlug(slug, { preview: false });
  if (newsPost && newsPost.isStory === false) {
    redirect(`/news/${newsPost.slug}`);
  }

  const [story, stories] = await Promise.all([
    getStoryBySlug(slug, { preview: false }),
    getStoriesItems(),
  ]);

  if (!story) {
    notFound();
  }

  // Navigation (prev/next) falls back gracefully if the list is empty.
  const currentIndex = stories.findIndex(s => s.slug === slug);
  const hasNav = stories.length > 1 && currentIndex !== -1;
  const previousStory = hasNav
    ? (currentIndex > 0 ? stories[currentIndex - 1] : stories[stories.length - 1])
    : null;
  const nextStory = hasNav
    ? (currentIndex < stories.length - 1 ? stories[currentIndex + 1] : stories[0])
    : null;

  const storyData = await getStoryData(story.databaseId, false, story.slug);
  const flexibleContent = storyData.flexibleContent;
  const popOutData = await getPopOutData();
  const footerData = await getFooterData();
  const backgroundImage = story.featuredImage?.node?.mediaItemUrl;
  const backgroundImageMobile = story.mobileFeaturedImage?.mobileFeaturedImage?.mediaItemUrl;
  const desktopHeroImage = backgroundImage || backgroundImageMobile;
  const title = story.title;
  const content = story.content;
  const heroCaption = story.featuredImage?.node?.caption
    || story.mobileFeaturedImage?.mobileFeaturedImage?.caption;

  const ctaData = {
    copy: footerData.ctaCopy,
    title: footerData.ctaTitle,
    cta: footerData.cta
  };

  return (
    <>
        <div className="relative w-full min-h-dvh h-full">
            {(desktopHeroImage || backgroundImageMobile) &&
                <>
                    <div
                      className={`absolute top-0 left-0 w-full h-full bg-cover bg-center ${backgroundImageMobile && backgroundImage ? "hidden lg:block" : ""}`}
                      style={{ backgroundImage: `url(${proxyImageUrl(desktopHeroImage)})` }}
                    />
                    {backgroundImageMobile && backgroundImage && (
                      <div className="absolute top-0 left-0 w-full h-full bg-cover bg-center lg:hidden" style={{ backgroundImage: `url(${proxyImageUrl(backgroundImageMobile)})` }} />
                    )}
                    <div className="absolute top-0 left-0 w-full h-full bg-gradient-to-t from-black/40 to-black/0" />
                    {heroCaption && (
                      <div className="hidden lg:block absolute bottom-8 right-8 text-xs 2xl:text-sm lg:text-end mt-10 lg:mt-0 text-white" dangerouslySetInnerHTML={{ __html: heroCaption }} />
                    )}
                </>
            }
            {title &&
                <div className="min-h-dvh h-full">
                    <Container className="py-15 2xl:py-25 relative z-10 text-white flex flex-col h-full min-h-dvh justify-end gap-10 lg:gap-0">
                        <div className="flex flex-col justify-end w-full">
                            <h2 className="text-[2.5rem]/12 md:text-[3.3rem]/16 xl:text-[4rem]/20 2xl:text-[5rem]/22 3xl:text-[7rem]/30 tracking-tight w-4/5 lg:w-1/2">{title}</h2>
                        </div>
                    </Container>
                </div>
            }
        </div>

        <div className="bg-linear-to-t from-black/10 to-black/0 pb-20 2xl:pb-45">
            {content &&
                <Container className="pt-10 md:pt-20 2xl:pt-45 single-story-content">
                    <div className="text-base 2xl:text-lg flex flex-col gap-4 xl:px-20 *:first:text-2xl *:first:mb-1 prose max-w-none text-blue-02 prose-p:mb-1 prose-p:mt-0 prose-h2:text-darkblue prose-h2:mb-0 prose-h2:mt-3 prose-h2:text-xl prose-a:text-blue-02 prose-a:underline marker:text-lightblue" dangerouslySetInnerHTML={{ __html: content }} />
                </Container>
            }

            <div className="mt-11">
                <FlexiblePageClient 
                    flexibleContent={flexibleContent} 
                    popOutData={popOutData}
                    fixedHeader={true}
                />
            </div>

            {/* Story Pagination */}
            {(previousStory || nextStory) && (
                <Container className="pt-10 md:pt-25 2xl:pt-45">
                    <div className="flex justify-center gap-8">
                        {previousStory && <Button className="w-40!" href={`/stories/${previousStory.slug}`}>Previous</Button>}
                        {nextStory && <Button className="w-40!" href={`/stories/${nextStory.slug}`}>Next</Button>}
                    </div>
                </Container>
            )}
        </div>

        <CTA data={ctaData} />
    </>
  );
} 