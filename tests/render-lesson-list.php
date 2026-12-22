<?php
// Standalone renderer regressions for the lesson list; real WordPress/editor checks are separate.
define('ABSPATH', __DIR__ . '/');
define('ALPS_GUTENBERG_VERSION', 'test');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
$GLOBALS['meta'] = $GLOBALS['cron'] = $GLOBALS['asked'] = $GLOBALS['fired'] = [];
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; }
function wp_next_scheduled($hook, $args) { return in_array([$hook, $args], $GLOBALS['cron'], true); }
function wp_schedule_single_event($time, $hook, $args) { $GLOBALS['cron'][] = [$hook, $args]; }
$GLOBALS['enqueued'] = [];
$GLOBALS['today'] = '2026-12-28';
function wp_register_style($h, $url, $deps, $v) { $GLOBALS['registeredStyle'] = [$h, $url]; }
function plugins_url($path, $plugin) { return 'https://example.test/' . $path; }
function register_block_type($path, $args) { $GLOBALS['registeredBlock'] = [$path, $args]; }
function wp_enqueue_style($h) { $GLOBALS['enqueued'][] = $h; }
function wp_register_script($h, $url, $deps, $v, $args) { $GLOBALS['registeredScript'] = [$h, $url]; }
function wp_enqueue_script($h) { $GLOBALS['enqueued'][] = $h; }
function get_block_wrapper_attributes($attrs) { return 'class="wp-block-alps-gutenberg-blocks-lesson-list ' . esc_attr($attrs['class']) . '"'; }
function wp_strip_all_tags($s) { return trim(strip_tags($s)); }
function wp_trim_words($text, $n, $more) { $w = preg_split('/\s+/u', $text); return count($w) > $n ? implode(' ', array_slice($w, 0, $n)) . $more : $text; }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function esc_url($s) { return esc_attr($s); }
function esc_html__($s, $d) { return esc_html($s); }
function __($s, $d) { return $s; }
function wp_date($f) { return $GLOBALS['today']; }
function is_admin() { return $GLOBALS['admin'] ?? false; }
function is_preview() { return false; }
function current_user_can($cap) { return $GLOBALS['canEdit'] ?? false; }
function get_the_ID() { return $GLOBALS['pageId'] ?? false; }
function get_post_thumbnail_id($id) { return $GLOBALS['pageThumb'] ?? 0; }
function wp_get_attachment_image_url($id, $size) { return 'https://example.test/cover-' . $id . '-' . $size . '.jpg?a=1&b=2'; }
function get_the_title($post) { return $post->post_title; }
function get_permalink($post) { return 'https://example.test/?p=' . $post->ID; }
function post_password_required($post) { return '' !== $post->post_password; }
class WP_Query { public $posts; public static $last; public function __construct($args) { self::$last = $args; $this->posts = array_values(array_filter($GLOBALS['posts'], function ($p) use ($args) { return in_array($p->post_status, (array) $args['post_status'], true); })); } }
function post($id, $title, $date, $content, $status = 'publish', $password = '') {
    return (object) ['ID' => $id, 'post_title' => $title, 'post_date' => $date, 'post_content' => $content, 'post_status' => $status, 'post_password' => $password];
}
$lesson = function ($week, $readings, $verse) {
    return '<!-- wp:paragraph --><p><strong>' . $week . '</strong></p><p><strong>Šios savaitės tyrinėjimui skaitykite:</strong> ' . $readings . '</p><blockquote><p><strong>Įsimintina eilutė:</strong> ' . $verse . '</p></blockquote><p>Tekstas.</p>';
};
$GLOBALS['posts'] = [
    post(10, 'Įžanga – Didžiosios apokaliptinės pranašystės', '2026-12-19 07:00:00', '<h2>DIDŽIOSIOS</h2><h3>Mesijas</h3><p>Šiais metais sulaukėme ypatingos sukakties. Ne tautos įkūrimo, ne karo pabaigos ar didelio mokslinio pasiekimo, bet kai ko daug svarbesnio.</p>'),
    post(12, '#2 Danieliaus 2 ir Danieliaus 7', '2026-12-19 08:00:00', $lesson('Sausio 2–8 d.', 'Danieliaus 2 ir Danieliaus 7', '„Karalystė“ (Dan 7, 27)') . '<!-- wp:embed {"url":"","type":"video","providerNameSlug":"youtube"} /-->[embedyt] https://www.youtube.com/watch?v=BBBBBBBBBBB&t=5[/embedyt]<!-- wp:embed {"url":"https://www.youtube.com/embed/BBBBBBBBBBB"} /--><!-- wp:embed {"url":"https://vimeo.com/123"} /--><!-- wp:embed {"url":"https://www.youtube.com/shorts/CCCCCCCCCCC"} /-->'),
    post(11, '#1 Apokaliptinių pranašysčių aiškinimas', '2026-12-19 08:00:00', $lesson('Gruodžio 26–sausio 1 d.', 'Dan 2, 28; Lk 24, 27.', '„Paslapties &amp; <em>apie</em>“ (Dan 2, 27–28)') . '<p><a href="https://youtu.be/AAAAAAAAAAA">tekste</a></p><!-- wp:embed {"url":"https://youtu.be/39yzViaiTvY","type":"video","providerNameSlug":"youtube"} -->'),
    post(13, '#3 Žmogaus Sūnus <script>', '2026-12-26 08:00:00', $lesson('Sausio 9–15 d.', 'Dan 7', 'x') . '<!-- wp:embed {"url":"https://youtu.be/EEEEEEEEEEE"} /-->', 'future'),
    post(14, '#4 Slaptažodis', '2026-12-19 08:00:00', $lesson('Sausio 16–22 d.', 'Slapta', 'Slapta'), 'publish', 'pw'),
];

require dirname(__DIR__) . '/src/lesson-list/class-lesson-list-block.php';
require dirname(__DIR__) . '/src/lesson-list/class-lesson-videos.php';
require dirname(__DIR__) . '/src/lesson-nav/class-lesson-nav-block.php';
use ALPS\Gutenberg\Blocks\LessonListBlock;
$raw = new LessonListBlock();
// Most checks are about the list, so they get a category unless they set one.
$block = new class extends LessonListBlock {
    public function render($attributes)
    {
        return parent::render((is_array($attributes) ? $attributes : []) + ['category' => 'ketvirtis']);
    }
};
$failures = 0;
$checks = 0;
function check($label, $ok) { global $failures, $checks; ++$checks; $failures += $ok ? 0 : 1; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }

$block->init();
check('registers metadata, its stylesheet and view script', basename($GLOBALS['registeredBlock'][0]) === 'block.json' && $GLOBALS['registeredStyle'] === ['alps-gb-lesson-list', 'https://example.test/dist/lesson-list.css'] && $GLOBALS['registeredScript'] === ['alps-gb-lesson-list-view', 'https://example.test/dist/lesson-list.js']);

// Parsing.
check('splits "#N Title"', LessonListBlock::splitTitle('#12 Apokaliptinio laukimo kulminacija') === [12, 'Apokaliptinio laukimo kulminacija']);
check('a title without a number is the introduction', LessonListBlock::splitTitle('Įžanga – X')[0] === 0);
check('week across the new year', LessonListBlock::week('<p><strong>Gruodžio 26–sausio 1 d.</strong></p>', '2026-12-19 08:00:00') === ['Gruodžio 26–sausio 1 d.', '2026-12-26', '2027-01-01']);
check('week in the next year from a December post', LessonListBlock::week('<p><strong>Sausio 9–15 d.</strong></p>', '2026-12-26 08:00:00') === ['Sausio 9–15 d.', '2027-01-09', '2027-01-15']);
check('week across months', LessonListBlock::week('<p><strong>Vasario 27–kovo 5 d.</strong></p>', '2027-02-13 08:00:00')[2] === '2027-03-05');
// The first 3000 bytes may end inside a two-byte letter; both alignments must work.
foreach (['', 'a'] as $shift) {
    check('week before a long text' . $shift, null !== LessonListBlock::week('<p><strong>Kovo 6–12 d.</strong></p>' . $shift . str_repeat('ė', 2000), '2027-03-01'));
}
check('other bold text is not a week', null === LessonListBlock::week('<p><strong>Įsimintina eilutė:</strong> x</p><p><strong>Kovo 40–41 d.</strong></p>', '2027-01-01'));
check('first YouTube video of the embeds and shortcodes; empty and other sites skipped', LessonListBlock::video('<!-- wp:embed {"url":""} /--><!-- wp:embed {"url":"https://vimeo.com/1"} /-->[embedyt]https://www.youtube.com/watch?v=BBBBBBBBBBB&t=5[/embedyt]<!-- wp:embed {"url":"https://www.youtube.com/shorts/CCCCCCCCCCC"} /-->') === 'BBBBBBBBBBB');
check('plain links and bad IDs are not videos', LessonListBlock::video('<a href="https://youtu.be/AAAAAAAAAAA">x</a><!-- wp:embed {"url":"https://youtu.be/AAAAAAAAAAAA"} /--><!-- wp:embed {"url":"https://evil.test/?youtu.be/DDDDDDDDDDD"} /-->') === '');
check('labelled text is plain and decoded', LessonListBlock::labelled($lesson('Sausio 2–8 d.', 'a', '„Paslapties &amp; <em>apie</em>“'), 'Įsimintina eilutė:') === '„Paslapties & apie“');

// Side layout on 2026-12-28 (lesson 1 week).
$html = $block->render(['category' => '92', 'layout' => 'side']);
check('category ID becomes cat', WP_Query::$last['cat'] === 92 && ! isset(WP_Query::$last['category_name']));
check('only published posts by default', WP_Query::$last['post_status'] === 'publish' && strpos($html, 'Žmogaus Sūnus') === false);
check('side: the stylesheet and, for its videos, its view script and the navigation script are enqueued', array_values(array_unique($GLOBALS['enqueued'])) === ['alps-gb-lesson-list', 'alps-gb-lesson-nav-view', 'alps-gb-lesson-list-view']);
check('side: dark introduction card first, title without "Įžanga –"', strpos($html, 'alps-ll__intro u-theme--border-color--dark--left">') < strpos($html, 'alps-ll__list') && strpos($html, '>Didžiosios apokaliptinės pranašystės</a></h2>') !== false && strpos($html, '<h2 class="alps-ll__title" data-bible-skip>') !== false && strpos($html, '<h3') === false);
check('introduction text from its first long paragraph', strpos($html, 'Šiais metais sulaukėme ypatingos sukakties.') !== false);
check('lessons sorted by number', strpos($html, 'Apokaliptinių pranašysčių aiškinimas') < strpos($html, 'Danieliaus 2 ir Danieliaus 7'));
check('this week highlighted once', substr_count($html, 'is-current') === 1 && substr_count($html, 'aria-current="date"') === 1 && strpos($html, 'Šią savaitę') !== false);
check('highlight on lesson 1', preg_match('/is-current[^>]*>.*?>1</s', $html) === 1);
check('readings without the final full stop', strpos($html, '<span>Skaitiniai:</span> Dan 2, 28; Lk 24, 27</p>') !== false);
check('verse escaped once', strpos($html, '„Paslapties &amp; apie“ (Dan 2, 27–28)') !== false && strpos($html, '<em>') === false);
check('screen readers hear the lesson number', strpos($html, '<span class="alps-ll__sr">1 pamoka: </span>') !== false);
check('password-protected lesson shows no readings', strpos($html, '</span> Slapta') === false && strpos($html, 'Slaptažodis</a>') !== false);
check('side: one thumbnail per lesson, played in the dialog, view script enqueued', substr_count($html, 'class="alps-ll__video"') === 2 && strpos($html, '<div class="alps-ll__side"><a class="alps-ll__video" href="https://www.youtube.com/watch?v=39yzViaiTvY" aria-label="Žiūrėti vaizdo įrašą: Apokaliptinių pranašysčių aiškinimas" data-alps-ll-video="39yzViaiTvY"><img src="https://i.ytimg.com/vi/39yzViaiTvY/mqdefault.jpg"') !== false && strpos($html, 'AAAAAAAAAAA') === false && strpos($html, 'data-alps-ll-inline') === false && in_array('alps-gb-lesson-list-view', $GLOBALS['enqueued'], true));
check('lesson 2 shows its first video only', strpos($html, 'BBBBBBBBBBB') !== false && strpos($html, 'CCCCCCCCCCC') === false);

// Hero layout (the default).
$GLOBALS['enqueued'] = [];
$html = $block->render([]);
check('hero is this week\'s lesson', strpos($html, '<section class="alps-ll__hero u-theme--background-color--dark has-video"><div class="alps-ll__hero-text"><p class="alps-ll__eyebrow">Šią savaitę · 1 pamoka</p>') === 0 + strpos($html, '<section') && strpos($html, '<section') < strpos($html, 'alps-ll__intro'));
check('hero video plays in place, HD thumbnail, view script enqueued', strpos($html, 'data-alps-ll-video="39yzViaiTvY" data-alps-ll-inline>') !== false && substr_count($html, 'data-alps-ll-inline') === 1 && strpos($html, '39yzViaiTvY/maxresdefault.jpg') !== false && in_array('alps-gb-lesson-list-view', $GLOBALS['enqueued'], true));
check('the Bible plugin leaves the hero, introduction and lesson titles alone', preg_match_all('/<h\d class="alps-ll__(?:hero-|intro-)?title"(?! data-bible-skip>)/', $html) === 0 && preg_match_all('/class="alps-ll__(hero-|intro-)title" data-bible-skip>/', $html) === 2 && strpos($html, 'alps-ll__title" data-bible-skip>') !== false);
check('hero shows the whole verse and a read button', strpos($html, '<a class="alps-ll__button" href="https://example.test/?p=11"') !== false);
check('introduction becomes a light card under the hero', strpos($html, 'alps-ll__intro u-theme--border-color--dark--left alps-ll__intro--compact') !== false && strpos($html, 'Šiais metais') === false);
check('rows under the hero: video chip playing in the dialog, no verse', preg_match_all('~class="alps-ll__chip"[^>]* data-alps-ll-video="[\w-]{11}">~', $html) === 2 && substr_count($html, 'class="alps-ll__chip"') === 2 && substr_count($html, 'alps-ll__verse') === 1 && strpos($html, 'is-hero') !== false);
$GLOBALS['today'] = '2026-12-21';
$html = $block->render([]);
check('before the quarter the hero is the next lesson', strpos($html, 'Kita pamoka · 1 pamoka') !== false);
$GLOBALS['today'] = '2027-06-01';
$html = $block->render([]);
check('after the quarter the hero is the latest lesson', strpos($html, 'Naujausia pamoka · 4 pamoka') !== false);
$GLOBALS['today'] = '2026-12-28';
$GLOBALS['enqueued'] = [];
$html = $block->render(['showVideos' => false]);
check('hero without a video: no media, no script', strpos($html, 'has-video') === false && strpos($html, 'alps-ll__video') === false && strpos($html, 'chip') === false && ! in_array('alps-gb-lesson-list-view', $GLOBALS['enqueued'], true));

// Media layout.
$html = $block->render(['layout' => 'media', 'showUpcoming' => true]);
check('media: no featured image, cover falls back to the number on the theme colour', substr_count($html, '<div class="alps-ll__tile') === 4 && strpos($html, '<div class="alps-ll__tile"><a class="alps-ll__video"') !== false && strpos($html, 'alps-ll__tile u-theme--background-color--dark') !== false && strpos($html, 'alps-ll__num') === false);
$GLOBALS['pageId'] = 5648;
$GLOBALS['pageThumb'] = 5647;
$html = $block->render(['layout' => 'media', 'showUpcoming' => true]);
check('media: without a video the cover with the number badge, escaped, rows marked', substr_count($html, 'alps-ll__tile alps-ll__tile--cover') === 2 && strpos($html, '<img class="alps-ll__tile-img" src="https://example.test/cover-5647-medium_large.jpg?a=1&amp;b=2" alt="" loading="lazy"') !== false && strpos($html, '<div class="alps-ll__tile alps-ll__tile--cover"><img class="alps-ll__tile-blur" src="https://example.test/cover-5647-medium_large.jpg?a=1&amp;b=2" alt="" loading="lazy" decoding="async"><img class="alps-ll__tile-img" src="https://example.test/cover-5647-medium_large.jpg?a=1&amp;b=2" alt="" loading="lazy" decoding="async"><span class="alps-ll__tile-num" aria-hidden="true">3</span></div>') !== false && strpos($html, '<small>') === false && substr_count($html, ' no-video') === 2 && strpos($html, 'alps-ll__tile u-theme') === false);
$html = $block->render(['layout' => 'media', 'showUpcoming' => true, 'placeholder' => 'color']);
check('media placeholder "color": number tiles, no cover', strpos($html, 'alps-ll__tile--cover') === false && strpos($html, 'alps-ll__tile-img') === false && substr_count($html, '<div class="alps-ll__tile') === 4);
$html = $block->render(['layout' => 'media', 'showUpcoming' => true, 'placeholder' => 'none']);
check('media placeholder "none": tiles only for videos', substr_count($html, '<div class="alps-ll__tile') === 2 && strpos($html, 'alps-ll__num') === false && substr_count($html, ' no-video') === 2);
check('unknown placeholder means cover', strpos($block->render(['layout' => 'media', 'placeholder' => '<x>']), 'alps-ll__tile--cover') !== false);
check('cover only in the media layout', strpos($block->render(['layout' => 'side', 'showVideos' => false]), 'alps-ll__tile') === false);
unset($GLOBALS['pageId'], $GLOBALS['pageThumb']);
// Without a category: nothing for visitors, a reminder for editors in the editor.
check('no category: visitors get nothing', $raw->render([]) === '' && $raw->render(['category' => '  ']) === '' && $raw->render(['category' => ['x']]) === '' && $raw->render(['category' => '<>']) === '' && $raw->render(['category' => '0']) === '' && $raw->render(['category' => '000']) === '');
check('category: ID above 0 or a slug', LessonListBlock::category(['category' => ' 92 ']) === '92' && LessonListBlock::category(['category' => '<b>ketvirtis</b>']) === 'ketvirtis' && LessonListBlock::category(['category' => 5]) === '5');
$GLOBALS['admin'] = true;
check('no category: no reminder for users who cannot edit', $raw->render([]) === '');
$GLOBALS['canEdit'] = true;
check('no category: editors see a reminder, no posts listed', strpos($raw->render([]), 'Nurodykite ketvirčio kategoriją') !== false && strpos($raw->render([]), 'alps-ll__item') === false);
unset($GLOBALS['admin'], $GLOBALS['canEdit']);
// A scheduled post whose week includes today is "Netrukus", not this week's lesson.
$saved = $GLOBALS['posts'];
foreach ($GLOBALS['posts'] as $p) { if ($p->ID === 11) { $p->post_status = 'future'; } }
$html = $block->render(['layout' => 'media', 'showUpcoming' => true]);
check('scheduled lesson in the current week is not current', strpos($html, 'is-current') === false && strpos($html, 'aria-current') === false && strpos($html, 'Šią savaitę') === false);
foreach ($GLOBALS['posts'] as $p) { if ($p->ID === 11) { $p->post_status = 'publish'; } }
$GLOBALS['posts'] = $saved;
check('unknown layout falls back to hero', strpos($block->render(['layout' => 'x<y']), 'alps-ll--hero') !== false);

// Options.
$html = $block->render(['layout' => 'side', 'category' => 'ketvirtis', 'showUpcoming' => true, 'showIntro' => false, 'showVerse' => false, 'heading' => 'Pamokos <b>']);
check('category slug becomes category_name', WP_Query::$last['category_name'] === 'ketvirtis' && ! isset(WP_Query::$last['cat']));
check('scheduled lessons listed without a link and escaped', strpos($html, 'is-upcoming') !== false && strpos($html, 'Žmogaus Sūnus &lt;script&gt;</h3>') !== false && strpos($html, '<h2 class="alps-ll__heading">') !== false && strpos($html, '?p=13') === false && strpos($html, 'Netrukus') !== false);
check('scheduled lessons show no videos', strpos($html, 'is-upcoming') !== false && strpos($html, 'EEEEEEEEEEE') === false);
$html2 = $block->render(['layout' => 'side', 'showVideos' => false]);
check('videos can be hidden', strpos($html2, 'alps-ll__video') === false);
check('introduction and verse can be hidden', strpos($html, 'alps-ll__intro') === false && strpos($html, 'alps-ll__verse') === false);
check('heading escaped', strpos($html, '<h2 class="alps-ll__heading">Pamokos &lt;b&gt;</h2>') !== false);

// Private and deleted videos.
function wp_remote_head($url, $args) { preg_match('~/vi/(.{11})/~', $url, $m); $GLOBALS['asked'][] = $m[1]; return $GLOBALS['codes'][$m[1]] ?? 200; }
function wp_remote_retrieve_response_code($r) { return $r; }
function get_post($id) { foreach ($GLOBALS['posts'] as $p) { if ($p->ID === $id) { return $p; } } return null; }
function do_action($hook, $id) { $GLOBALS['fired'][] = [$hook, $id]; }
eval('namespace ALPS\\Gutenberg\\Blocks; class LessonCache { const CHANGED = "alps_gb_lesson_changed"; }');
$videos = new ALPS\Gutenberg\Blocks\LessonVideos();
$media = function () use ($block) { return $block->render(['layout' => 'media']); };
$expire = function () { foreach ($GLOBALS['meta'] as $id => $m) { $GLOBALS['meta'][$id]['_alps_gb_video']['until'] = time() - 1; } $GLOBALS['cron'] = $GLOBALS['asked'] = $GLOBALS['fired'] = []; };
$GLOBALS['cron'] = [];
$media();
$media();
check('videos: a page view asks YouTube nothing, it schedules one check of the published lessons', $GLOBALS['asked'] === [] && $GLOBALS['cron'] === [['alps_gb_check_lesson_videos', [[11, 12]]]]);
$GLOBALS['codes'] = ['BBBBBBBBBBB' => 404];
$videos->check([11, 12]);
$html3 = $media();
$videos->check([11]);
$videos->check([12]);
check('videos: a check of one lesson after its quarter asks nothing again', $GLOBALS['asked'] === ['39yzViaiTvY', 'BBBBBBBBBBB']);
check('videos: a private one is not shown, the lesson looks like one without a video', strpos($html3, 'BBBBBBBBBBB') === false && strpos($html3, '39yzViaiTvY') !== false && substr_count($html3, 'no-video') === 2);
check('videos: the change purges the quarter once', $GLOBALS['fired'] === [['alps_gb_lesson_changed', 12]]);
$expire();
$media();
check('videos: checked again after 12 hours', $GLOBALS['cron'] === [['alps_gb_check_lesson_videos', [[11, 12]]]]);
$GLOBALS['codes'] = ['39yzViaiTvY' => 0];
$videos->check([11, 12]);
$videos->check([12]);
check('videos: without an answer it stops, and what is known stays', $GLOBALS['asked'] === ['39yzViaiTvY'] && $GLOBALS['fired'] === [] && $media() === $html3);
check('videos: the next try is in 10 minutes', abs($GLOBALS['meta'][12]['_alps_gb_video']['until'] - time() - 600) < 5 && count($GLOBALS['cron']) === 1);
$expire();
$GLOBALS['codes'] = ['BBBBBBBBBBB' => 404];
$videos->check([11, 12]);
check('videos: the same answers purge nothing', $GLOBALS['fired'] === [] && count($GLOBALS['asked']) === 2);
$media();
check('videos: and are not checked again at once', $GLOBALS['cron'] === []);
$expire();
$GLOBALS['codes'] = [];
$videos->check([11, 12]);
check('videos: one made public again appears', strpos($media(), 'BBBBBBBBBBB') !== false && $GLOBALS['fired'] === [['alps_gb_lesson_changed', 12]]);
$GLOBALS['meta'][12]['_alps_gb_video'] = ['video' => 'ZZZZZZZZZZZ', 'public' => false, 'until' => time() + 99];
check('videos: the answer for a replaced video does not count', strpos($media(), 'BBBBBBBBBBB') !== false);
$expire();
$block->render(['layout' => 'media', 'showVideos' => false]);
check('videos: hidden videos are not checked', $GLOBALS['cron'] === []);
$videos->check([999]);
check('videos: a deleted lesson is skipped', $GLOBALS['asked'] === []);

$GLOBALS['today'] = '2026-12-21';
check('no highlight outside the quarter', strpos($block->render([]), 'is-current') === false);
$GLOBALS['posts'] = [];
check('empty category message', strpos($block->render([]), 'Pamokų nerasta.') !== false);

echo "$checks checks, $failures failed\n";
exit($failures ? 1 : 0);
