<?php
namespace Atshift\Membership;
defined('ABSPATH') || exit;

/** A sitemap is public even if an operator is generating it while signed in. */
final class Sitemaps {
    private const PRIVATE_TYPES = [
        'atshme_post', 'atshme_notice', 'atshme_campaign', 'atshme_review',
        'atshme_cat_review', 'atshme_mcp_review',
    ];
    private static $excluded;

    public static function hooks() {
        add_filter('wp_sitemaps_post_types', static fn($types) => array_diff_key($types, array_flip(self::PRIVATE_TYPES)), PHP_INT_MAX);
        add_filter('wp_sitemaps_add_provider', static fn($provider, $name) => $name === 'users' ? false : $provider, PHP_INT_MAX, 2);

        // Core (also SEO SIMPLE PACK and XML Sitemap & Google News in core mode),
        // SEOPress and Slim SEO use WP_Query. Keep their existing filters and pagination.
        foreach (['wp_sitemaps_posts_query_args', 'seopress_sitemaps_single_query', 'slim_seo_sitemap_post_type_query_args'] as $hook) {
            add_filter($hook, [self::class, 'query'], PHP_INT_MAX);
        }
        foreach (['wpseo_exclude_from_sitemap_by_post_ids', 'aioseo_sitemap_exclude_posts',
                  'the_seo_framework_sitemap_exclude_ids'] as $hook) {
            add_filter($hook, [self::class, 'exclude_ids'], PHP_INT_MAX);
        }
        foreach (['wpseo_sitemap_exclude_post_type', 'rank_math/sitemap/exclude_post_type'] as $hook) {
            add_filter($hook, static fn($skip, $type) => $skip || in_array($type, self::PRIVATE_TYPES, true), PHP_INT_MAX, 2);
        }
        add_filter('rank_math/sitemap/entry', static function($entry, $kind, $object) {
            if ($kind === 'user' || ($kind === 'post' && self::excluded($object->ID))) return false;
            return $entry;
        }, PHP_INT_MAX, 3);
        foreach (['xmlsf_excluded', 'xmlsf_news_excluded'] as $hook) {
            add_filter($hook, static fn($skip, $id) => $skip || self::excluded($id), PHP_INT_MAX, 2);
        }
        add_filter('xmlsf_post_types', static fn($types) => array_diff($types, self::PRIVATE_TYPES), PHP_INT_MAX);
        if (defined('XMLSF_DIR')) {
            add_action('wp_before_load_template', [self::class, 'xmlsf_template'], PHP_INT_MAX);
        }

        // Yoast and AIOSEO may add the static front page outside the normal list.
        foreach (['wpseo_sitemap_post_type_first_links', 'aioseo_sitemap_posts'] as $hook) {
            add_filter($hook, [self::class, 'front_page'], PHP_INT_MAX);
        }
        add_filter('seopress_sitemaps_url', static function($xml, $entry) {
            return self::hidden_home() && self::home_entry($entry) ? '' : $xml;
        }, PHP_INT_MAX, 2);

        // XML Sitemap Generator for Google persists its filtered exclusion list.
        // Filter URLs at render time instead, so republishing never requires a settings edit.
        add_filter('sm_xml_sitemap_post_url', static function($url, $post) {
            return self::excluded($post->ID) ? '' : $url;
        }, PHP_INT_MAX, 2);
        add_action('sm_build_content', [self::class, 'before_misc'], 9, 2);

        foreach (['wpseo_sitemap_exclude_author', 'aioseo_sitemap_author_archives', 'sm_sitemap_exclude_author'] as $hook) {
            add_filter($hook, '__return_empty_array', PHP_INT_MAX);
        }
        add_filter('seopress_sitemaps_author_query', static function($args) {
            $args['include'] = [0];
            return $args;
        }, PHP_INT_MAX);
        add_filter('slim_seo_user_sitemap', '__return_false', PHP_INT_MAX);
        add_filter('xmlsf_skip_user', '__return_true', PHP_INT_MAX);

        // A cached XML document can bypass the exclusion hooks entirely after a
        // change to member metadata, directory options or the set of plugins.
        add_filter('wpseo_enable_xml_sitemap_transient_caching', '__return_false', PHP_INT_MAX);
        add_filter('rank_math/sitemap/enable_caching', '__return_false', PHP_INT_MAX);
        add_filter('the_seo_framework_sitemap_endpoint_list', static function($endpoints) {
            foreach (['base', 'index'] as $key) {
                if (isset($endpoints[$key])) $endpoints[$key]['cache_id'] = null;
            }
            return $endpoints;
        }, PHP_INT_MAX);

        foreach (['clean_post_cache', 'switch_blog'] as $hook) {
            add_action($hook, [self::class, 'reset']);
        }
        foreach (['added', 'updated', 'deleted'] as $event) {
            add_action($event . '_option', static function($key) {
                if (in_array($key, ['atshme_pages', 'atshme_home_page', Directory::OPTION], true)) self::reset();
            });
            foreach (['post', 'user'] as $object) {
                add_action($event . '_' . $object . '_meta', static function($mid, $id, $key) {
                    if (str_starts_with($key, '_atshme_')) self::reset();
                }, 10, 3);
            }
        }
    }

    public static function reset() {
        self::$excluded = null;
    }

    public static function xmlsf_template($file) {
        // XML Sitemap & Google News hard-codes the homepage when every post
        // was filtered out. Only intercept that literal in its two feed templates.
        if (!in_array($file, [XMLSF_DIR . '/views/feed-sitemap-posttype.php', XMLSF_DIR . '/views/feed-sitemap-news.php'], true)
            || !self::hidden_home()) return;
        $fallback = '<url><loc>' . esc_url(home_url()) . '</loc></url>';
        if (!ob_start(static fn($xml) => str_replace($fallback, '', $xml))) self::unavailable();
        $level = ob_get_level();
        $finish = static function($loaded) use ($file, $level, &$finish) {
            if ($loaded !== $file) return;
            remove_action('wp_after_load_template', $finish, 0);
            if (ob_get_level() === $level) ob_end_flush();
        };
        add_action('wp_after_load_template', $finish, 0);
    }

    public static function before_misc($generator, $type) {
        if ($type !== 'misc' || !self::hidden_home() || !$generator->get_option('in_home')) return;
        // The misc builder emits the site root separately. Restore its in-memory
        // setting immediately after rendering, before any subsequent build.
        $original = $generator->get_option('in_home');
        $generator->set_option('in_home', false);
        $restore = static function() use ($generator, $original, &$restore) {
            $generator->set_option('in_home', $original);
            remove_action('sm_build_content', $restore, 11);
        };
        add_action('sm_build_content', $restore, 11, 0);
    }

    public static function query($args) {
        if (in_array($args['post_type'] ?? '', self::PRIVATE_TYPES, true)) {
            $args['post__in'] = [0];
            return $args;
        }
        $skip = self::exclude_ids($args['post__not_in'] ?? []);
        // WordPress ignores post__not_in when post__in is nonempty.
        if (!empty($args['post__in'])) {
            $args['post__in'] = array_values(array_diff(wp_parse_id_list($args['post__in']), $skip)) ?: [0];
        } else {
            $args['post__not_in'] = $skip;
        }
        return $args;
    }

    private static function hidden_home() {
        return 'page' === get_option('show_on_front') && self::excluded(get_option('page_on_front'));
    }

    private static function home_entry($entry) {
        return untrailingslashit($entry['loc'] ?? '') === untrailingslashit(home_url('/'));
    }

    public static function front_page($entries) {
        if (!self::hidden_home()) return $entries;
        return array_values(array_filter($entries, static fn($entry) => !self::home_entry($entry)));
    }

    public static function exclude_ids($ids) {
        return array_values(array_unique(array_merge(wp_parse_id_list($ids), array_keys(self::index()))));
    }

    private static function excluded($id) {
        return isset(self::index()[(int) $id]);
    }

    /** Resolve once per request, independent of the current viewer and active Pro license. */
    private static function index() {
        if (self::$excluded !== null) return self::$excluded;
        global $wpdb;
        $ids = array_values((array) get_option('atshme_pages', []));
        $ids[] = (int) get_option('atshme_home_page');
        // Sitemap providers also read posts directly, without WordPress visibility filters.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-local index, invalidated on content and membership changes.
        $restricted = $wpdb->get_col($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key IN (%s, %s, %s) OR (meta_key = %s AND meta_value = '1')
             UNION SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->usermeta} u ON p.post_author = u.user_id
             WHERE u.meta_key = '_atshme_state' AND u.meta_value IN ('withdrawn','withdrawing')
             UNION SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN (%s,%s,%s,%s,%s,%s)",
            Audience::META, '_atshme_publication_lock', Files::META, '_atshme_members_only',
            self::PRIVATE_TYPES[0], self::PRIVATE_TYPES[1], self::PRIVATE_TYPES[2],
            self::PRIVATE_TYPES[3], self::PRIVATE_TYPES[4], self::PRIVATE_TYPES[5]
        ));
        if ($wpdb->last_error) self::unavailable();
        $excluded = array_fill_keys(array_filter(array_map('absint', array_merge($ids, $restricted))), true);

        // Narrow the scan before parsing. Do not execute a shortcode or load every
        // post into the object cache. Older sites may still have legacy aliases.
        $tags = array_column(Screens::definitions(), 1);
        $tags = array_merge($tags, ['atshme_dashboard', 'atshme_account_links', 'atshme_post_links',
            'atshme_approval_status', 'atshme_attachments', 'atshme_image', 'atshme_workspace', 'atshme_notice_preferences']);
        $directory = Directory::options();
        if (!$directory['enabled'] || $directory['view'] !== 'public') $tags[] = 'atshme_member_directory';
        foreach ($tags as $tag) $tags[] = Legacy::name(substr($tag, strlen('atshme_')));
        $pattern = '/' . get_shortcode_regex($tags) . '/';
        $after = 0;
        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded candidate batches for this sitemap request only.
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT ID, post_content FROM {$wpdb->posts}
                 WHERE post_status = 'publish' AND ID > %d AND (post_content LIKE %s OR post_content LIKE %s)
                 ORDER BY ID LIMIT 100",
                $after, '%' . $wpdb->esc_like('[atshme_') . '%', '%' . $wpdb->esc_like('[' . Legacy::name('')) . '%'
            ));
            if ($wpdb->last_error) self::unavailable();
            foreach ($rows as $row) {
                $after = (int) $row->ID;
                $count = preg_match_all($pattern, $row->post_content, $matches, PREG_SET_ORDER);
                if (false === $count) $excluded[$after] = true;
                foreach ($matches as $match) {
                    if ($match[1] !== '[' || $match[6] !== ']') {
                        $excluded[$after] = true;
                        break;
                    }
                }
            }
        } while (count($rows) === 100);
        self::$excluded = $excluded;
        return $excluded;
    }

    private static function unavailable() {
        // Never serve an unfiltered document after a failed lookup.
        nocache_headers();
        wp_die(esc_html(get_status_header_desc(503)), '', ['response' => 503]);
    }
}
