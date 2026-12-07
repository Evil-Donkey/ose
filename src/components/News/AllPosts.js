"use client";

import { useMemo, useState, useRef, useEffect } from "react";
import Image from "next/image";
import Link from "next/link";
import Container from "@/components/Container";
import { formatDate } from "@/lib/formatDate";
import {
  getPostHref,
  getPostImage,
  getPostImageAlt,
  getPostTarget,
  getPrimaryCategory,
  getColourFallback,
  sortByDateDesc,
} from "./newsUtils";

const PAGE_SIZE = 10;

function MultiSelect({ label, options, selected, onChange, align = "left" }) {
  const [open, setOpen] = useState(false);
  const ref = useRef(null);

  useEffect(() => {
    const onDocClick = (e) => {
      if (ref.current && !ref.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener("mousedown", onDocClick);
    return () => document.removeEventListener("mousedown", onDocClick);
  }, []);

  const toggle = (slug) => {
    if (selected.includes(slug)) {
      onChange(selected.filter((s) => s !== slug));
    } else {
      onChange([...selected, slug]);
    }
  };

  const summary =
    selected.length === 0
      ? label
      : selected.length === 1
        ? options.find((o) => o.slug === selected[0])?.name || "1 selected"
        : `${selected.length} selected`;

  const menuAlignClass =
    align === "right" ? "left-0 right-auto lg:left-auto lg:right-0" : "left-0";

  return (
    <div className="relative" ref={ref}>
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-expanded={open}
        className="bg-lightblue text-white px-4 sm:px-5 py-3 rounded-md flex items-center justify-between w-full min-w-0 sm:min-w-[180px] cursor-pointer hover:bg-lightblue/90 transition-colors text-sm font-medium"
      >
        <span className="truncate">{summary}</span>
        <svg
          className={`w-4 h-4 ml-3 shrink-0 transition-transform ${open ? "rotate-180" : ""}`}
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden
        >
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
        </svg>
      </button>
      {open && (
        <div
          className={`absolute top-full mt-1 bg-lightblue rounded-md shadow-lg z-50 min-w-full w-max max-w-[min(280px,calc(100vw-2rem))] max-h-64 overflow-y-auto py-1 ${menuAlignClass}`}
        >
          {options
            .filter((o) => o.slug !== "uncategorized")
            .map((option) => {
              const checked = selected.includes(option.slug);
              return (
                <button
                  key={option.slug}
                  type="button"
                  onClick={() => toggle(option.slug)}
                  className="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-sm text-white font-medium cursor-pointer hover:bg-white/10 text-left"
                >
                  <span>{option.name}</span>
                  <span
                    className={`w-4 h-4 rounded-full border-2 border-white shrink-0 ${
                      checked ? "bg-white" : "bg-transparent"
                    }`}
                    aria-hidden
                  />
                  <span className="sr-only">
                    {checked ? "selected" : "not selected"}
                  </span>
                </button>
              );
            })}
        </div>
      )}
    </div>
  );
}

export default function AllPosts({ items, categories = [], sectors = [] }) {
  const [selectedCategories, setSelectedCategories] = useState([]);
  const [selectedSectors, setSelectedSectors] = useState([]);
  const [page, setPage] = useState(1);

  const sorted = useMemo(() => sortByDateDesc(items), [items]);

  const filtered = useMemo(() => {
    return sorted.filter((item) => {
      const catOk =
        selectedCategories.length === 0 ||
        item.categories?.nodes?.some((c) =>
          selectedCategories.includes(c.slug)
        );
      const sectorOk =
        selectedSectors.length === 0 ||
        item.newsSectors?.nodes?.some((s) =>
          selectedSectors.includes(s.slug)
        );
      return catOk && sectorOk;
    });
  }, [sorted, selectedCategories, selectedSectors]);

  const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
  const currentPage = Math.min(page, totalPages);
  const pageItems = filtered.slice(
    (currentPage - 1) * PAGE_SIZE,
    currentPage * PAGE_SIZE
  );

  const clearFilters = () => {
    setSelectedCategories([]);
    setSelectedSectors([]);
    setPage(1);
  };

  const hasFilters =
    selectedCategories.length > 0 || selectedSectors.length > 0;

  const pageNumbers = useMemo(() => {
    const pages = [];
    const maxButtons = 7;
    if (totalPages <= maxButtons) {
      for (let i = 1; i <= totalPages; i++) pages.push(i);
      return pages;
    }
    pages.push(1);
    const start = Math.max(2, currentPage - 1);
    const end = Math.min(totalPages - 1, currentPage + 1);
    if (start > 2) pages.push("…");
    for (let i = start; i <= end; i++) pages.push(i);
    if (end < totalPages - 1) pages.push("…");
    pages.push(totalPages);
    return pages;
  }, [currentPage, totalPages]);

  return (
    <section
      id="all-posts"
      className="scroll-mt-28 bg-[#f2f2f2] text-blue-02"
    >
      <Container className="py-16 lg:py-24 2xl:py-28">
        <div className="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6 mb-10 lg:mb-14">
          <h2 className="text-darkblue text-2xl sm:text-3xl md:text-[2.9rem]/15 2xl:text-[4rem]/20 tracking-tight font-medium">
            All posts
          </h2>
          <div className="flex flex-col items-stretch sm:items-end gap-3 w-full lg:w-auto">
            <button
              type="button"
              onClick={clearFilters}
              disabled={!hasFilters}
              className="text-darkblue text-sm font-medium uppercase tracking-wide underline underline-offset-4 cursor-pointer self-end hover:text-lightblue disabled:opacity-40 disabled:cursor-not-allowed"
            >
              Clear filters
            </button>
            <div className="flex flex-row gap-3 w-full lg:w-auto">
              <div className="flex-1 min-w-0 lg:flex-none">
                <MultiSelect
                  label="Select category"
                  options={categories}
                  selected={selectedCategories}
                  align="left"
                  onChange={(next) => {
                    setSelectedCategories(next);
                    setPage(1);
                  }}
                />
              </div>
              <div className="flex-1 min-w-0 lg:flex-none">
                <MultiSelect
                  label="Select sector"
                  options={sectors}
                  selected={selectedSectors}
                  align="right"
                  onChange={(next) => {
                    setSelectedSectors(next);
                    setPage(1);
                  }}
                />
              </div>
            </div>
          </div>
        </div>

        <div className="flex flex-col">
          {pageItems.map((item, index) => {
            const image = getPostImage(item);
            const href = getPostHref(item);
            const target = getPostTarget(item);
            const category = getPrimaryCategory(item);
            const colour = getColourFallback(index);

            return (
              <Link
                key={item.databaseId || item.slug || index}
                href={href}
                target={target}
                rel={target === "_blank" ? "noopener noreferrer" : undefined}
                className="group grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-5 lg:gap-10 items-center border-b border-black/10 py-6 lg:py-8 first:pt-0"
              >
                <div className="relative aspect-3/2 rounded-xl overflow-hidden">
                  {image ? (
                    <Image
                      src={image}
                      alt={getPostImageAlt(item)}
                      fill
                      className="object-cover group-hover:scale-105 transition-transform duration-300"
                      sizes="(max-width: 768px) 100vw, 33vw"
                    />
                  ) : (
                    <div className={`w-full h-full ${colour}`} />
                  )}
                </div>
                <div className="flex flex-col justify-center space-y-2 lg:space-y-3">
                  {category && (
                    <span className="inline-block w-fit bg-lightblue text-white px-3 py-1 rounded-full text-xs font-medium uppercase tracking-wide">
                      {category}
                    </span>
                  )}
                  {item.date && (
                    <p className="text-blue-02/60 text-sm font-medium uppercase tracking-wide">
                      {formatDate(item.date)}
                    </p>
                  )}
                  <h3 className="text-darkblue text-xl md:text-2xl lg:text-3xl leading-snug group-hover:text-lightblue transition-colors">
                    {item.title}
                  </h3>
                </div>
              </Link>
            );
          })}
        </div>

        {filtered.length === 0 && (
          <p className="text-blue-02 text-center py-16">
            No posts match the selected filters.
          </p>
        )}

        {totalPages > 1 && (
          <nav
            className="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 mt-12"
            aria-label="All posts pagination"
          >
            <button
              type="button"
              disabled={currentPage <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              className="px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-[#808080] cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[#6e6e6e]"
            >
              Previous
            </button>
            {pageNumbers.map((n, i) =>
              n === "…" ? (
                <span
                  key={`ellipsis-${i}`}
                  className="px-1 text-darkblue font-bold text-sm"
                  aria-hidden
                >
                  …
                </span>
              ) : (
                <button
                  key={n}
                  type="button"
                  onClick={() => setPage(n)}
                  className={`min-w-10 h-10 px-3 rounded-lg text-sm font-bold text-white cursor-pointer ${
                    n === currentPage
                      ? "bg-lightblue"
                      : "bg-darkblue hover:bg-darkblue/90"
                  }`}
                  aria-current={n === currentPage ? "page" : undefined}
                >
                  {n}
                </button>
              )
            )}
            <button
              type="button"
              disabled={currentPage >= totalPages}
              onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
              className="px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-[#808080] cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[#6e6e6e]"
            >
              Next
            </button>
          </nav>
        )}
      </Container>
    </section>
  );
}
