"use client";

import { useRef, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Swiper, SwiperSlide } from "swiper/react";
import "swiper/css";
import { formatDate } from "@/lib/formatDate";
import {
  getPostHref,
  getPostImage,
  getPostImageAlt,
  getPostTarget,
  getPrimaryCategory,
  getColourFallback,
} from "./newsUtils";

const stripTags = (html) => (html ? html.replace(/<[^>]+>/g, "") : "");

function FeaturedImage({ image, alt, colour, priority, sizes }) {
  if (image) {
    return (
      <Image
        src={image}
        alt={alt}
        fill
        className="object-cover"
        sizes={sizes}
        priority={priority}
      />
    );
  }

  return <div className={`absolute inset-0 ${colour}`} />;
}

function FeaturedMeta({ category, date, title, variant }) {
  const isBelowDark = variant === "below-dark";
  const isSplitNews = variant === "split-news";
  const isSplitStories = variant === "split-stories";
  const isSplit = isSplitNews || isSplitStories;

  const pillClass = "bg-lightblue-02 text-white";

  const dateClass = isSplitNews
    ? "text-white"
    : isSplitStories
      ? "text-blue-02"
      : isBelowDark
        ? "text-white/80"
        : "text-blue-02/70";

  const titleClass = isSplitNews
    ? "text-3xl xl:text-[2.75rem] leading-tight text-white transition-colors group-hover:text-lightblue"
    : isSplitStories
      ? "text-3xl xl:text-[2.75rem] leading-tight text-blue-02 transition-colors group-hover:text-lightblue"
      : isBelowDark
        ? "text-2xl leading-tight text-white transition-colors group-hover:text-lightblue"
        : "text-2xl leading-tight text-darkblue transition-colors group-hover:text-lightblue";

  return (
    <div className={`space-y-3 ${isSplit ? "space-y-5" : ""}`}>
      {category && (
        <span
          className={`inline-block px-3 py-1 rounded-full text-xs font-medium uppercase tracking-wide ${pillClass}`}
        >
          {category}
        </span>
      )}
      {date && (
        <p className={`text-sm font-medium uppercase tracking-wide ${dateClass}`}>
          {formatDate(date)}
        </p>
      )}
      {title && (
        <h3
          className={titleClass}
          dangerouslySetInnerHTML={{ __html: title }}
        />
      )}
      {isSplit && (
        <span
          className="inline-block bg-lightblue hover:bg-darkblue text-white text-sm lg:text-xs xl:text-base font-normal px-6 py-3 rounded-full shadow text-center transition-colors cursor-pointer w-max uppercase"
        >
          Read more
        </span>
      )}
    </div>
  );
}

export default function FeaturedCarousel({
  items,
  className = "",
  theme = "light",
}) {
  const [activeIndex, setActiveIndex] = useState(0);
  const swiperInstance = useRef(null);

  if (!items?.length) return null;

  const isDark = theme === "dark";
  const showDots = items.length > 1;

  return (
    <div className={`relative ${className}`}>
      <Swiper
        onSwiper={(swiper) => {
          swiperInstance.current = swiper;
        }}
        onSlideChange={(swiper) => setActiveIndex(swiper.activeIndex)}
      >
        {items.map((item, index) => {
          const image = getPostImage(item);
          const href = getPostHref(item);
          const target = getPostTarget(item);
          const category = getPrimaryCategory(item);
          const colour = getColourFallback(index);

          return (
            <SwiperSlide key={item.databaseId || item.slug || index}>
              <Link
                href={href}
                target={target}
                rel={target === "_blank" ? "noopener noreferrer" : undefined}
                className="block group"
                aria-label={`Read: ${stripTags(item.title)}`}
              >
                <div
                  className={`lg:grid lg:grid-cols-2 lg:overflow-hidden lg:rounded-[20px] lg:min-h-[500px] ${
                    isDark
                      ? "lg:bg-white"
                      : "lg:bg-[linear-gradient(58.43deg,rgb(11,6,73)_3.59%,rgb(54,113,155)_61.17%)]"
                  }`}
                >
                  <div
                    className={`relative aspect-3/2 overflow-hidden rounded-2xl lg:aspect-auto lg:rounded-none lg:min-h-[500px] ${
                      isDark ? "" : "lg:order-2"
                    }`}
                  >
                    <FeaturedImage
                      image={image}
                      alt={getPostImageAlt(item)}
                      colour={colour}
                      priority={index === 0}
                      sizes="(min-width: 1024px) 50vw, 100vw"
                    />
                  </div>
                  <div className="lg:hidden mt-4">
                    <FeaturedMeta
                      category={category}
                      date={item.date}
                      title={item.title}
                      variant={isDark ? "below-dark" : "below-light"}
                    />
                  </div>
                  <div
                    className={`hidden lg:flex flex-col justify-center px-10 xl:px-14 py-12 ${
                      isDark ? "" : "lg:order-1"
                    }`}
                  >
                    <FeaturedMeta
                      category={category}
                      date={item.date}
                      title={item.title}
                      variant={isDark ? "split-stories" : "split-news"}
                    />
                  </div>
                </div>
              </Link>
            </SwiperSlide>
          );
        })}
      </Swiper>

      {showDots && (
        <div
          className="flex justify-center items-center gap-2.5 mt-6"
          role="tablist"
          aria-label="Featured slides"
        >
          {items.map((item, index) => {
            const isActive = index === activeIndex;
            return (
              <button
                key={item.databaseId || item.slug || index}
                type="button"
                role="tab"
                aria-selected={isActive}
                aria-label={`Slide ${index + 1} of ${items.length}`}
                onClick={() => swiperInstance.current?.slideTo(index)}
                className={`shrink-0 w-3 h-3 rounded-full cursor-pointer transition-colors ${
                  isActive
                    ? isDark
                      ? "bg-lightblue"
                      : "bg-darkblue"
                    : isDark
                      ? "bg-white"
                      : "bg-lightblue"
                }`}
              />
            );
          })}
        </div>
      )}

      <p className="sr-only">
        Featured slide {activeIndex + 1} of {items.length}
      </p>
    </div>
  );
}
