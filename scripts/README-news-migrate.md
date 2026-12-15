# Unified News migration

**Do not run `--apply` on production without explicit OK.**

## Prerequisites

1. Deploy updated `wordpress-extra.php` (news-sector taxonomy, ACF flags, GraphQL fields).
2. In ACF, ensure the existing **Story** field group (flexible content, card excerpt, mobile image) also applies to **Post** when needed (or copy field group location to Post).
3. Run on **staging** first.

## Commands (WP-CLI, from WordPress root with this repo’s script available)

```bash
# Dry-run — writes reports under wp-content/uploads/ose-migration/
wp eval-file /path/to/oxfordscienceenterprises/scripts/migrate-news-unify.php

# Apply structural migrate + high-confidence autos
# (positional "apply" — do NOT use bare --apply; WP-CLI rejects it as unknown)
wp eval-file /path/to/oxfordscienceenterprises/scripts/migrate-news-unify.php apply

# After editing suggestions.csv (keep header; set final categories|sectors)
wp eval-file /path/to/oxfordscienceenterprises/scripts/migrate-news-unify.php apply-csv=/full/path/to/approved.csv
```

## Outputs

| File | Purpose |
|------|---------|
| `dry-run-report.json` | Full migrate summary |
| `suggestions.csv` | Category/sector suggestions for review |
| `image-matches.csv` | Portfolio company → featured image matches |

`--apply-csv` accepts the generated `suggestions.csv` as-is (`suggested_categories` / `suggested_sectors`) or a trimmed file with `categories` / `sectors`. Dry-run does **not** create terms.

## After verification

1. Confirm `/news` hub, singles, redirects, flexible News blocks.
2. In ACF, update Story / Stories / OneColumn CTA (and News) relationship fields to allow **Post**; then re-add `... on Post` fragments in `getFlexiblePage.js`.
3. Keep `stories` / `portfolio-news` CPTs registered for GraphQL & legacy relationships, but hide them from the admin menu (`show_in_menu` => false). Editors use unified News.
4. Optionally re-save Flexible Content relationships to point at migrated News posts when convenient.
