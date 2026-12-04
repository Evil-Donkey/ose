"use client";

import { useMemo } from "react";
import Container from "@/components/Container";
import FeaturedCarousel from "./FeaturedCarousel";
import LatestCarousel from "./LatestCarousel";
import AllPosts from "./AllPosts";
import { sortByDateDesc } from "./newsUtils";

function scrollToAllPosts() {
  const el = document.getElementById("all-posts");
  if (el) {
    el.scrollIntoView({ behavior: "smooth", block: "start" });
  }
}

function SectionHeader({
  title,
  showSeeAll,
  theme = "dark",
  headingId,
  size = "large",
}) {
  const isLight = theme === "light";
  const sizeClass =
    size === "large"
      ? "text-2xl sm:text-3xl md:text-[2.9rem]/15 2xl:text-[4rem]/20"
      : "text-xl sm:text-2xl md:text-3xl 2xl:text-[2.5rem]/12";

  return (
    <div className="flex items-end justify-between gap-4 mb-6">
      <h2
        id={headingId}
        className={`${sizeClass} tracking-tight font-medium ${
          isLight ? "text-darkblue" : "text-white"
        }`}
      >
        {title}
      </h2>
      {showSeeAll && (
        <button
          type="button"
          onClick={scrollToAllPosts}
          className={`text-sm font-medium uppercase tracking-wide underline underline-offset-4 cursor-pointer shrink-0 pb-1 ${
            isLight
              ? "text-darkblue hover:text-lightblue"
              : "text-white hover:text-lightblue"
          }`}
        >
          See all
        </button>
      )}
    </div>
  );
}

const News = ({ newsItems = [], newsCategories = [], newsSectors = [] }) => {
  const sorted = useMemo(() => sortByDateDesc(newsItems), [newsItems]);

  const newsOnly = useMemo(
    () => sorted.filter((item) => !item.isStory),
    [sorted]
  );
  const storiesOnly = useMemo(
    () => sorted.filter((item) => item.isStory),
    [sorted]
  );

  const featuredNews = useMemo(
    () => newsOnly.filter((item) => item.isFeatured),
    [newsOnly]
  );
  const featuredStories = useMemo(
    () => storiesOnly.filter((item) => item.isFeatured),
    [storiesOnly]
  );

  const latestNews = useMemo(() => newsOnly.slice(0, 10), [newsOnly]);
  const latestStories = useMemo(() => storiesOnly.slice(0, 10), [storiesOnly]);

  const hasNewsBand = featuredNews.length > 0 || latestNews.length > 0;

  return (
    <div className="bg-cover bg-center bg-[url('/gradient.png')] text-white relative min-h-screen pt-36 lg:pt-44 2xl:pt-52">
      {hasNewsBand && (
        <section
          className="bg-white text-blue-02"
          aria-labelledby="featured-news-heading"
        >
          <Container className="py-12 lg:py-16 2xl:py-20 relative z-10 space-y-16 lg:space-y-24">
            {featuredNews.length > 0 && (
              <div>
                <SectionHeader
                  title="Featured news"
                  showSeeAll
                  theme="light"
                  headingId="featured-news-heading"
                />
                <FeaturedCarousel items={featuredNews} />
              </div>
            )}
            {latestNews.length > 0 && (
              <div>
                <SectionHeader
                  title="Latest news"
                  showSeeAll
                  theme="light"
                  size="small"
                  headingId={
                    featuredNews.length === 0
                      ? "featured-news-heading"
                      : "latest-news-heading"
                  }
                />
                <LatestCarousel items={latestNews} theme="light" />
              </div>
            )}
          </Container>
        </section>
      )}

      {(featuredStories.length > 0 || latestStories.length > 0) && (
        <section
          id="stories"
          className="scroll-mt-28 bg-cover bg-center bg-[url('/mobile-gradient.jpg')] lg:bg-[url('/desktop-gradient.jpg')] text-white"
          aria-labelledby="featured-stories-heading"
        >
          <Container className="py-24 lg:py-32 relative z-10 space-y-16 lg:space-y-24">
            {featuredStories.length > 0 && (
              <div className="mb-16">
                <SectionHeader
                  title="Featured stories"
                  showSeeAll
                  headingId="featured-stories-heading"
                />
                <FeaturedCarousel items={featuredStories} theme="dark" />
              </div>
            )}
            {latestStories.length > 0 && (
              <div>
                <SectionHeader
                  title="Latest stories"
                  showSeeAll
                  size="small"
                  headingId={
                    featuredStories.length === 0
                      ? "featured-stories-heading"
                      : "latest-stories-heading"
                  }
                />
                <LatestCarousel items={latestStories} />
              </div>
            )}
          </Container>
        </section>
      )}

      <AllPosts
        items={sorted}
        categories={newsCategories}
        sectors={newsSectors}
      />
    </div>
  );
};

export default News;
