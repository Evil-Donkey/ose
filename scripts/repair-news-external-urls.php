<?php
/**
 * Backfill news.externalUrl on posts migrated from portfolio-news.
 *
 * Root cause: migrate wrote news_external_url / wrong ACF "news" group update.
 * Correct ACF field is external_url (field_68a6ec7627b74) on the News group.
 *
 *   wp eval-file /path/to/scripts/repair-news-external-urls.php
 *   wp eval-file /path/to/scripts/repair-news-external-urls.php apply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run via WP-CLI\n" );
}

$apply = in_array( 'apply', $GLOBALS['argv'] ?? [], true )
	|| getenv( 'OSE_NEWS_MIGRATE' ) === 'apply';

const OSE_NEWS_EXTERNAL_URL_KEY = 'field_68a6ec7627b74';

$posts = get_posts( [
	'post_type'      => 'post',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'meta_key'       => 'migrated_from',
	'meta_compare'   => 'LIKE',
	'meta_value'     => 'portfolio-news:',
] );

WP_CLI::log( 'Migrated portfolio-news posts: ' . count( $posts ) );
WP_CLI::log( 'Mode: ' . ( $apply ? 'APPLY' : 'DRY-RUN' ) );

$fixed = 0;
$skipped = 0;
$missing_source = 0;

foreach ( $posts as $post ) {
	$from = (string) get_post_meta( $post->ID, 'migrated_from', true );
	if ( ! preg_match( '/^portfolio-news:(\d+)$/', $from, $m ) ) {
		$skipped++;
		continue;
	}
	$pn_id = (int) $m[1];

	$current = get_field( 'external_url', $post->ID );
	if ( is_string( $current ) && $current !== '' ) {
		$skipped++;
		continue;
	}

	$url = '';
	if ( function_exists( 'get_field' ) ) {
		$url = (string) get_field( 'url', $pn_id );
	}
	if ( $url === '' ) {
		$url = (string) get_post_meta( $pn_id, 'url', true );
	}
	if ( $url === '' ) {
		$url = (string) get_post_meta( $post->ID, 'news_external_url', true );
	}
	if ( $url === '' ) {
		$missing_source++;
		WP_CLI::warning( "No URL for post {$post->ID} (from PN {$pn_id}): {$post->post_title}" );
		continue;
	}

	WP_CLI::log( ( $apply ? 'FIX' : 'WOULD FIX' ) . " post {$post->ID} ← {$url}" );

	if ( $apply ) {
		update_field( OSE_NEWS_EXTERNAL_URL_KEY, $url, $post->ID );
		// Clean mistaken flexible-content "news" relationship meta if present
		$news_ref = get_post_meta( $post->ID, '_news', true );
		if ( $news_ref === 'field_6842f5c9d05c0' ) {
			delete_post_meta( $post->ID, 'news' );
			delete_post_meta( $post->ID, '_news' );
		}
	}
	$fixed++;
}

WP_CLI::success( ( $apply ? 'Fixed' : 'Would fix' ) . " {$fixed}; skipped {$skipped}; missing source URL {$missing_source}." );
if ( ! $apply && $fixed > 0 ) {
	WP_CLI::log( 'Re-run with: wp eval-file …/repair-news-external-urls.php apply' );
}
