# Unify News, Portfolio News & Stories — Design

**Date:** 2026-03-27  
**Status:** Approved for implementation

## Summary

Merge Stories (`stories`) and Portfolio News (`portfolio-news`) into core WordPress `post` (admin-labelled **News**). Rebuild `/news` as the single hub. Keep story singles at `/stories/[slug]`. Remove Stories from primary nav.

## Data model

- **Post type:** core `post`
- **ACF:** `is_story`, `featured` (one Featured flag; carousel chosen by `is_story`)
- **Categories:** OSE News, Portfolio News, Ecosystem News, Spotlight, Thought Leadership
- **Taxonomy `news-sector`:** Deep Tech, HealthTech, Life Sciences, OSE
- GraphQL extras on Post: `isStory`, `isFeatured`, `newsSectors`

## Front-end hub (`/news`)

1. Featured News (dots) + Latest News (scrollbar, 10 items, 4 cols)
2. Featured Stories + Latest Stories (same pattern); `id="stories"`
3. All Posts — AND filters (multiselect category + sector), Clear, numbered pagination
4. CTAs + footer  
Spotlight PDF panel: out of scope.

## URLs

- `/news` hub; `/news/[slug]` non-stories; `/stories/[slug]` stories
- 301: `/stories`, `/portfolio-news` → `/news`
- Nav: News only (Stories removed)

## Migration

Hybrid: auto-apply high-confidence sector copy + single portfolio-name image match; CSV for ambiguous category/sector. Staging first; production needs explicit OK.

Script: `scripts/migrate-news-unify.php` via WP-CLI.
