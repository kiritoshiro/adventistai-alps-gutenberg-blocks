<?php
// Standalone renderer regressions for the lesson navigation; real WordPress/editor checks are separate.
define('ABSPATH', __DIR__ . '/');
define('ALPS_GUTENBERG_VERSION', 'test');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
define('DAY_IN_SECONDS', 86400);
define('WPINC', 'wp-includes');
function get_option($name) { return $GLOBALS['options'][$name] ?? false; }
function update_option($name, $value, $autoload) { $GLOBALS['options'][$name] = $value; $GLOBALS['saves'] = ($GLOBALS['saves'] ?? 0) + 1; }
eval('namespace WpOrg\\Requests; class Requests { static function request_multiple($r, $o) { $GLOBALS["asked"][] = array_keys($r); if (!empty($GLOBALS["offline"])) { throw new \\Exception("offline"); } return array_map(function ($q) { preg_match("~vi/(.{11})/~", $q["url"], $m); return (object) ["status_code" => $GLOBALS["codes"][$m[1]] ?? 200]; }, $r); } }');
$GLOBALS['enqueued'] = [];
$GLOBALS['queries'] = 0;
function wp_register_style($h, $url, $deps, $v) { $GLOBALS['registeredStyle'] = [$h, $url]; }
function plugins_url($path, $plugin) { return 'https://example.test/' . $path; }
function register_block_type($path, $args) { $GLOBALS['registeredBlock'] = [$path, $args]; }
function wp_enqueue_style($h) { $GLOBALS['enqueued'][] = $h; }
function get_block_wrapper_attributes($a) { return 'class="' . esc_attr($a['class']) . '" aria-label="' . esc_attr($a['aria-label']) . '"'; }
function wp_strip_all_tags($s) { return trim(strip_tags($s)); }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function esc_url($s) { return esc_attr($s); }
function esc_html__($s, $d) { return esc_html($s); }
function __($s, $d) { return $s; }
function wp_date($f) { return '2027-01-18'; }
function absint($n) { return abs((int) $n); }
function add_filter($hook, $fn, $priority, $args) { $GLOBALS['filters'][$hook] = $fn; }
function wp_enqueue_script($h) { $GLOBALS['enqueued'][] = $h; }
function wp_register_script($h, $url, $deps, $v, $args) {}
function is_feed() { return $GLOBALS['feed'] ?? false; }
function is_singular() { return $GLOBALS['singular'] ?? true; }
function get_post() { return $GLOBALS['post']; }
function has_block($name, $post) { return false !== strpos($post->post_content, '<!-- wp:' . $name); }
function get_the_ID() { return $GLOBALS['postId']; }
function get_the_category($id) { return $GLOBALS['terms']; }
function get_term($id, $tax) { return (object) ['term_id' => $id, 'name' => '2027-01 Didžiosios <pranašystės>']; }
function get_term_by($by, $v, $tax) { return false; }
function is_wp_error($t) { return false; }
function get_post_status($id) { return 5648 === $id ? 'publish' : 'draft'; }
function get_the_title($p) { return is_object($p) ? $p->post_title : 'Didžiosios pranašystės (2027/I)'; }
function get_permalink($p) { return 'https://example.test/?p=' . (is_object($p) ? $p->ID : $p); }
function post_password_required($p) { return '' !== $p->post_password; }
class WP_Query { public $posts; public static $last; public function __construct($args) { self::$last = $args; ++$GLOBALS['queries']; $this->posts = $GLOBALS['posts']; } }
function post($id, $title, $status = 'publish') {
    return (object) ['ID' => $id, 'post_title' => $title, 'post_date' => '2026-12-19 08:00:00', 'post_content' => '<p><strong>Sausio 2–8 d.</strong></p>', 'post_status' => $status, 'post_password' => ''];
}
$GLOBALS['terms'] = [(object) ['term_id' => 92]];
$GLOBALS['posts'] = [post(12, '#2 Antra'), post(10, 'Įžanga – Ketvirtis'), post(13, '#3 Trečia <script>', 'future'), post(11, '#1 Pirma')];

require dirname(__DIR__) . '/src/lesson-list/class-lesson-list-block.php';
require dirname(__DIR__) . '/src/lesson-list/class-lesson-videos.php';
require dirname(__DIR__) . '/src/lesson-nav/class-lesson-nav-block.php';
$block = new ALPS\Gutenberg\Blocks\LessonNavBlock();
$failures = 0;
$checks = 0;
function check($label, $ok) { global $failures, $checks; ++$checks; $failures += $ok ? 0 : 1; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
$at = function ($id, $attributes = []) use ($block) { $GLOBALS['postId'] = $id; return $block->render($attributes); };

$block->init();
check('registers metadata and its stylesheet', basename($GLOBALS['registeredBlock'][0]) === 'block.json' && $GLOBALS['registeredStyle'] === ['alps-gb-lesson-nav', 'https://example.test/dist/lesson-nav.css']);

// List.
$html = $at(12);
check('the category comes from the post', WP_Query::$last['cat'] === 92 && $GLOBALS['enqueued'] === ['alps-gb-lesson-nav']);
check('introduction first, then the lessons by number', preg_match('/\?p=10".*\?p=11".*\?p=12".*Trečia/s', $html) === 1);
check('this lesson is marked once', substr_count($html, 'aria-current="page"') === 1 && strpos($html, 'is-here"><a class="alps-ln__row-link" href="https://example.test/?p=12" aria-current="page">') !== false);
check('the quarter alone above the lessons', strpos($html, 'alps-ln__quarter') !== false && strpos($html, 'alps-ln__position') === false);
check('an upcoming lesson has no link; its title is escaped', strpos($html, '?p=13') === false && strpos($html, 'Trečia &lt;script&gt;') !== false && strpos($html, '<script') === false);
check('the Bible plugin leaves the titles alone', strpos($html, '<nav data-bible-skip ') === 0);
check('no dates', strpos($html, 'Sausio') === false);
check('without a page: the category name without its number, escaped, no link', strpos($html, '<p class="alps-ln__quarter">Didžiosios &lt;pranašystės&gt;</p>') !== false);
check('the quarter page is linked', strpos($at(12, ['page' => '5648']), '<a href="https://example.test/?p=5648">Didžiosios pranašystės (2027/I)</a>') !== false);
check('an unpublished page is not linked', strpos($at(12, ['page' => '7']), '?p=7') === false);
check('a page setting that is not text is ignored', strpos($at(12, ['page' => ['x']]), 'alps-ln__quarter">Didžiosios') !== false);
check('the introduction is marked on its own page', strpos($at(10), 'is-here"><a class="alps-ln__row-link" href="https://example.test/?p=10" aria-current="page">') !== false);
check('on another post: the list without a mark', ($html = $at(99)) && strpos($html, 'alps-ln__position') === false && strpos($html, 'aria-current') === false);

// Previous and next.
$html = $at(11, ['layout' => 'pager']);
check('pager: previous is the introduction, next is lesson 2', strpos($html, 'alps-ln__step--prev" href="https://example.test/?p=10" rel="prev"') !== false && strpos($html, 'alps-ln__step--next" href="https://example.test/?p=12" rel="next"') !== false);
check('pager: the number shows, the title is for screen readers', strpos($html, '<span class="alps-ln__step-name">2 pamoka</span><span class="alps-ln__sr">: Antra</span>') !== false && strpos($html, '<span class="alps-ln__step-name">Įžanga</span></span>') !== false);
$html = $at(10, ['layout' => 'pager']);
check('pager: nothing before the introduction, next stays on the right', strpos($html, 'alps-ln__step--prev is-empty"></span>') !== false && strpos($html, 'rel="next"') !== false);
$html = $at(10, ['layout' => 'pager', 'page' => '5648']);
check('pager: before the introduction the quarter page, when it is set', preg_match('~alps-ln__step--prev" href="https://example.test/\?p=5648"><svg.*Visos pamokos</span></span></a><a class="alps-ln__step alps-ln__step--next" href="https://example.test/\?p=11" rel="next">~s', $html) === 1 && strpos($html, 'is-empty') === false);
$GLOBALS['posts'][2]->post_status = 'publish';
$html = $at(13, ['layout' => 'pager', 'page' => '5648']);
check('pager: after the last lesson too', preg_match('~alps-ln__step--next" href="https://example.test/\?p=5648"><span.*Visos pamokos.*</svg></a></nav>~s', $html) === 1);
$GLOBALS['posts'][2]->post_status = 'future';
$three = $GLOBALS['posts'];
$GLOBALS['posts'] = [$three[1]];
$html = $at(10, ['layout' => 'pager', 'page' => '5648']);
check('pager: the only entry links to the quarter once', substr_count($html, '?p=5648') === 1 && strpos($html, 'alps-ln__step--next is-empty') !== false);
check('pager: the only entry without a quarter page: nothing', $at(10, ['layout' => 'pager']) === '');
$GLOBALS['posts'] = $three;
check('pager: nothing on another post, even with a quarter page', $at(99, ['layout' => 'pager', 'page' => '5648']) === '');
check('pager: an unpublished quarter page is not linked', strpos($at(10, ['layout' => 'pager', 'page' => '7']), 'is-empty') !== false);
$html = $at(12, ['layout' => 'pager']);
check('pager: an upcoming next lesson is text', strpos($html, 'rel="next"') === false && strpos($html, '3 pamoka') !== false && strpos($html, 'Netrukus') !== false);
check('pager: nothing on another post', $at(99, ['layout' => 'pager']) === '');

// The lesson's own YouTube embed becomes a thumbnail for the large player.
$embed = function ($url) { return $GLOBALS['filters']['render_block_core/embed']('<figure>iframe</figure>', ['attrs' => ['url' => $url]]); };
$tag = function ($url) { return '<!-- wp:embed {"url":"' . $url . '"} -->'; };
$GLOBALS['post'] = post(11, '#1 Pirma');
$GLOBALS['post']->post_content = $tag('https://youtu.be/AAAAAAAAAAA') . $tag('https://youtu.be/BBBBBBBBBBB') . '<!-- wp:alps-gutenberg-blocks/lesson-nav /-->';
$GLOBALS['enqueued'] = [];
$html = $embed('https://www.youtube.com/watch?v=AAAAAAAAAAA&t=5');
check('video: a thumbnail for the large player, with the list\'s style and script', strpos($html, '<div class="alps-ll alps-ll--single"><a class="alps-ll__video" href="https://www.youtube.com/watch?v=AAAAAAAAAAA" aria-label="Žiūrėti vaizdo įrašą: Pirma" data-alps-ll-video="AAAAAAAAAAA">') === 0 && strpos($html, 'iframe') === false && ! array_diff(['alps-gb-lesson-list', 'alps-gb-lesson-list-view'], $GLOBALS['enqueued']));
check('video: another video, another site or an empty embed stays', $embed('https://youtu.be/BBBBBBBBBBB') === '<figure>iframe</figure>' && $embed('https://vimeo.com/1') === '<figure>iframe</figure>' && $embed('') === '<figure>iframe</figure>' && $embed(null) === '<figure>iframe</figure>');
check('video: rendering the content again gives the same thumbnail', $embed('https://youtu.be/AAAAAAAAAAA') === $html);
check('video: an embed saved through the REST API without HTML shows too', $GLOBALS['filters']['render_block_core/embed']('', ['attrs' => ['url' => 'https://youtu.be/AAAAAAAAAAA']]) === $html);
$remembered = $GLOBALS['options'];
$GLOBALS['options'] = [];
$GLOBALS['codes'] = ['AAAAAAAAAAA' => 404];
check('video: a private or deleted one is not shown', $embed('https://youtu.be/AAAAAAAAAAA') === '');
$GLOBALS['options'] = $remembered;
$GLOBALS['post']->post_password = 'pw';
check('video: a protected post gets no video link', $embed('https://youtu.be/AAAAAAAAAAA') === '<figure>iframe</figure>');
$GLOBALS['post']->post_password = '';
$GLOBALS['feed'] = true;
check('video: feeds keep the embed', $embed('https://youtu.be/AAAAAAAAAAA') === '<figure>iframe</figure>');
$GLOBALS['feed'] = false;
$GLOBALS['singular'] = false;
check('video: archives keep the embed', $embed('https://youtu.be/AAAAAAAAAAA') === '<figure>iframe</figure>');
$GLOBALS['singular'] = true;
$GLOBALS['post']->post_content = $tag('https://youtu.be/AAAAAAAAAAA');
check('video: posts without this block keep the embed', $embed('https://youtu.be/AAAAAAAAAAA') === '<figure>iframe</figure>');

// All quarters, for the quarter pages.
$q = function ($t) { return ALPS\Gutenberg\Blocks\LessonNavBlock::quarter($t); };
check('quarters: the title forms on the site', $q('Pranašystės dovana (2026/IV)') === ['Pranašystės dovana', 2026, 4] && $q('1 ir 2 laiškas korintiečiams (2026-03)') === ['1 ir 2 laiškas korintiečiams', 2026, 3] && $q('Išėjimas 2025/III') === ['Išėjimas', 2025, 3] && $q('Slapukų politika') === null && $q('Istorija 2025') === null);
check('quarters: a broken or missing title is not a quarter', ! array_filter(array_map($q, ['Tema (2026/IV', 'Tema 2026/IV)', '(2026-03)', '2026/IV', 'Tema (2026/V)', 'Tema (2026-13)'])));
$lessons = $GLOBALS['posts'];
$GLOBALS['posts'] = [post(1, 'Slapukų politika'), post(2, 'Senas (2024/I)'), post(3, 'Pirmas (2026/I)'), post(4, 'Ketvirtas <b> (2026/IV)'), post(5, 'Naujas (2027/I)'), post(6, 'Vidurinis (2025/II)')];
$html = $at(4, ['layout' => 'quarters']);
check('quarters: all published pages', WP_Query::$last['post_type'] === 'page' && WP_Query::$last['post_status'] === 'publish' && WP_Query::$last['posts_per_page'] === -1);
check('quarters: newest first, other pages left out', preg_match('/>2027<.*\?p=5".*>2026<.*\?p=4".*\?p=3".*>2025<.*\?p=6".*>2024<.*\?p=2"/s', $html) === 1 && strpos($html, '?p=1"') === false);
check('quarters: this one is marked, its year and the newest are open', substr_count($html, 'aria-current="page"') === 1 && strpos($html, 'is-here"><a class="alps-ln__row-link" href="https://example.test/?p=4"') !== false && substr_count($html, '" open>') === 2 && preg_match('/ open><summary><span>2027<.* open><summary><span>2026</s', $html) === 1 && strpos($html, '>2026 m. IV ketvirtis</p>') !== false);
check('quarters: an older page opens its own year too', preg_match('/ open><summary><span>2024</', $at(2, ['layout' => 'quarters'])) === 1);
check('quarters: on another page nothing is marked', ($html = $at(1, ['layout' => 'quarters'])) && strpos($html, 'aria-current') === false && strpos($html, 'alps-ln__position') === false);
$GLOBALS['posts'] = [post(1, 'Slapukų politika')];
check('quarters: nothing without quarter pages', $at(1, ['layout' => 'quarters']) === '');
$GLOBALS['posts'] = $lessons;

// Settings.
check('an unknown layout is the list', strpos($at(12, ['layout' => 'x']), 'alps-ln--list') !== false);
check('the category setting wins', $at(12, ['category' => 'ketvirtis']) !== '' && WP_Query::$last['category_name'] === 'ketvirtis');
$GLOBALS['terms'] = [];
$GLOBALS['queries'] = 0;
check('no category: nothing, and no query', $at(12) === '' && 0 === $GLOBALS['queries']);
$GLOBALS['terms'] = [(object) ['term_id' => 92]];
$GLOBALS['posts'] = [];
check('no lessons: nothing', $at(12) === '');

echo ($failures ? "$failures of $checks checks failed\n" : "All $checks checks pass\n");
exit($failures ? 1 : 0);
