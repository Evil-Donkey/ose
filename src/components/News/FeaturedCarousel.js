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

function FeaturedMeta({
  category,
  date,
  title,
  shortDescription,
  variant,
}) {
  const isOverlay = variant === "overlay";
  const isDark = variant === "below-dark";

  return (
    <div className={`space-y-3 ${isOverlay ? "space-y-4 text-white" : ""}`}>
      {category && (
        <span
          className={`inline-block px-3 py-1 rounded-full text-xs font-medium uppercase tracking-wide ${
            isOverlay
              ? "bg-lightblue-02 text-white"
              : "bg-lightblue text-white"
          }`}
        >
          {category}
        </span>
      )}
      {date && (
        <p
          className={`text-sm font-medium uppercase tracking-wide ${
            isOverlay
              ? "text-white"
              : isDark
                ? "text-white/80"
                : "text-blue-02/70"
          }`}
        >
          {formatDate(date)}
        </p>
      )}
      {title && (
        <h3
          className={`leading-tight ${
            isOverlay
              ? "text-2xl lg:text-4xl text-white"
              : isDark
                ? "text-2xl text-white"
                : "text-2xl text-darkblue"
          }`}
          dangerouslySetInnerHTML={{ __html: title }}
        />
      )}
      {shortDescription && isOverlay && (
        <p className="text-base lg:text-lg text-white/90 max-w-xl">
          {shortDescription}
        </p>
      )}
      {isOverlay && (
        <span className="inline-block bg-lightblue hover:bg-darkblue text-white text-sm lg:text-xs xl:text-base font-normal px-6 py-3 rounded-full shadow text-center transition-colors cursor-pointer w-max uppercase">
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
                <div className="relative aspect-3/2 md:aspect-video overflow-hidden rounded-2xl">
                  {image ? (
                    <Image
                      src={image}
                      alt={getPostImageAlt(item)}
                      fill
                      className="object-cover transition-transform duration-500 group-hover:scale-105"
                      sizes="100vw"
                      priority={index === 0}
                    />
                  ) : (
                    <div className={`absolute inset-0 ${colour}`} />
                  )}
                  <div className="hidden md:block absolute inset-0 bg-gradient-to-r from-black/80 via-black/40 to-transparent" />
                  <div className="hidden md:flex relative z-10 h-full p-8 lg:p-14 max-w-3xl xl:max-w-xl">
                    <FeaturedMeta
                      category={category}
                      date={item.date}
                      title={item.title}
                      shortDescription={item.news?.shortDescription}
                      variant="overlay"
                    />
                  </div>
                </div>
                <div className="md:hidden mt-4">
                  <FeaturedMeta
                    category={category}
                    date={item.date}
                    title={item.title}
                    variant={isDark ? "below-dark" : "below-light"}
                  />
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
