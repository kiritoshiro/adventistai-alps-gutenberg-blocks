<?php
namespace ALPS\Gutenberg\Blocks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Sabbath School lessons of one quarter: the posts of one category, read
 * afresh on each request. Each lesson post is titled "#N Title" and starts with
 * its week ("Sausio 2–8 d."), readings and memory verse; the introduction is the
 * post without a number. Colours follow the ALPS theme colour classes.
 */
class LessonListBlock
{
    const HANDLE = 'alps-gb-lesson-list';
    const MAX_POSTS = 30;

    /** Lithuanian month names as they appear before a day number (genitive). */
    const MONTHS = [
        'sausio' => 1, 'vasario' => 2, 'kovo' => 3, 'balandžio' => 4, 'gegužės' => 5, 'birželio' => 6,
        'liepos' => 7, 'rugpjūčio' => 8, 'rugsėjo' => 9, 'spalio' => 10, 'lapkričio' => 11, 'gruodžio' => 12,
    ];

    public function init()
    {
        $plugin = dirname(__DIR__, 2) . '/plugin.php';
        wp_register_style(self::HANDLE, plugins_url('dist/lesson-list.css', $plugin), [], ALPS_GUTENBERG_VERSION);
        // Plays the videos on the page after a click; only enqueued with a video.
        wp_register_script(self::HANDLE . '-view', plugins_url('dist/lesson-list.js', $plugin), [], ALPS_GUTENBERG_VERSION, ['strategy' => 'defer', 'in_footer' => true]);
        register_block_type(__DIR__ . '/block.json', ['render_callback' => [$this, 'render']]);
    }

    public static function boolValue($value, $default)
    {
        if (null === $value) {
            return $default;
        }
        return true === $value || (is_scalar($value) && in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true));
    }

    public function queryArgs($attributes, $showUpcoming)
    {
        $args = [
            'post_type' => 'post',
            'post_status' => $showUpcoming ? ['publish', 'future'] : 'publish',
            'posts_per_page' => self::MAX_POSTS,
            'orderby' => 'date',
            'order' => 'ASC',
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
        ];
        $category = self::category($attributes);
        if (ctype_digit($category)) {
            $args['cat'] = (int) $category;
        } elseif ('' !== $category) {
            $args['category_name'] = $category;
        }
        return $args;
    }

    /**
     * The category as the query uses it: an ID above 0 or a slug, after
     * sanitizing. '' when there is none, since a query without one would
     * list unrelated site posts.
     */
    public static function category($attributes)
    {
        $category = $attributes['category'] ?? '';
        $category = is_scalar($category) ? trim(sanitize_text_field((string) $category)) : '';
        return ctype_digit($category) && 0 === (int) $category ? '' : $category;
    }

    /** "#3 Title" → [3, "Title"]; anything else is the introduction: [0, title]. */
    public static function splitTitle($title)
    {
        if (preg_match('/^\s*#\s*(\d{1,2})\s*[.:–-]?\s*(.+)$/u', $title, $m)) {
            return [(int) $m[1], trim($m[2])];
        }
        return [0, trim($title)];
    }

    /**
     * The lesson week from the content's first bold date line, e.g.
     * "Gruodžio 26–sausio 1 d.": [label, start Y-m-d, end Y-m-d], or null.
     * The year is the one that puts the start nearest the post's date.
     */
    public static function week($content, $postDate)
    {
        if (! preg_match_all('/<strong>\s*([^<]{4,40}?)\s*<\/strong>/u', mb_strcut($content, 0, 3000, 'UTF-8'), $all)) {
            return null;
        }
        foreach ($all[1] as $text) {
            $text = trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (! preg_match('/^(\p{L}+)\s+(\d{1,2})\s*[–—-]\s*(?:(\p{L}+)\s+)?(\d{1,2})\s*d\.?$/u', $text, $m)) {
                continue;
            }
            $m1 = self::MONTHS[mb_strtolower($m[1], 'UTF-8')] ?? 0;
            $m2 = '' === $m[3] ? $m1 : (self::MONTHS[mb_strtolower($m[3], 'UTF-8')] ?? 0);
            if (! $m1 || ! $m2) {
                continue;
            }
            $base = strtotime(substr((string) $postDate, 0, 10)) ?: time();
            $year = (int) gmdate('Y', $base);
            $best = null;
            foreach ([$year - 1, $year, $year + 1] as $y) {
                if (! checkdate($m1, (int) $m[2], $y)) {
                    continue;
                }
                $t = gmmktime(0, 0, 0, $m1, (int) $m[2], $y);
                if (null === $best || abs($t - $base) < abs($best - $base)) {
                    $best = $t;
                }
            }
            if (null === $best) {
                continue;
            }
            $startYear = (int) gmdate('Y', $best);
            $endYear = $m2 < $m1 ? $startYear + 1 : $startYear;
            if (! checkdate($m2, (int) $m[4], $endYear)) {
                continue;
            }
            return [$text, gmdate('Y-m-d', $best), sprintf('%04d-%02d-%02d', $endYear, $m2, (int) $m[4])];
        }
        return null;
    }

    /** Plain text after a bold label ("Įsimintina eilutė:") up to the end of its paragraph. */
    public static function labelled($content, $label)
    {
        if (! preg_match('/' . preg_quote($label, '/') . '\s*<\/strong>\s*(.*?)<\/p>/su', $content, $m)) {
            return '';
        }
        $text = html_entity_decode(wp_strip_all_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * The YouTube video ID of the post's first YouTube embed (the lesson's
     * sidebar YouTube embed block, or a YouTube Embed Plus [embedyt]
     * shortcode), or ''. Plain links in the text are not the lesson's video.
     */
    public static function video($content)
    {
        $urls = [];
        if (preg_match_all('/<!--\s*wp:embed\s+(\{.*?\})\s*\/?-->|\[embedyt\]\s*(.*?)\s*\[\/embedyt\]/su', $content, $all, PREG_SET_ORDER)) {
            foreach ($all as $m) {
                if (isset($m[2]) && '' !== $m[2]) {
                    $urls[] = $m[2];
                    continue;
                }
                $attrs = json_decode($m[1], true);
                if (is_array($attrs) && isset($attrs['url']) && is_string($attrs['url'])) {
                    $urls[] = $attrs['url'];
                }
            }
        }
        foreach ($urls as $url) {
            $id = self::videoId($url);
            if ('' !== $id) {
                return $id;
            }
        }
        return '';
    }

    /** The ID in a YouTube address, or ''. */
    public static function videoId($url)
    {
        return preg_match('~^(?:https?:)?//(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#\s]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i', trim($url), $m) ? $m[1] : '';
    }

    /** The first real paragraph of the introduction, shortened. */
    public static function introText($content)
    {
        if (preg_match_all('/<p[^>]*>(.*?)<\/p>/su', $content, $all)) {
            foreach ($all[1] as $p) {
                $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($p), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if (mb_strlen($text, 'UTF-8') >= 80) {
                    return wp_trim_words($text, 34, '…');
                }
            }
        }
        return '';
    }

    /** Posts → introduction (or null) and lessons sorted by number. */
    public function lessons($posts, $today)
    {
        $intro = null;
        $lessons = [];
        foreach ($posts as $post) {
            [$number, $title] = self::splitTitle(get_the_title($post));
            $content = post_password_required($post) ? '' : (string) $post->post_content;
            $item = [
                'id' => (int) $post->ID,
                'number' => $number,
                'title' => $title,
                'url' => get_permalink($post),
                'upcoming' => 'publish' !== $post->post_status,
                'week' => self::week($content, $post->post_date),
                'content' => $content,
            ];
            if (0 === $number) {
                $intro = $intro ?? $item;
                continue;
            }
            // A scheduled post is "Netrukus", never this week's lesson.
            $item['current'] = ! $item['upcoming'] && $item['week'] && $item['week'][1] <= $today && $today <= $item['week'][2];
            $lessons[] = $item;
        }
        usort($lessons, function ($a, $b) {
            return [$a['number'], $a['id']] <=> [$b['number'], $b['id']];
        });
        return [$intro, $lessons];
    }

    /** The lesson shown large in the hero: this week's, else the next one, else the latest. */
    public static function heroLesson($lessons, $today)
    {
        $published = array_values(array_filter($lessons, function ($l) { return ! $l['upcoming']; }));
        if (! $published) {
            return [null, ''];
        }
        foreach ($published as $lesson) {
            if ($lesson['current']) {
                return [$lesson, __('Šią savaitę', 'alps-gutenberg-blocks')];
            }
        }
        foreach ($published as $lesson) {
            if ($lesson['week'] && $lesson['week'][1] > $today) {
                return [$lesson, __('Kita pamoka', 'alps-gutenberg-blocks')];
            }
        }
        return [end($published), __('Naujausia pamoka', 'alps-gutenberg-blocks')];
    }

    /**
     * A YouTube thumbnail. After a click the view script plays the video on the
     * page (youtube-nocookie): in place with $inline, otherwise in a large
     * dialog. Without JavaScript the link goes to YouTube.
     */
    public static function videoLink($id, $title, $size, $inline)
    {
        /* translators: %s: lesson title */
        $label = sprintf(__('Žiūrėti vaizdo įrašą: %s', 'alps-gutenberg-blocks'), $title);
        wp_enqueue_script(self::HANDLE . '-view');
        $dims = 'maxresdefault' === $size ? ['1280', '720'] : ('hqdefault' === $size ? ['480', '270'] : ['320', '180']);
        return '<a class="alps-ll__video" href="' . esc_url('https://www.youtube.com/watch?v=' . $id) . '" aria-label="' . esc_attr($label) . '"' . ' data-alps-ll-video="' . esc_attr($id) . '"' . ($inline ? ' data-alps-ll-inline' : '') . '>'
            . '<img src="' . esc_url('https://i.ytimg.com/vi/' . $id . '/' . $size . '.jpg') . '" alt="" width="' . $dims[0] . '" height="' . $dims[1] . '" loading="lazy" decoding="async">'
            . '<span class="alps-ll__play" aria-hidden="true"></span></a>';
    }

    private function meta($lesson)
    {
        if (! $lesson['week'] && ! $lesson['current'] && ! $lesson['upcoming']) {
            return '';
        }
        $out = '<p class="alps-ll__meta">';
        if ($lesson['week']) {
            $out .= '<time class="alps-ll__date u-theme--color--dark" datetime="' . esc_attr($lesson['week'][1]) . '">' . esc_html($lesson['week'][0]) . '</time>';
        }
        if ($lesson['current']) {
            $out .= '<span class="alps-ll__badge u-theme--background-color--dark">' . esc_html__('Šią savaitę', 'alps-gutenberg-blocks') . '</span>';
        } elseif ($lesson['upcoming']) {
            $out .= '<span class="alps-ll__badge alps-ll__badge--soon">' . esc_html__('Netrukus', 'alps-gutenberg-blocks') . '</span>';
        }
        return $out . '</p>';
    }

    private function details($lesson, $showReadings, $showVerse)
    {
        if ($lesson['upcoming']) {
            return '';
        }
        $out = '';
        $readings = $showReadings ? rtrim(self::labelled($lesson['content'], 'skaitykite:'), '.') : '';
        if ('' !== $readings) {
            $out .= '<p class="alps-ll__readings"><span>' . esc_html__('Skaitiniai:', 'alps-gutenberg-blocks') . '</span> ' . esc_html($readings) . '</p>';
        }
        $verse = $showVerse ? self::labelled($lesson['content'], 'Įsimintina eilutė:') : '';
        if ('' !== $verse) {
            $out .= '<p class="alps-ll__verse">' . esc_html($verse) . '</p>';
        }
        return $out;
    }

    private function hero($lesson, $eyebrow, $video, $showReadings, $showVerse)
    {
        /* translators: %d: lesson number */
        $number = sprintf(__('%d pamoka', 'alps-gutenberg-blocks'), $lesson['number']);
        $out = '<section class="alps-ll__hero u-theme--background-color--dark' . ($video ? ' has-video' : '') . '">'
            . '<div class="alps-ll__hero-text">'
            . '<p class="alps-ll__eyebrow">' . esc_html($eyebrow) . ' · ' . esc_html($number) . '</p>';
        if ($lesson['week']) {
            $out .= '<p class="alps-ll__hero-date"><time datetime="' . esc_attr($lesson['week'][1]) . '">' . esc_html($lesson['week'][0]) . '</time></p>';
        }
        $out .= '<h' . $this->level . ' class="alps-ll__hero-title" data-bible-skip><a href="' . esc_url($lesson['url']) . '">' . esc_html($lesson['title']) . '</a></h' . $this->level . '>'
            . $this->details($lesson, $showReadings, $showVerse)
            . '<a class="alps-ll__button" href="' . esc_url($lesson['url']) . '" aria-hidden="true" tabindex="-1">' . esc_html__('Skaityti pamoką', 'alps-gutenberg-blocks') . ' →</a>'
            . '</div>';
        if ($video) {
            $out .= '<div class="alps-ll__hero-media">' . self::videoLink($video, $lesson['title'], 'maxresdefault', true) . '</div>';
        }
        return $out . '</section>';
    }

    /**
     * The introduction, after the ALPS CTA block: a light card with a left
     * border in the theme colour, a serif title and text. Compact (no text)
     * under a hero.
     */
    private function intro($intro, $compact)
    {
        $out = '<div class="alps-ll__intro u-theme--border-color--dark--left' . ($compact ? ' alps-ll__intro--compact' : '') . '">'
            . '<p class="alps-ll__eyebrow u-theme--color--dark">' . esc_html__('Įžanga', 'alps-gutenberg-blocks') . '</p>'
            . '<h' . $this->level . ' class="alps-ll__intro-title" data-bible-skip><a href="' . esc_url($intro['url']) . '">' . esc_html(preg_replace('/^Įžanga\s*[–—:-]\s*/u', '', $intro['title'])) . '</a></h' . $this->level . '>';
        $text = $compact ? '' : self::introText($intro['content']);
        if ('' !== $text) {
            $out .= '<p class="alps-ll__intro-text">' . esc_html($text) . '</p>';
        }
        return $out . '<span class="alps-ll__more u-theme--color--dark" aria-hidden="true">' . esc_html__('Skaityti įžangą', 'alps-gutenberg-blocks') . ' →</span></div>';
    }

    /** The quarter cover for lessons without a video: the featured image of the page showing the block. */
    public static function coverUrl()
    {
        $postId = get_the_ID();
        $thumb = $postId ? get_post_thumbnail_id($postId) : 0;
        $url = $thumb ? wp_get_attachment_image_url($thumb, 'medium_large') : '';
        return is_string($url) ? $url : '';
    }

    /** Heading level of the lesson, hero and introduction titles. */
    private $level = 2;

    public function render($attributes)
    {
        $attributes = is_array($attributes) ? $attributes : [];
        $showUpcoming = self::boolValue($attributes['showUpcoming'] ?? null, false);
        $showIntro = self::boolValue($attributes['showIntro'] ?? null, true);
        $showReadings = self::boolValue($attributes['showReadings'] ?? null, true);
        $showVerse = self::boolValue($attributes['showVerse'] ?? null, true);
        $showVideos = self::boolValue($attributes['showVideos'] ?? null, true);
        $layout = in_array($attributes['layout'] ?? '', ['hero', 'media', 'side'], true) ? $attributes['layout'] : 'hero';
        $placeholder = in_array($attributes['placeholder'] ?? '', ['cover', 'color', 'none'], true) ? $attributes['placeholder'] : 'cover';
        $cover = 'media' === $layout && 'cover' === $placeholder ? self::coverUrl() : '';
        if ('' === self::category($attributes)) {
            // Without a category the query would list unrelated site posts: tell editors, show visitors nothing.
            $editor = (defined('REST_REQUEST') && REST_REQUEST) || is_admin() || is_preview();
            return $editor && current_user_can('edit_posts')
                ? '<div ' . get_block_wrapper_attributes(['class' => 'alps-ll']) . '><p class="alps-ll__empty">' . esc_html__('Nurodykite ketvirčio kategoriją (bloko nustatymuose).', 'alps-gutenberg-blocks') . '</p></div>'
                : '';
        }
        $query = new \WP_Query($this->queryArgs($attributes, $showUpcoming));
        wp_enqueue_style(self::HANDLE);
        wp_enqueue_script(LessonNavBlock::HANDLE . '-view');

        // "no-prefetch": that script loads the lessons itself, WordPress should not load them again.
        $output = '<div ' . get_block_wrapper_attributes(['class' => 'alps-ll no-prefetch alps-ll--' . $layout]) . '>';
        $heading = $attributes['heading'] ?? '';
        $heading = is_scalar($heading) ? trim((string) $heading) : '';
        if ('' !== $heading) {
            $output .= '<h2 class="alps-ll__heading">' . esc_html($heading) . '</h2>';
        }
        // Titles sit under the block's own h2 when it has one, else directly under the page's h1.
        $this->level = '' !== $heading ? 3 : 2;
        $today = wp_date('Y-m-d');
        [$intro, $lessons] = $this->lessons($query->posts, $today);
        if (! $lessons && ! ($showIntro && $intro)) {
            return $output . '<p class="alps-ll__empty">' . esc_html__('Pamokų nerasta.', 'alps-gutenberg-blocks') . '</p></div>';
        }
        $videos = [];
        foreach ($showVideos ? $lessons : [] as $lesson) {
            $videos[$lesson['id']] = $lesson['upcoming'] ? '' : self::video($lesson['content']);
        }
        $videos = LessonVideos::watchable($videos);
        $video = function ($lesson) use ($videos) {
            return $videos[$lesson['id']] ?? '';
        };

        $heroId = 0;
        if ('hero' === $layout) {
            [$hero, $eyebrow] = self::heroLesson($lessons, $today);
            if ($hero) {
                $heroId = $hero['id'];
                $output .= $this->hero($hero, $eyebrow, $video($hero), $showReadings, $showVerse);
            }
        }
        if ($showIntro && $intro && ! $intro['upcoming']) {
            $output .= $this->intro($intro, 'hero' === $layout && $heroId);
        }

        if ($lessons) {
            $output .= '<ol class="alps-ll__list">';
            foreach ($lessons as $lesson) {
                $id = $video($lesson);
                $classes = 'alps-ll__item' . ($lesson['current'] ? ' is-current u-theme--border-color--dark' : '') . ($lesson['upcoming'] ? ' is-upcoming' : '') . ($lesson['id'] === $heroId ? ' is-hero' : '') . ('media' === $layout && ! $id ? ' no-video' : '');
                $output .= '<li class="' . $classes . '"' . ($lesson['current'] ? ' aria-current="date"' : '') . '>';
                if ('media' === $layout && ($id || 'none' !== $placeholder)) {
                    // A 16:9 tile: the video's thumbnail, or without a video the
                    // quarter cover (the page's featured image) or the theme colour.
                    // The whole cover stands in the middle over a blurred copy of itself
                    // (the same file), like the theme's page header.
                    // On a thumbnail or the cover the number is the same corner badge.
                    $tileClass = 'alps-ll__tile';
                    if (! $id) {
                        $tileClass .= $cover ? ' alps-ll__tile--cover' : ($lesson['upcoming'] ? '' : ' u-theme--background-color--dark');
                    }
                    $output .= '<div class="' . $tileClass . '">'
                        . ($id ? self::videoLink($id, $lesson['title'], 'hqdefault', false) : '')
                        . (! $id && $cover ? '<img class="alps-ll__tile-blur" src="' . esc_url($cover) . '" alt="" loading="lazy" decoding="async"><img class="alps-ll__tile-img" src="' . esc_url($cover) . '" alt="" loading="lazy" decoding="async">' : '')
                        . '<span class="alps-ll__tile-num" aria-hidden="true">' . (int) $lesson['number'] . '</span></div>';
                } elseif ('media' !== $layout) {
                    $output .= '<span class="alps-ll__num' . ($lesson['upcoming'] ? '' : ' u-theme--background-color--dark') . '" aria-hidden="true">' . (int) $lesson['number'] . '</span>';
                }
                $output .= '<div class="alps-ll__body">' . $this->meta($lesson);
                /* translators: %d: lesson number */
                $number = sprintf(__('%d pamoka:', 'alps-gutenberg-blocks'), $lesson['number']);
                $label = '<span class="alps-ll__sr">' . esc_html($number) . ' </span>' . esc_html($lesson['title']);
                $output .= '<h' . $this->level . ' class="alps-ll__title" data-bible-skip>' . ($lesson['upcoming'] ? $label : '<a href="' . esc_url($lesson['url']) . '">' . $label . '</a>') . '</h' . $this->level . '>';
                if ('hero' === $layout) {
                    // Compact rows under the hero: readings only, and a link that plays the video.
                    $output .= $this->details($lesson, $showReadings, false);
                    if ($id) {
                        $output .= '<a class="alps-ll__chip" href="' . esc_url('https://www.youtube.com/watch?v=' . $id) . '" data-alps-ll-video="' . esc_attr($id) . '"><span class="alps-ll__chip-icon" aria-hidden="true"></span>' . esc_html__('Vaizdo įrašas', 'alps-gutenberg-blocks') . '<span class="alps-ll__sr">: ' . esc_html($lesson['title']) . '</span></a>';
                        wp_enqueue_script(self::HANDLE . '-view');
                    }
                } else {
                    $output .= $this->details($lesson, $showReadings, $showVerse);
                }
                $output .= '</div>';
                if ('side' === $layout && $id) {
                    $output .= '<div class="alps-ll__side">' . self::videoLink($id, $lesson['title'], 'mqdefault', false) . '</div>';
                }
                $output .= '</li>';
            }
            $output .= '</ol>';
        }
        return $output . '</div>';
    }
}
