<?php
namespace ALPS\Gutenberg\Blocks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Navigation between the lessons of one quarter, shown in the lesson posts.
 * Reads the same posts as the lesson list (LessonListBlock).
 */
class LessonNavBlock
{
    const HANDLE = 'alps-gb-lesson-nav';
    const ROMAN = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

    public function init()
    {
        wp_register_style(self::HANDLE, plugins_url('dist/lesson-nav.css', dirname(__DIR__, 2) . '/plugin.php'), [], ALPS_GUTENBERG_VERSION);
        register_block_type(__DIR__ . '/block.json', ['render_callback' => [$this, 'render']]);
        add_filter('render_block_core/embed', [$this, 'embed'], 10, 2);
    }

    /**
     * In a post with this block, the lesson's own YouTube embed becomes a
     * thumbnail that opens the lesson list's large player; the embed itself is
     * a small player at the top of the text. Other videos stay as they are.
     * It depends only on the post, with no "already shown" flag: the content can
     * be rendered more than once per request (excerpts, SEO plugins), and a flag
     * would leave the visible copy without the thumbnail.
     */
    public function embed($html, $block)
    {
        $url = $block['attrs']['url'] ?? '';
        $id = is_string($url) ? LessonListBlock::videoId($url) : '';
        if ('' === $id || is_feed() || ! is_singular()) {
            return $html;
        }
        $post = get_post();
        if (! $post || post_password_required($post) || ! has_block('alps-gutenberg-blocks/lesson-nav', $post) || LessonListBlock::video($post->post_content) !== $id) {
            return $html;
        }
        wp_enqueue_style(LessonListBlock::HANDLE);
        return '<div class="alps-ll alps-ll--single">' . LessonListBlock::videoLink($id, LessonListBlock::splitTitle(get_the_title($post))[1], 'hqdefault', false) . '</div>';
    }

    /** The quarter's category: the setting, else the first category of the post showing the block. */
    private static function category($attributes, $postId)
    {
        $category = LessonListBlock::category($attributes);
        if ('' !== $category) {
            return $category;
        }
        $terms = $postId ? get_the_category($postId) : [];
        return $terms ? (string) (int) $terms[0]->term_id : '';
    }

    /** The [category, quarter page] of each navigation block in a post's content. */
    public static function uses($post)
    {
        preg_match_all('~<!-- wp:alps-gutenberg-blocks/lesson-nav (\{.*?\} )?/?-->~s', $post->post_content, $m);
        return array_values(array_unique(array_map(function ($json) use ($post) {
            $attributes = json_decode(trim($json), true) ?: [];
            return [self::category($attributes, $post->ID), absint(is_scalar($attributes['page'] ?? '') ? $attributes['page'] ?? 0 : 0)];
        }, $m[1]), SORT_REGULAR));
    }

    /** "2027-01 Didžiosios …" → "Didžiosios …" */
    private static function quarterTitle($page, $category)
    {
        if ($page) {
            return trim(wp_strip_all_tags(get_the_title($page)));
        }
        $term = ctype_digit($category) ? get_term((int) $category, 'category') : get_term_by('slug', $category, 'category');
        return $term && ! is_wp_error($term) ? trim(preg_replace('/^\d{4}[-\/ ]\d{1,2}\s+/u', '', $term->name)) : '';
    }

    private static function arrow($direction)
    {
        return '<svg class="alps-ln__arrow" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . ('prev' === $direction ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7') . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    /** "3 pamoka", or "Įžanga" for the introduction. */
    private static function name($item)
    {
        if (! $item['number']) {
            return __('Įžanga', 'alps-gutenberg-blocks');
        }
        /* translators: %d: lesson number */
        return sprintf(__('%d pamoka', 'alps-gutenberg-blocks'), $item['number']);
    }

    /** Previous or next as a link; a scheduled lesson as text; nothing at the ends. */
    /** $page: the quarter page, linked where there is no lesson (before the introduction, after the last one). */
    private static function step($item, $direction, $class, $page)
    {
        if (! $item && $page) {
            $text = '<span class="alps-ln__step-text"><span class="alps-ln__step-label">' . esc_html__('Ketvirtis', 'alps-gutenberg-blocks') . '</span> '
                . '<span class="alps-ln__step-name">' . esc_html__('Visos pamokos', 'alps-gutenberg-blocks') . '</span></span>';
            return '<a class="' . $class . ' ' . $class . '--' . $direction . '" href="' . esc_url(get_permalink($page)) . '">'
                . ('prev' === $direction ? self::arrow('prev') . $text : $text . self::arrow('next')) . '</a>';
        }
        if (! $item) {
            return '<span class="' . $class . ' ' . $class . '--' . $direction . ' is-empty"></span>';
        }
        $label = 'prev' === $direction ? __('Ankstesnė', 'alps-gutenberg-blocks') : __('Kita', 'alps-gutenberg-blocks');
        // Only the number shows; the lesson's title is there for screen readers.
        $text = '<span class="alps-ln__step-text"><span class="alps-ln__step-label">' . esc_html($label) . '</span> '
            . '<span class="alps-ln__step-name">' . esc_html(self::name($item)) . '</span>'
            . ($item['number'] ? '<span class="alps-ln__sr">: ' . esc_html($item['title']) . '</span>' : '')
            . ($item['upcoming'] ? ' <span class="alps-ln__soon">' . esc_html__('Netrukus', 'alps-gutenberg-blocks') . '</span>' : '') . '</span>';
        $inner = 'prev' === $direction ? self::arrow('prev') . $text : $text . self::arrow('next');
        $classes = $class . ' ' . $class . '--' . $direction;
        return $item['upcoming']
            ? '<span class="' . $classes . ' is-upcoming">' . $inner . '</span>'
            : '<a class="' . $classes . '" href="' . esc_url($item['url']) . '" rel="' . $direction . '">' . $inner . '</a>';
    }

    /** All lessons as rows with number and title. */
    private static function rows($items, $currentId)
    {
        $out = '<ol class="alps-ln__rows">';
        foreach ($items as $item) {
            $here = $item['id'] === $currentId;
            $inner = '<span class="alps-ln__num" aria-hidden="true">' . ($item['number'] ? (int) $item['number'] : 'Į') . '</span>'
                . '<span class="alps-ln__row-text"><span class="alps-ln__sr">' . esc_html(self::name($item)) . ($item['number'] ? ': ' : '') . '</span>'
                . '<span class="alps-ln__row-title">' . ($item['number'] ? esc_html($item['title']) : '<span aria-hidden="true">' . esc_html__('Įžanga', 'alps-gutenberg-blocks') . '</span>') . '</span>'
                . '</span>';
            $out .= '<li class="alps-ln__row' . ($here ? ' is-here' : '') . ($item['upcoming'] ? ' is-upcoming' : '') . '">'
                . ($item['upcoming'] ? '<span class="alps-ln__row-link">' . $inner . '</span>'
                    : '<a class="alps-ln__row-link" href="' . esc_url($item['url']) . '"' . ($here ? ' aria-current="page"' : '') . '>' . $inner . '</a>')
                . '</li>';
        }
        return $out . '</ol>';
    }

    /**
     * "Title (2026/IV)" → ['Title', 2026, 4], or null for any other page. The
     * site also has "(2026-03)" and "Title 2025/III".
     */
    public static function quarter($title)
    {
        if (! preg_match('~^(.*\S)(?|\s*\((20\d\d)\s*[/-]\s*(IV|I{1,3}|0?[1-4])\)|\s+(20\d\d)\s*[/-]\s*(IV|I{1,3}|0?[1-4]))$~u', trim($title), $m)) {
            return null;
        }
        $roman = array_search($m[3], self::ROMAN, true);
        return [$m[1], (int) $m[2], false === $roman ? (int) $m[3] : $roman];
    }

    /**
     * All quarter pages of the site by year, newest first. This page's year and
     * the newest one are open (the two newest when they are the same).
     */
    private static function quarters($currentId)
    {
        $query = new \WP_Query([
            'post_type' => 'page',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        $years = [];
        $here = null;
        foreach ($query->posts as $page) {
            $quarter = self::quarter(wp_strip_all_tags(get_the_title($page)));
            if (! $quarter) {
                continue;
            }
            $years[$quarter[1]][] = ['id' => (int) $page->ID, 'title' => $quarter[0], 'quarter' => $quarter[2], 'url' => get_permalink($page)];
            $here = (int) $page->ID === $currentId ? $quarter : $here;
        }
        if (! $years) {
            return '';
        }
        krsort($years);
        $open = array_slice(array_unique(array_merge($here ? [$here[1]] : [], array_keys($years))), 0, 2);

        /* translators: 1: year, 2: quarter as a Roman numeral */
        $position = $here ? sprintf(__('%1$d m. %2$s ketvirtis', 'alps-gutenberg-blocks'), $here[1], self::ROMAN[$here[2]]) : '';
        $out = '<div class="alps-ln__head">' . ($here ? '<p class="alps-ln__position u-theme--color--dark">' . esc_html($position) . '</p>' : '')
            . '<p class="alps-ln__quarter">' . esc_html__('Visi ketvirčiai', 'alps-gutenberg-blocks') . '</p></div>';
        foreach ($years as $year => $items) {
            usort($items, function ($a, $b) {
                return [$b['quarter'], $b['id']] <=> [$a['quarter'], $a['id']];
            });
            $out .= '<details class="alps-ln__year"' . (in_array($year, $open, true) ? ' open' : '') . '><summary><span>' . esc_html($year) . '<span class="alps-ln__unit"> ' . esc_html__('m.', 'alps-gutenberg-blocks') . '</span></span></summary><ol class="alps-ln__rows">';
            foreach ($items as $item) {
                $isHere = $item['id'] === $currentId;
                /* translators: %s: quarter as a Roman numeral */
                $name = sprintf(__('%s ketvirtis', 'alps-gutenberg-blocks'), self::ROMAN[$item['quarter']]);
                $out .= '<li class="alps-ln__row' . ($isHere ? ' is-here' : '') . '"><a class="alps-ln__row-link" href="' . esc_url($item['url']) . '"' . ($isHere ? ' aria-current="page"' : '') . '>'
                    . '<span class="alps-ln__num" aria-hidden="true">' . esc_html(self::ROMAN[$item['quarter']]) . '</span>'
                    . '<span class="alps-ln__row-text"><span class="alps-ln__sr">' . esc_html($name) . ': </span><span class="alps-ln__row-title">' . esc_html($item['title']) . '</span></span></a></li>';
            }
            $out .= '</ol></details>';
        }
        return $out;
    }

    public function render($attributes)
    {
        $attributes = is_array($attributes) ? $attributes : [];
        if ('quarters' === ($attributes['layout'] ?? '')) {
            $quarters = self::quarters((int) get_the_ID());
            if ('' === $quarters) {
                return '';
            }
            wp_enqueue_style(self::HANDLE);
            return '<nav data-bible-skip ' . get_block_wrapper_attributes(['class' => 'alps-ln alps-ln--list alps-ln--quarters', 'aria-label' => __('Visi ketvirčiai', 'alps-gutenberg-blocks')]) . '>' . $quarters . '</nav>';
        }
        $layout = 'pager' === ($attributes['layout'] ?? '') ? 'pager' : 'list';
        $postId = (int) get_the_ID();
        $category = self::category($attributes, $postId);
        $items = [];
        if ('' !== $category) {
            $list = new LessonListBlock();
            $query = new \WP_Query($list->queryArgs(['category' => $category], true));
            [$intro, $lessons] = $list->lessons($query->posts, wp_date('Y-m-d'));
            $items = $intro && ! $intro['upcoming'] ? array_merge([$intro], $lessons) : $lessons;
        }
        if (! $items) {
            return '';
        }
        wp_enqueue_style(self::HANDLE);

        $at = array_search($postId, array_column($items, 'id'), true);
        $prev = false !== $at && $at > 0 ? $items[$at - 1] : null;
        $next = false !== $at ? ($items[$at + 1] ?? null) : null;
        $page = absint(is_scalar($attributes['page'] ?? '') ? $attributes['page'] ?? 0 : 0);
        $page = $page && 'publish' === get_post_status($page) ? $page : 0;
        $title = self::quarterTitle($page, $category);
        $heading = '' === $title ? '' : ($page ? '<a href="' . esc_url(get_permalink($page)) . '">' . esc_html($title) . '</a>' : esc_html($title));
        $label = 'pager' === $layout ? __('Ankstesnė ir kita pamoka', 'alps-gutenberg-blocks') : __('Ketvirčio pamokos', 'alps-gutenberg-blocks');
        // Titles such as "Danieliaus 8" are links here, not references for the Bible plugin's popup.
        $out = '<nav data-bible-skip ' . get_block_wrapper_attributes(['class' => 'alps-ln alps-ln--' . $layout, 'aria-label' => $label]) . '>';

        if ('pager' === $layout) {
            if (false === $at || ! ($prev || $next || $page)) {
                return '';
            }
            // A quarter's only entry links to the quarter page once, on the left.
            return $out . self::step($prev, 'prev', 'alps-ln__step', $page) . self::step($next, 'next', 'alps-ln__step', $prev ? $page : 0) . '</nav>';
        }
        $numbered = count(array_filter($items, function ($i) { return $i['number'] > 0; }));
        $here = false === $at ? null : $items[$at];
        $position = ! $here ? '' : ($here['number']
            /* translators: 1: lesson number, 2: number of lessons */
            ? sprintf(__('%1$d pamoka iš %2$d', 'alps-gutenberg-blocks'), $here['number'], $numbered)
            : __('Įžanga', 'alps-gutenberg-blocks'));

        $out .= '<div class="alps-ln__head">' . ('' !== $position ? '<p class="alps-ln__position u-theme--color--dark">' . esc_html($position) . '</p>' : '')
            . ('' !== $heading ? '<p class="alps-ln__quarter">' . $heading . '</p>' : '') . '</div>';
        return $out . self::rows($items, $postId) . '</nav>';
    }
}
