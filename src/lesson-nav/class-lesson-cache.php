<?php
namespace ALPS\Gutenberg\Blocks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Keeps cached lesson pages fast and correct: links between lessons are
 * prefetched on hover, and since every lesson lists the others, changing one
 * also purges the rest of its quarter from Cloudflare (the Cloudflare plugin
 * purges only the changed post and its archives) and loads them again.
 */
class LessonCache
{
    const WARM = 'alps_gb_warm_lessons';
    const CHANGED = 'alps_gb_lesson_changed';

    /** Before this request changed it: lesson ID => its [category, quarter page] pairs, page ID => whether it was a quarter page. */
    private static $before = [];

    public function init()
    {
        add_action('wp_load_speculation_rules', [$this, 'prefetch']);
        add_filter('cloudflare_purge_by_url', [$this, 'purge'], 10, 2);
        add_action(self::WARM, [$this, 'warm']);
        add_action('pre_post_update', [$this, 'remember']);
        add_action('before_delete_post', [$this, 'remember']);
        add_action('set_object_terms', [$this, 'moved'], 10, 6);
    }

    public function remember($postId)
    {
        $post = get_post($postId);
        if ($post && in_array($post->post_type, ['post', 'page'], true) && ! isset(self::$before[$post->ID])) {
            self::$before[$post->ID] = 'page' === $post->post_type ? self::isQuarter($post) : LessonNavBlock::uses($post);
        }
    }

    private static function isQuarter($page)
    {
        return null !== LessonNavBlock::quarter(wp_strip_all_tags(get_the_title($page)));
    }

    /**
     * The block editor saves a post's categories after its status, so by then the
     * Cloudflare plugin has already purged: purge again with the new quarter.
     */
    public function moved($postId, $terms, $termIds, $taxonomy, $append, $oldTermIds)
    {
        if ('category' === $taxonomy && (array_diff($termIds, $oldTermIds) || array_diff($oldTermIds, $termIds)) && 'publish' === get_post_status($postId) && has_block('alps-gutenberg-blocks/lesson-nav', $postId)) {
            do_action(self::CHANGED, $postId);
        }
    }

    /** WordPress prefetches a link when it is pressed; lesson links already on hover (WordPress 6.8+). */
    public function prefetch($rules)
    {
        $rules->add_rule('prefetch', 'alps-lessons', [
            'source' => 'document',
            'where' => ['and' => [
                ['href_matches' => '/*'],
                ['selector_matches' => '.alps-ln a, .alps-ll a'],
                ['not' => ['selector_matches' => '[aria-current]']],
            ]],
            'eagerness' => 'moderate',
        ]);
    }

    /**
     * Adds the pages that show the changed lesson, or the changed quarter page, in
     * their navigation; for a lesson moved to another quarter, those of both.
     */
    public function purge($urls, $postId)
    {
        $post = get_post($postId);
        $related = $post ? array_diff(self::related($post), [get_permalink($post)]) : [];
        if (! $related) {
            return $urls;
        }
        // After the purge, which follows this filter.
        $all = array_values(array_unique(array_merge('publish' === $post->post_status ? [get_permalink($post)] : [], $related)));
        sort($all); // Saving several lessons of a quarter schedules it once.
        if (! wp_next_scheduled(self::WARM, [$all])) {
            wp_schedule_single_event(time() + 30, self::WARM, [$all]);
        }
        return array_merge((array) $urls, array_values($related));
    }

    private static function related($post)
    {
        $pages = [];
        if ('page' === $post->post_type && (! empty(self::$before[$post->ID]) || self::isQuarter($post))) {
            // The quarter pages that list all quarters.
            $pages = array_filter(self::posts(['post_type' => 'page', 'posts_per_page' => -1]), function ($page) {
                return has_block('alps-gutenberg-blocks/lesson-nav', $page);
            });
        } elseif ('post' === $post->post_type) {
            foreach (array_unique(array_merge(self::$before[$post->ID] ?? [], LessonNavBlock::uses($post)), SORT_REGULAR) as [$category, $page]) {
                $pages = array_merge($pages, '' === $category ? [] : self::posts((new LessonListBlock())->queryArgs(['category' => $category], false)), $page ? [$page] : []);
            }
        }
        return array_unique(array_filter(array_map('get_permalink', $pages)));
    }

    private static function posts($args)
    {
        return (new \WP_Query($args + ['post_status' => 'publish', 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false]))->posts;
    }

    /** One after another, so the server renders one page at a time. */
    public function warm($urls)
    {
        foreach ((array) $urls as $url) {
            $code = (int) wp_remote_retrieve_response_code(wp_remote_get($url, ['timeout' => 10]));
            if (! $code || $code >= 500) {
                return; // The site is down or failing: do not hold WP-Cron.
            }
        }
    }
}

// The Cloudflare plugin reads this list as it loads, before "init"; it purges the post given to each action.
add_filter('cloudflare_purge_url_actions', function ($actions) {
    return array_merge((array) $actions, [LessonCache::CHANGED]);
});
