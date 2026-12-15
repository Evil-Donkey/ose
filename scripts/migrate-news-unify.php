<?php
/**
 * Unified News migration (Stories + Portfolio News → core post).
 *
 * Run on STAGING first via WP-CLI (from WordPress root):
 *
 *   # Dry-run report (no writes)
 *   wp eval-file /path/to/scripts/migrate-news-unify.php
 *
 *   # Apply structural migrate + high-confidence auto assignments
 *   # Use a positional arg — WP-CLI treats bare --apply as its own flag.
 *   wp eval-file /path/to/scripts/migrate-news-unify.php apply
 *
 *   # After reviewing CSV, apply category/sector suggestions
 *   wp eval-file /path/to/scripts/migrate-news-unify.php apply-csv=/full/path/to/approved.csv
 *
 * Outputs (under WP uploads/ose-migration/):
 *   - dry-run-report.json
 *   - suggestions.csv  (ambiguous category/sector for human review)
 *   - image-matches.csv
 *
 * Level 3: do NOT run apply on production without explicit OK.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run via WP-CLI: wp eval-file scripts/migrate-news-unify.php\n" );
}

/**
 * Parse mode from argv / env.
 * Prefer positional: apply | apply-csv=/path
 * Also accept --apply / --apply-csv=/path after a `--` separator.
 */
$apply     = false;
$apply_csv = '';

$argv_list = $GLOBALS['argv'] ?? [];
foreach ( $argv_list as $arg ) {
	if ( ! is_string( $arg ) ) {
		continue;
	}
	if ( $arg === 'apply' || $arg === '--apply' ) {
		$apply = true;
	}
	if ( str_starts_with( $arg, 'apply-csv=' ) ) {
		$apply_csv = substr( $arg, strlen( 'apply-csv=' ) );
	}
	if ( str_starts_with( $arg, '--apply-csv=' ) ) {
		$apply_csv = substr( $arg, strlen( '--apply-csv=' ) );
	}
}

// Env fallbacks (useful when shells eat flags)
if ( getenv( 'OSE_NEWS_MIGRATE' ) === 'apply' ) {
	$apply = true;
}
if ( getenv( 'OSE_NEWS_MIGRATE_CSV' ) ) {
	$apply_csv = (string) getenv( 'OSE_NEWS_MIGRATE_CSV' );
}

if ( $apply_csv !== '' ) {
	$apply = false; // CSV mode is exclusive
}
$upload = wp_upload_dir();
$outdir = trailingslashit( $upload['basedir'] ) . 'ose-migration';
if ( ! is_dir( $outdir ) ) {
	wp_mkdir_p( $outdir );
}

function ose_mig_log( $msg ) {
	WP_CLI::log( $msg );
}

function ose_mig_ensure_term( $name, $taxonomy ) {
	$existing = term_exists( $name, $taxonomy );
	if ( $existing ) {
		return (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
	}
	$created = wp_insert_term( $name, $taxonomy );
	if ( is_wp_error( $created ) ) {
		return 0;
	}
	return (int) $created['term_id'];
}

function ose_mig_map_sector_name( $name ) {
	$map = [
		'deep tech'       => 'Deep Tech',
		'deeptech'        => 'Deep Tech',
		'healthtech'      => 'HealthTech',
		'health tech'     => 'HealthTech',
		'life sciences'   => 'Life Sciences',
		'lifesciences'    => 'Life Sciences',
		'ose'             => 'OSE',
	];
	$key = strtolower( trim( wp_strip_all_tags( (string) $name ) ) );
	return $map[ $key ] ?? null;
}

function ose_mig_copy_acf_meta( $from_id, $to_id, $keys ) {
	foreach ( $keys as $key ) {
		$value = get_field( $key, $from_id );
		if ( $value !== null && $value !== false && $value !== '' ) {
			update_field( $key, $value, $to_id );
		}
	}
	// Copy raw meta prefixed with field keys for flexible content safety nets
	$all = get_post_meta( $from_id );
	foreach ( $all as $meta_key => $values ) {
		if ( str_starts_with( $meta_key, '_' ) ) {
			continue;
		}
		// Prefer known story/news field names
		if ( in_array( $meta_key, [ 'story', 'card_excerpt', 'mobile_featured_image', 'portfolio_news', 'hashtag', 'url' ], true )
			|| str_starts_with( $meta_key, 'story_' )
			|| str_starts_with( $meta_key, 'flexible' )
		) {
			foreach ( (array) $values as $v ) {
				update_post_meta( $to_id, $meta_key, maybe_unserialize( $v ) );
			}
			$ref = get_post_meta( $from_id, '_' . $meta_key, true );
			if ( $ref ) {
				update_post_meta( $to_id, '_' . $meta_key, $ref );
			}
		}
	}
}

function ose_mig_slug_available( $slug, $exclude_id = 0 ) {
	$existing = get_page_by_path( $slug, OBJECT, 'post' );
	if ( ! $existing || (int) $existing->ID === (int) $exclude_id ) {
		return $slug;
	}
	return $slug . '-story';
}

function ose_mig_portfolio_index() {
	static $index = null;
	if ( $index !== null ) {
		return $index;
	}
	$denylist = [ 'the', 'and', 'for', 'arc', 'one', 'ion', 'lab', 'bio', 'ai', 'ose', 'base', 'core', 'next', 'new' ];
	$index = [];
	$posts = get_posts( [
		'post_type'      => 'portfolio',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	] );
	foreach ( $posts as $pid ) {
		$title = get_the_title( $pid );
		$acf   = function_exists( 'get_field' ) ? get_field( 'portfolio_title', $pid ) : '';
		$names = array_filter( [ $title, $acf ] );
		foreach ( $names as $name ) {
			$name = trim( wp_strip_all_tags( (string) $name ) );
			if ( strlen( $name ) < 5 ) {
				continue;
			}
			if ( in_array( strtolower( $name ), $denylist, true ) ) {
				continue;
			}
			$index[] = [
				'id'    => (int) $pid,
				'name'  => $name,
				'regex' => '/\b' . preg_quote( $name, '/' ) . '\b/iu',
				'thumb' => (int) get_post_thumbnail_id( $pid ),
			];
		}
	}
	usort( $index, function( $a, $b ) {
		return strlen( $b['name'] ) <=> strlen( $a['name'] );
	} );
	return $index;
}

/** Prefer title matches; fall back to body only if a single title miss. */
function ose_mig_match_portfolio( $title, $content = '' ) {
	$matches = [];
	foreach ( ose_mig_portfolio_index() as $row ) {
		if ( preg_match( $row['regex'], $title ) ) {
			$matches[ $row['id'] ] = $row;
		}
	}
	if ( $matches ) {
		return array_values( $matches );
	}
	foreach ( ose_mig_portfolio_index() as $row ) {
		if ( preg_match( $row['regex'], $content ) ) {
			$matches[ $row['id'] ] = $row;
		}
	}
	return array_values( $matches );
}

function ose_mig_suggest_categories_for_story( $title, $content, $type_names ) {
	$hay = strtolower( $title . ' ' . wp_strip_all_tags( $content ) . ' ' . implode( ' ', $type_names ) );
	$suggestions = [];
	$confidence  = 'low';

	foreach ( $type_names as $t ) {
		$tl = strtolower( $t );
		if ( str_contains( $tl, 'spotlight' ) ) {
			$suggestions[] = 'Spotlight';
			$confidence = 'high';
		}
		if ( str_contains( $tl, 'thought' ) || str_contains( $tl, 'leadership' ) ) {
			$suggestions[] = 'Thought Leadership';
			$confidence = 'high';
		}
	}

	if ( ! $suggestions ) {
		if ( preg_match( '/\bspotlight\b/i', $hay ) ) {
			$suggestions[] = 'Spotlight';
			$confidence = 'medium';
		}
		if ( preg_match( '/\bthought leadership\b|\binsight\b|\bopinion\b|\bessay\b/i', $hay ) ) {
			$suggestions[] = 'Thought Leadership';
			$confidence = 'medium';
		}
	}

	if ( ! $suggestions ) {
		$suggestions[] = 'Spotlight';
		$confidence = 'low';
	}

	return [ array_values( array_unique( $suggestions ) ), $confidence ];
}

function ose_mig_suggest_categories_for_news( $title, $content, $old_cats ) {
	$hay = strtolower( $title . ' ' . wp_strip_all_tags( $content ) . ' ' . implode( ' ', $old_cats ) );
	$suggestions = [];
	$confidence  = 'low';

	foreach ( $old_cats as $c ) {
		$cl = strtolower( $c );
		if ( str_contains( $cl, 'portfolio' ) ) {
			$suggestions[] = 'Portfolio News';
			$confidence = 'high';
		}
		if ( str_contains( $cl, 'ecosystem' ) ) {
			$suggestions[] = 'Ecosystem News';
			$confidence = 'high';
		}
		if ( $cl === 'ose' || str_contains( $cl, 'ose news' ) || str_contains( $cl, 'company' ) ) {
			$suggestions[] = 'OSE News';
			$confidence = 'medium';
		}
	}

	$portfolio_hits = ose_mig_match_portfolio( $title, $content );
	if ( $portfolio_hits && ! in_array( 'Portfolio News', $suggestions, true ) ) {
		$suggestions[] = 'Portfolio News';
		$confidence = $confidence === 'high' ? 'high' : 'medium';
	}

	if ( ! $suggestions ) {
		$suggestions[] = 'OSE News';
		$confidence = 'low';
	}

	return [ array_values( array_unique( $suggestions ) ), $confidence ];
}

function ose_mig_suggest_sectors( $title, $content, $old_sector_names ) {
	$mapped = [];
	foreach ( $old_sector_names as $n ) {
		$m = ose_mig_map_sector_name( $n );
		if ( $m ) {
			$mapped[] = $m;
		}
	}
	if ( $mapped ) {
		return [ array_values( array_unique( $mapped ) ), 'high' ];
	}

	$hay = strtolower( $title . ' ' . wp_strip_all_tags( $content ) );
	$out = [];
	if ( preg_match( '/\bdeep\s*tech\b|\bquantum\b|\brobotic|\bsemiconductor\b|\bai\b|\bmachine learning\b/i', $hay ) ) {
		$out[] = 'Deep Tech';
	}
	if ( preg_match( '/\bhealth\s*tech\b|\bdigital health\b|\bmedtech\b|\bmedical device/i', $hay ) ) {
		$out[] = 'HealthTech';
	}
	if ( preg_match( '/\blife\s*sciences?\b|\bbiotech\b|\btherap|\bpharma\b|\bdrug\b/i', $hay ) ) {
		$out[] = 'Life Sciences';
	}
	if ( preg_match( '/\boxford science enterprises\b|\b\bose\b\b/i', $hay ) && count( $out ) === 0 ) {
		$out[] = 'OSE';
	}

	$confidence = $out ? 'medium' : 'low';
	if ( ! $out ) {
		$out[] = 'OSE';
	}
	return [ array_values( array_unique( $out ) ), $confidence ];
}

// ---------------------------------------------------------------------------
// Apply approved CSV rows.
// Accepts either:
//   post_id,categories,sectors
// or the generated suggestions.csv columns:
//   post_id,suggested_categories,suggested_sectors
// ---------------------------------------------------------------------------
if ( $apply_csv ) {
	if ( ! file_exists( $apply_csv ) ) {
		WP_CLI::error( "CSV not found: {$apply_csv}" );
	}
	$fh = fopen( $apply_csv, 'r' );
	$header = fgetcsv( $fh );
	if ( ! is_array( $header ) ) {
		WP_CLI::error( 'CSV has no header row.' );
	}
	$count = 0;
	$skipped = 0;
	while ( ( $row = fgetcsv( $fh ) ) !== false ) {
		if ( count( $row ) !== count( $header ) ) {
			$skipped++;
			continue;
		}
		$data = array_combine( $header, $row );
		if ( ! is_array( $data ) ) {
			$skipped++;
			continue;
		}
		$post_id = (int) ( $data['post_id'] ?? 0 );
		if ( ! $post_id || get_post_type( $post_id ) !== 'post' ) {
			$skipped++;
			continue;
		}
		$cats_raw = $data['categories'] ?? $data['suggested_categories'] ?? '';
		$secs_raw = $data['sectors'] ?? $data['suggested_sectors'] ?? '';
		$cats = array_filter( array_map( 'trim', explode( '|', (string) $cats_raw ) ) );
		$secs = array_filter( array_map( 'trim', explode( '|', (string) $secs_raw ) ) );
		if ( ! $cats && ! $secs ) {
			WP_CLI::warning( "Row post_id={$post_id}: no categories/sectors columns found — skipped." );
			$skipped++;
			continue;
		}
		$cat_ids = [];
		foreach ( $cats as $c ) {
			$tid = ose_mig_ensure_term( $c, 'category' );
			if ( $tid ) {
				$cat_ids[] = $tid;
			}
		}
		if ( $cat_ids ) {
			wp_set_post_terms( $post_id, $cat_ids, 'category', false );
		}
		$sec_ids = [];
		foreach ( $secs as $s ) {
			$tid = ose_mig_ensure_term( $s, 'news-sector' );
			if ( $tid ) {
				$sec_ids[] = $tid;
			}
		}
		if ( $sec_ids ) {
			wp_set_post_terms( $post_id, $sec_ids, 'news-sector', false );
		}
		$count++;
	}
	fclose( $fh );
	WP_CLI::success( "Applied CSV to {$count} posts (skipped {$skipped})." );
	return;
}

// Seed taxonomies only when writing
if ( $apply ) {
	foreach ( [ 'OSE News', 'Portfolio News', 'Ecosystem News', 'Spotlight', 'Thought Leadership' ] as $c ) {
		ose_mig_ensure_term( $c, 'category' );
	}
	foreach ( [ 'Deep Tech', 'HealthTech', 'Life Sciences', 'OSE' ] as $s ) {
		ose_mig_ensure_term( $s, 'news-sector' );
	}
}

$report = [
	'mode'            => $apply ? 'apply' : 'dry-run',
	'migrated_stories'=> [],
	'migrated_portfolio_news' => [],
	'image_matches'   => [],
	'suggestions'     => [],
	'skipped'         => [],
];

$suggestions_csv = [ [ 'source_type', 'source_id', 'post_id', 'title', 'suggested_categories', 'category_confidence', 'suggested_sectors', 'sector_confidence', 'rationale' ] ];
$images_csv      = [ [ 'source_id', 'post_id', 'title', 'matched_portfolio_id', 'matched_name', 'thumb_id', 'action' ] ];

// ---------------------------------------------------------------------------
// Stories → post
// ---------------------------------------------------------------------------
$stories = get_posts( [
	'post_type'      => 'stories',
	'post_status'    => [ 'publish', 'draft', 'private', 'future' ],
	'posts_per_page' => -1,
] );

ose_mig_log( 'Stories found: ' . count( $stories ) );

foreach ( $stories as $story ) {
	$already = get_posts( [
		'post_type'      => 'post',
		'post_status'    => 'any',
		'meta_key'       => 'migrated_from',
		'meta_value'     => 'stories:' . $story->ID,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	] );
	if ( $already ) {
		$report['skipped'][] = [ 'stories', $story->ID, 'already migrated to ' . $already[0] ];
		continue;
	}

	$type_names = wp_get_post_terms( $story->ID, 'stories-type', [ 'fields' => 'names' ] );
	$type_names = is_wp_error( $type_names ) ? [] : $type_names;
	$sector_names = wp_get_post_terms( $story->ID, 'stories-sector', [ 'fields' => 'names' ] );
	$sector_names = is_wp_error( $sector_names ) ? [] : $sector_names;

	[ $sug_cats, $cat_conf ] = ose_mig_suggest_categories_for_story( $story->post_title, $story->post_content, $type_names );
	[ $sug_secs, $sec_conf ] = ose_mig_suggest_sectors( $story->post_title, $story->post_content, $sector_names );

	$new_id = 0;
	if ( $apply ) {
		$slug = ose_mig_slug_available( $story->post_name );
		$new_id = wp_insert_post( [
			'post_type'    => 'post',
			'post_status'  => $story->post_status,
			'post_title'   => $story->post_title,
			'post_content' => $story->post_content,
			'post_excerpt' => $story->post_excerpt,
			'post_name'    => $slug,
			'post_date'    => $story->post_date,
			'post_date_gmt'=> $story->post_date_gmt,
			'menu_order'   => $story->menu_order,
		], true );
		if ( is_wp_error( $new_id ) ) {
			$report['skipped'][] = [ 'stories', $story->ID, $new_id->get_error_message() ];
			continue;
		}
		update_post_meta( $new_id, 'migrated_from', 'stories:' . $story->ID );
		update_field( 'is_story', 1, $new_id );
		update_field( 'featured', 0, $new_id );

		$thumb = get_post_thumbnail_id( $story->ID );
		if ( $thumb ) {
			set_post_thumbnail( $new_id, $thumb );
		}

		ose_mig_copy_acf_meta( $story->ID, $new_id, [ 'story', 'card_excerpt', 'mobile_featured_image' ] );

		// Auto-apply only high-confidence
		if ( $cat_conf === 'high' ) {
			$ids = array_filter( array_map( fn( $n ) => ose_mig_ensure_term( $n, 'category' ), $sug_cats ) );
			wp_set_post_terms( $new_id, $ids, 'category', false );
		}
		if ( $sec_conf === 'high' ) {
			$ids = array_filter( array_map( fn( $n ) => ose_mig_ensure_term( $n, 'news-sector' ), $sug_secs ) );
			wp_set_post_terms( $new_id, $ids, 'news-sector', false );
		}
	}

	$row = [
		'source' => 'stories',
		'source_id' => $story->ID,
		'post_id' => $new_id,
		'title' => $story->post_title,
		'suggested_categories' => $sug_cats,
		'category_confidence' => $cat_conf,
		'suggested_sectors' => $sug_secs,
		'sector_confidence' => $sec_conf,
	];
	$report['migrated_stories'][] = $row;
	$suggestions_csv[] = [
		'stories',
		$story->ID,
		$new_id,
		$story->post_title,
		implode( '|', $sug_cats ),
		$cat_conf,
		implode( '|', $sug_secs ),
		$sec_conf,
		'from stories-type/sector + content heuristics',
	];
}

// ---------------------------------------------------------------------------
// Portfolio News → post
// ---------------------------------------------------------------------------
$pn_items = get_posts( [
	'post_type'      => 'portfolio-news',
	'post_status'    => [ 'publish', 'draft', 'private', 'future' ],
	'posts_per_page' => -1,
] );

ose_mig_log( 'Portfolio News found: ' . count( $pn_items ) );

foreach ( $pn_items as $pn ) {
	$already = get_posts( [
		'post_type'      => 'post',
		'post_status'    => 'any',
		'meta_key'       => 'migrated_from',
		'meta_value'     => 'portfolio-news:' . $pn->ID,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	] );
	if ( $already ) {
		$report['skipped'][] = [ 'portfolio-news', $pn->ID, 'already migrated to ' . $already[0] ];
		continue;
	}

	$old_sectors = wp_get_post_terms( $pn->ID, 'portfolio-news-category', [ 'fields' => 'names' ] );
	$old_sectors = is_wp_error( $old_sectors ) ? [] : $old_sectors;
	[ $sug_secs, $sec_conf ] = ose_mig_suggest_sectors( $pn->post_title, $pn->post_content, $old_sectors );

	// Portfolio News stores URL as top-level ACF field `url` (field_688751d6d0be5)
	$url = '';
	if ( function_exists( 'get_field' ) ) {
		$url = (string) get_field( 'url', $pn->ID );
	}
	if ( $url === '' ) {
		$url = (string) get_post_meta( $pn->ID, 'url', true );
	}
	$hashtag = function_exists( 'get_field' ) ? get_field( 'hashtag', $pn->ID ) : '';

	$matches = ose_mig_match_portfolio( $pn->post_title, $pn->post_content );
	$image_action = 'none';
	$matched = null;
	if ( count( $matches ) === 1 && ! empty( $matches[0]['thumb'] ) ) {
		$matched = $matches[0];
		$image_action = 'copy_featured';
	} elseif ( count( $matches ) > 1 ) {
		$image_action = 'ambiguous';
	}

	$new_id = 0;
	if ( $apply ) {
		$slug = ose_mig_slug_available( $pn->post_name );
		$new_id = wp_insert_post( [
			'post_type'    => 'post',
			'post_status'  => $pn->post_status,
			'post_title'   => $pn->post_title,
			'post_content' => $pn->post_content,
			'post_excerpt' => $pn->post_excerpt,
			'post_name'    => $slug,
			'post_date'    => $pn->post_date,
			'post_date_gmt'=> $pn->post_date_gmt,
		], true );
		if ( is_wp_error( $new_id ) ) {
			$report['skipped'][] = [ 'portfolio-news', $pn->ID, $new_id->get_error_message() ];
			continue;
		}
		update_post_meta( $new_id, 'migrated_from', 'portfolio-news:' . $pn->ID );
		update_field( 'is_story', 0, $new_id );
		update_field( 'featured', 0, $new_id );
		if ( $url ) {
			// GraphQL news.externalUrl ← ACF News group field external_url
			// (field_68a6ec7627b74). Do NOT update_field('news') — that name
			// collides with the Flexible Content News relationship field.
			update_field( 'field_68a6ec7627b74', $url, $new_id );
		}

		$cat_id = ose_mig_ensure_term( 'Portfolio News', 'category' );
		if ( $cat_id ) {
			wp_set_post_terms( $new_id, [ $cat_id ], 'category', false );
		}

		// Auto sector copy (high confidence from old taxonomy)
		$sec_ids = [];
		foreach ( $old_sectors as $n ) {
			$mapped = ose_mig_map_sector_name( $n );
			if ( $mapped ) {
				$tid = ose_mig_ensure_term( $mapped, 'news-sector' );
				if ( $tid ) {
					$sec_ids[] = $tid;
				}
			}
		}
		if ( $sec_ids ) {
			wp_set_post_terms( $new_id, $sec_ids, 'news-sector', false );
		}

		if ( $image_action === 'copy_featured' && $matched ) {
			set_post_thumbnail( $new_id, $matched['thumb'] );
		}
	}

	$report['migrated_portfolio_news'][] = [
		'source_id' => $pn->ID,
		'post_id'   => $new_id,
		'title'     => $pn->post_title,
		'external_url' => $url,
		'sectors'   => $sug_secs,
		'image_action' => $image_action,
		'matched_portfolio' => $matched['id'] ?? null,
	];

	$images_csv[] = [
		$pn->ID,
		$new_id,
		$pn->post_title,
		$matched['id'] ?? '',
		$matched['name'] ?? ( count( $matches ) > 1 ? 'MULTIPLE:' . implode( ',', array_column( $matches, 'name' ) ) : '' ),
		$matched['thumb'] ?? '',
		$image_action,
	];

	if ( $sec_conf !== 'high' ) {
		$suggestions_csv[] = [
			'portfolio-news',
			$pn->ID,
			$new_id,
			$pn->post_title,
			'Portfolio News',
			'high',
			implode( '|', $sug_secs ),
			$sec_conf,
			'sector heuristic; taxonomy copy preferred when available',
		];
	}
}

// ---------------------------------------------------------------------------
// Existing posts — category/sector suggestions only
// ---------------------------------------------------------------------------
$posts = get_posts( [
	'post_type'      => 'post',
	'post_status'    => [ 'publish', 'draft' ],
	'posts_per_page' => -1,
	'meta_query'     => [
		[
			'key'     => 'migrated_from',
			'compare' => 'NOT EXISTS',
		],
	],
] );

ose_mig_log( 'Existing news posts: ' . count( $posts ) );

foreach ( $posts as $post ) {
	if ( get_field( 'is_story', $post->ID ) ) {
		continue;
	}
	$old_cats = wp_get_post_terms( $post->ID, 'category', [ 'fields' => 'names' ] );
	$old_cats = is_wp_error( $old_cats ) ? [] : $old_cats;
	[ $sug_cats, $cat_conf ] = ose_mig_suggest_categories_for_news( $post->post_title, $post->post_content, $old_cats );
	[ $sug_secs, $sec_conf ] = ose_mig_suggest_sectors( $post->post_title, $post->post_content, [] );

	$suggestions_csv[] = [
		'post',
		$post->ID,
		$post->ID,
		$post->post_title,
		implode( '|', $sug_cats ),
		$cat_conf,
		implode( '|', $sug_secs ),
		$sec_conf,
		'legacy news remapping suggestions',
	];

	// Existing posts: never auto-replace categories on --apply; CSV only.
}

// Write outputs
$report_path = $outdir . '/dry-run-report.json';
file_put_contents( $report_path, wp_json_encode( $report, JSON_PRETTY_PRINT ) );

$sug_path = $outdir . '/suggestions.csv';
$sfh = fopen( $sug_path, 'w' );
foreach ( $suggestions_csv as $row ) {
	fputcsv( $sfh, $row );
}
fclose( $sfh );

$img_path = $outdir . '/image-matches.csv';
$ifh = fopen( $img_path, 'w' );
foreach ( $images_csv as $row ) {
	fputcsv( $ifh, $row );
}
fclose( $ifh );

ose_mig_log( 'Report: ' . $report_path );
ose_mig_log( 'Suggestions CSV: ' . $sug_path );
ose_mig_log( 'Image matches CSV: ' . $img_path );
ose_mig_log( 'Mode: ' . ( $apply ? 'APPLY' : 'DRY-RUN' ) );
ose_mig_log( 'Stories processed: ' . count( $report['migrated_stories'] ) );
ose_mig_log( 'Portfolio News processed: ' . count( $report['migrated_portfolio_news'] ) );

WP_CLI::success( $apply ? 'Migration applied (review CSVs for remaining suggestions).' : 'Dry-run complete. Re-run with --apply on staging when ready.' );
