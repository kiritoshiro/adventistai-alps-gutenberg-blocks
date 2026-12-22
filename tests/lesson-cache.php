<?php
// Standalone checks of the lesson pages' prefetching and purging; the Cloudflare plugin itself is not loaded.
define('ABSPATH', __DIR__ . '/');
$GLOBALS['hooks'] = $GLOBALS['cron'] = $GLOBALS['got'] = [];
function add_action($hook, $fn, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook] = $fn; }
function add_filter($hook, $fn, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook] = $fn; $GLOBALS['args'] = $args; }
function do_action($hook, $id) { $GLOBALS['fired'][] = [$hook, $id]; }
function get_post_status($id) { return get_post($id)->post_status; }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function wp_strip_all_tags($s) { return trim(strip_tags($s)); }
function absint($n) { return abs((int) $n); }
function get_post($id) { foreach ($GLOBALS['posts'] as $p) { if ($p->ID === $id) { return $p; } } return null; }
function get_the_title($p) { return $p->post_title; }
function get_the_category($id) { $cat = get_post($id)->cat; return $cat ? [(object) ['term_id' => $cat]] : []; }
function get_permalink($p) { $id = is_object($p) ? $p->ID : $p; return get_post($id) ? 'https://example.test/' . $id . '/' : false; }
function has_block($name, $post) { $post = is_object($post) ? $post : get_post($post); return false !== strpos($post->post_content, '<!-- wp:' . $name); }
function wp_next_scheduled($hook, $args) { return in_array([$hook, $args], $GLOBALS['cron'], true); }
function wp_schedule_single_event($time, $hook, $args) { $GLOBALS['cron'][] = [$hook, $args]; }
function wp_remote_get($url, $args) { $GLOBALS['got'][] = $url; return $GLOBALS['code'] ?? 200; }
function wp_remote_retrieve_response_code($r) { return $r; }
class WP_Query {
    public $posts;
    public function __construct($args) {
        $this->posts = array_values(array_filter($GLOBALS['posts'], function ($p) use ($args) {
            return $p->post_type === $args['post_type'] && in_array($p->post_status, (array) $args['post_status'], true) && (! isset($args['cat']) || $p->cat === $args['cat']);
        }));
    }
}
function post($id, $type, $title, $content, $cat = 0, $status = 'publish') {
    return (object) ['ID' => $id, 'post_type' => $type, 'post_title' => $title, 'post_content' => $content, 'cat' => $cat, 'post_status' => $status];
}
$nav = '<!-- wp:alps-gutenberg-blocks/lesson-nav {"page":5} /--><p>Text</p><!-- wp:alps-gutenberg-blocks/lesson-nav {"layout":"pager","page":5} /-->';
$quarters = '<!-- wp:alps-gutenberg-blocks/lesson-nav {"layout":"quarters"} /-->';
$GLOBALS['posts'] = [
    post(1, 'post', '#1 Pirma', $nav, 92), post(2, 'post', '#2 Antra', $nav, 92), post(3, 'post', '#3 Trečia', $nav, 92, 'future'),
    post(4, 'post', 'Naujiena', '<p>News</p>', 92),
    post(5, 'page', 'Pranašystės (2027/I)', $quarters), post(6, 'page', 'Dovana (2026/IV)', $quarters), post(7, 'page', 'Sena (2016/IV)', '<p>Old</p>'), post(8, 'page', 'Kontaktai', '<p>x</p>'),
    post(9, 'post', '#4 Išmesta', $nav, 92, 'trash'), post(10, 'post', '#1 Be puslapio', '<!-- wp:alps-gutenberg-blocks/lesson-nav {"category":"93","page":999} /-->', 0),
    post(11, 'post', '#2 Kita', '<!-- wp:alps-gutenberg-blocks/lesson-nav /-->', 93),
];
require dirname(__DIR__) . '/src/lesson-list/class-lesson-list-block.php';
require dirname(__DIR__) . '/src/lesson-nav/class-lesson-nav-block.php';
require dirname(__DIR__) . '/src/lesson-nav/class-lesson-cache.php';
$failures = 0;
function check($label, $ok) { global $failures; $failures += $ok ? 0 : 1; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
$cache = new ALPS\Gutenberg\Blocks\LessonCache();
$cache->init();
$u = function (...$ids) { return array_map(function ($id) { return "https://example.test/$id/"; }, $ids); };
$purge = function ($id) use ($cache) { $GLOBALS['cron'] = []; $r = $cache->purge(['https://example.test/own/'], $id); sort($r); return array_values(array_diff($r, ['https://example.test/own/'])); };

check('hooks, with the post ID for the filter', isset($GLOBALS['hooks']['wp_load_speculation_rules'], $GLOBALS['hooks']['cloudflare_purge_by_url'], $GLOBALS['hooks']['alps_gb_warm_lessons']) && 2 === $GLOBALS['args']);

check('a lesson purges its published quarter and the quarter page', $purge(1) === $u(2, 4, 5));
check('then loads them and the lesson itself', $GLOBALS['cron'] === [['alps_gb_warm_lessons', [$u(1, 2, 4, 5)]]]);
$cache->purge([], 1);
$cache->purge([], 2);
check('one loading for several lessons of a quarter', count($GLOBALS['cron']) === 1);
check('a trashed lesson purges the rest', $purge(9) === $u(1, 2, 4, 5));
check('and is not loaded itself', $GLOBALS['cron'][0][1][0] === $u(1, 2, 4, 5));
check('a category in the block, a missing quarter page skipped', $purge(10) === $u(11));
check('another post keeps the plugin\'s own list', $purge(4) === [] && $GLOBALS['cron'] === []);
check('a quarter page purges the pages listing all quarters', $purge(5) === $u(6));
check('an old quarter page too', $purge(7) === $u(5, 6));
check('another page adds nothing', $purge(8) === [] && $purge(404) === []);

// A lesson moved to another quarter; the block editor saves the category last.
$GLOBALS['fired'] = [];
$cache->remember(2);
get_post(2)->post_content = str_replace('"page":5', '"page":6', $nav);
check('the old quarter page is purged with the new one', $purge(2) === $u(1, 4, 5, 6));
get_post(2)->cat = 93;
$cache->moved(2, [93], [93], 'category', false, [92]);
check('the new category starts another purge', $GLOBALS['fired'] === [['alps_gb_lesson_changed', 2]] && in_array('alps_gb_lesson_changed', $GLOBALS['hooks']['cloudflare_purge_url_actions'](['deleted_post']), true));
check('with both quarters', $purge(2) === $u(1, 11, 4, 5, 6));
$cache->moved(2, [93], [93], 'category', false, [93]);
$cache->moved(2, [7], [7], 'post_tag', false, []);
$cache->moved(4, [93], [93], 'category', false, [92]);
$cache->moved(3, [93], [93], 'category', false, [92]);
check('nothing for the same category, tags, other or scheduled posts', count($GLOBALS['fired']) === 1);

$cache->remember(6);
get_post(6)->post_title = 'Archyvas';
check('a page that stops being a quarter page is purged from the lists', $purge(6) === $u(5));
$cache->remember(8);
check('any other page still adds nothing', $purge(8) === []);

// Permanent deletion: before_delete_post, then the category is gone when the filter runs.
$GLOBALS['hooks']['before_delete_post'](11);
get_post(11)->cat = 0;
check('a deleted lesson purges the quarter it was in', $purge(11) === $u(2));

$cache->warm($u(1, 2));
check('loads every address', $GLOBALS['got'] === $u(1, 2));
$GLOBALS['code'] = 503;
$cache->warm($u(4, 5));
check('stops when the site does not answer', $GLOBALS['got'] === $u(1, 2, 4));

$rules = new class { public $added; public function add_rule($mode, $id, $rule) { $this->added = [$mode, $id, $rule]; } };
$cache->prefetch($rules);
check('prefetches this site\'s lesson links on hover', $rules->added[0] === 'prefetch' && $rules->added[2]['eagerness'] === 'moderate' && $rules->added[2]['where']['and'][0] === ['href_matches' => '/*']);
exit($failures ? 1 : 0);
