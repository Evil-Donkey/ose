<?php
/**
 * WordPress GraphQL Configuration
 * Add this to your WordPress theme's functions.php or as a plugin
 *
 * Increases GraphQL connection limits (also mirrored in wordpress-extra.php).
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Increase GraphQL query limits
 */
function increase_graphql_limits() {
    add_filter('graphql_connection_max_query_amount', function($amount) {
        return 1000;
    });
}
add_action('init', 'increase_graphql_limits');

/**
 * Improve GraphQL pagination performance hooks (no-op placeholders kept for
 * sites that already load this file).
 */
function improve_graphql_pagination() {
    add_filter('graphql_connection_should_execute', function($should_execute, $source, $args, $context, $info) {
        return $should_execute;
    }, 10, 5);

    add_filter('graphql_connection_query_args', function($query_args, $source, $args, $context, $info) {
        return $query_args;
    }, 10, 4);
}
add_action('init', 'improve_graphql_pagination');
