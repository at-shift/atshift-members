<?php
/** Run with Members active in a disposable installation, with or without Pro. */
use Atshift\Membership\{Directory, Sitemaps};

if ( PHP_SAPI !== 'cli' ) { exit( 1 ); }
$root = realpath( getenv( 'ATSHME_TEST_ROOT' ) ?: '' );
if ( ! $root || ! preg_match( '#^/(private/)?tmp/#', $root ) ) {
    throw new RuntimeException( 'Use a disposable local WordPress installation.' );
}
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! in_array( DB_NAME, [ 'atshme_sitemaps', 'atshme_test', 'wp72compat' ], true ) || ! class_exists( Sitemaps::class ) ) {
    throw new RuntimeException( 'Use a disposable local Members installation.' );
}
$original = get_current_user_id();
$ids = [];
$check = static function ( $ok, $what ) {
    if ( ! $ok ) { throw new RuntimeException( $what ); }
};
$view = 'members';
$options = static function () use ( &$view ) { return [ 'enabled' => true, 'view' => $view ]; };
$limit = static function ( $args ) use ( &$ids ) {
    $args['post__in'] = array_values( $ids );
    $args['post__not_in'] = [ $ids['skipped'] ];
    return $args;
};
try {
    wp_set_current_user( 1 );
    foreach ( [
        'open' => 'Everyone', 'skipped' => 'Other exclusion', 'literal' => '[[atshme_account]]',
        'similar' => '[atshme_accounting]', 'manual' => '<!-- wp:shortcode -->[atshme_account]<!-- /wp:shortcode -->',
        'dashboard' => '[atshme_dashboard]', 'legacy' => '[asm_account_edit]', 'image' => '[atshme_image id="2"]',
        'workspace' => '[atshme_workspace]', 'preferences' => '[atshme_notice_preferences]',
        'private' => 'Members', 'branch' => 'Branch', 'lock' => 'Pending', 'directory' => '[atshme_member_directory]',
    ] as $key => $content ) {
        $id = wp_insert_post( [
            'post_type' => 'page', 'post_title' => 'Sitemap fixture ' . $key, 'post_content' => $content, 'post_status' => 'publish',
        ], true );
        $check( ! is_wp_error( $id ) && 'publish' === get_post_status( $id ), 'Fixture ' . $key );
        $ids[ $key ] = $id;
    }
    update_post_meta( $ids['private'], '_atshme_members_only', '1' );
    update_post_meta( $ids['branch'], '_atshme_audience', 'branch:osaka' );
    update_post_meta( $ids['lock'], '_atshme_publication_lock', '1' );
    add_filter( 'pre_option_' . Directory::OPTION, $options );
    add_filter( 'wp_sitemaps_posts_query_args', $limit, 8 );
    Sitemaps::reset();
    $provider = new WP_Sitemaps_Posts();
    foreach ( [ 0, 1 ] as $viewer ) {
        wp_set_current_user( $viewer );
        $actual = array_column( $provider->get_url_list( 1, 'page' ), 'loc' );
        $expected = array_map( 'get_permalink', [ $ids['open'], $ids['literal'], $ids['similar'] ] );
        if ( 'posts' === get_option( 'show_on_front' ) ) { $expected[] = home_url( '/' ); }
        sort( $actual );
        sort( $expected );
        $check( $actual === $expected, 'Core sitemap for user ' . $viewer );
    }
    foreach ( [ 'wpseo_exclude_from_sitemap_by_post_ids', 'aioseo_sitemap_exclude_posts', 'the_seo_framework_sitemap_exclude_ids' ] as $hook ) {
        $skip = apply_filters( $hook, [ $ids['skipped'] ] );
        $check( ! array_diff( [ $ids['manual'], $ids['workspace'], $ids['skipped'] ], $skip ) && ! in_array( $ids['open'], $skip, true ), $hook );
    }
    foreach ( [ 'slim_seo_sitemap_post_type_query_args', 'seopress_sitemaps_single_query' ] as $hook ) {
        $args = apply_filters( $hook, [ 'post__in' => [ $ids['branch'] ] ] );
        $check( [ 0 ] === $args['post__in'], $hook );
    }
    $check( false === apply_filters( 'rank_math/sitemap/entry', [], 'post', get_post( $ids['private'] ) ), 'Rank Math' );
    $check( '' === apply_filters( 'sm_xml_sitemap_post_url', 'url', get_post( $ids['preferences'] ) ), 'Google sitemap' );
    $check( apply_filters( 'xmlsf_excluded', false, $ids['directory'] ), 'Restricted directory' );
    $view = 'public';
    Sitemaps::reset();
    $check( ! apply_filters( 'xmlsf_excluded', false, $ids['directory'] ), 'Public directory' );
    update_post_meta( $ids['open'], '_atshme_members_only', '1' );
    $check( apply_filters( 'xmlsf_news_excluded', false, $ids['open'] ), 'New restriction' );
    delete_post_meta( $ids['open'], '_atshme_members_only' );
    $check( ! apply_filters( 'xmlsf_news_excluded', false, $ids['open'] ), 'Restriction removed' );
    echo "PASS: public and restricted sitemap entries, Pro shortcodes, provider filters and visibility changes.\n";
} finally {
    remove_filter( 'pre_option_' . Directory::OPTION, $options );
    remove_filter( 'wp_sitemaps_posts_query_args', $limit, 8 );
    wp_set_current_user( $original );
    foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
}
