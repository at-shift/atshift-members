<?php
/** Exercise the WordPress 7.2+ random result filter using disposable fixtures. */
if ( PHP_SAPI !== 'cli' ) { exit( 1 ); }

$root = realpath( getenv( 'ATSHME_TEST_ROOT' ) ?: '' );
if ( ! $root || ! preg_match( '#^/(private/)?tmp/#', $root ) ) {
    throw new RuntimeException( 'Use a disposable local WordPress installation.' );
}
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! in_array( DB_NAME, [ 'atshme_test', 'wp72compat' ], true ) || ! function_exists( 'wp_is_random_content_query' ) ) {
    throw new RuntimeException( 'Use a disposable WordPress 7.2+ installation.' );
}

$original_query = $GLOBALS['wp_the_query'];
$original_user = get_current_user_id();
$ids = [];
try {
    foreach ( [ 'Public fixture', 'Members fixture' ] as $title ) {
        $id = wp_insert_post( [ 'post_title' => $title, 'post_status' => 'publish' ], true );
        if ( is_wp_error( $id ) ) { throw new RuntimeException( 'Could not create fixture.' ); }
        $ids[] = $id;
    }
    update_post_meta( $ids[1], '_atshme_members_only', '1' );
    $posts = array_map( 'get_post', $ids );
    $query = new WP_Query();
    $GLOBALS['wp_the_query'] = $query;
    wp_set_current_user( 0 );
    $query->parse_query( [ 'post_type' => 'post' ] );
    if ( Atshift\Membership\Content::random_visible_posts( $posts, $query ) !== $posts ) {
        throw new RuntimeException( 'Ordinary queries must be unchanged by the random filter.' );
    }
    $query->parse_query( [ 'post_type' => 'post', 'random' => '1' ] );
    if ( ! wp_is_random_content_query( $query ) || Atshift\Membership\Content::random_visible_posts( $posts, $query ) !== [ $posts[0] ] ) {
        throw new RuntimeException( 'Random selection must respect the current audience.' );
    }
    echo "PASS: ordinary query untouched; random results respect the current audience.\n";
} finally {
    $GLOBALS['wp_the_query'] = $original_query;
    wp_set_current_user( $original_user );
    foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
}
