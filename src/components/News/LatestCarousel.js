"use client";

import Image from "next/image";
import Link from "next/link";
import { Swiper, SwiperSlide } from "swiper/react";
import { FreeMode, Scrollbar, Mousewheel } from "swiper/modules";
import "swiper/css";
import "swiper/css/free-mode";
import "swiper/css/scrollbar";
import { formatDate } from "@/lib/formatDate";
import {
  getPostHref,
  getPostImage,
  getPostImageAlt,
  getPostTarget,
  getPrimaryCategory,
  getColourFallback,
} from "./newsUtils";

export default function LatestCarousel({
  items,
  className = "",
  theme = "dark",
}) {
  if (!items?.length) return null;

  const isLight = theme === "light";

  return (
    <div className={className}>
      <Swiper
        modules={[FreeMode, Scrollbar, Mousewheel]}
        slidesPerView={1.2}
        spaceBetween={20}
        freeMode={{ enabled: true, sticky: false }}
        grabCursor
        mousewheel={{ forceToAxis: true }}
        scrollbar={{ draggable: true, hide: false }}
        breakpoints={{
          640: { slidesPerView: 2.2, spaceBetween: 20 },
          1024: { slidesPerView: 4, spaceBetween: 24 },
        }}
        className={`latest-news-swiper !pb-10 ${
          isLight ? "latest-news-swiper--light" : ""
        }`}
      >
        {items.map((item, index) => {
          const image = getPostImage(item);
          const href = getPostHref(item);
          const target = getPostTarget(item);
          const category = getPrimaryCategory(item);
          const colour = getColourFallback(index);
          const isColourLight = colour === "bg-white";

          return (
            <SwiperSlide
              key={item.databaseId || item.slug || index}
              className="!h-auto"
            >
              <Link
                href={href}
                target={target}
                rel={target === "_blank" ? "noopener noreferrer" : undefined}
                className="block group h-full"
                aria-label={`Read: ${item.title}`}
              >
                <div className="transition-all duration-300 hover:-translate-y-1 h-full flex flex-col">
                  <div className="relative aspect-3/2 rounded-xl overflow-hidden">
                    {image ? (
                      <Image
                        src={image}
                        alt={getPostImageAlt(item)}
                        fill
                        className="object-cover group-hover:scale-105 transition-transform duration-300"
                        sizes="(max-width: 1024px) 50vw, 25vw"
                      />
                    ) : (
                      <div
                        className={`w-full h-full ${colour} flex items-end p-5 ${
                          isColourLight ? "text-blue-02" : "text-white"
                        }`}
                      >
                        <span className="text-sm font-medium line-clamp-4">
                          {item.title}
                        </span>
                      </div>
                    )}
                  </div>
                  <div className="py-4 space-y-2">
                    {category && (
                      <span className="inline-block bg-lightblue text-blue-02 px-2 py-1 rounded-full text-xs font-medium uppercase tracking-wide">
                        {category}
                      </span>
                    )}
                    {item.date && (
                      <p
                        className={`text-xs font-medium ${
                          isLight ? "text-blue-02" : "text-white"
                        }`}
                      >
                        {formatDate(item.date)}
                      </p>
                    )}
                    <h3
                      className={`text-sm leading-tight line-clamp-3 ${
                        isLight ? "text-blue-02" : "text-white"
                      }`}
                    >
                      {item.title}
                    </h3>
                  </div>
                </div>
              </Link>
            </SwiperSlide>
          );
        })}
      </Swiper>
      <style jsx global>{`
        .latest-news-swiper .swiper-scrollbar {
          background: #ffffff;
          height: 4px;
          border-radius: 999px;
          width: min(280px, 40%);
          left: 50%;
          right: auto;
          transform: translateX(-50%);
          bottom: 0;
        }
        .latest-news-swiper .swiper-scrollbar-drag {
          background: #00a0cc;
          border-radius: 999px;
          cursor: grab;
        }
        .latest-news-swiper--light .swiper-scrollbar {
          background: #00004d;
        }
        .latest-news-swiper--light .swiper-scrollbar-drag {
          background: #00a0cc;
        }
      `}</style>
    </div>
  );
}
