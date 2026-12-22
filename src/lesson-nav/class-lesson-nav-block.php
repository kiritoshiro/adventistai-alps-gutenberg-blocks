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

    public function init()
    {
        wp_register_style(self::HANDLE, plugins_url('dist/lesson-nav.css', dirname(__DIR__, 2) . '/plugin.php'), [], ALPS_GUTENBERG_VERSION);
        register_block_type(__DIR__ . '/block.json', ['render_callback' => [$this, 'render']]);
        add_filter('render_block_core/embed', [$this, 'embed'], 10, 2);
    }

    /**
     * In a post with this block, the lesson's own YouTube embed becomes a
     * thumbnail that opens the lesson list's large player; the embed itself is
     * a small player in the side column. Other videos stay as they are.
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
    private static function step($item, $direction, $class)
    {
        if (! $item) {
            return '<span class="' . $class . ' ' . $class . '--' . $direction . ' is-empty"></span>';
        }
        $label = 'prev' === $direction ? __('Ankstesnė', 'alps-gutenberg-blocks') : __('Kita', 'alps-gutenberg-blocks');
        $text = '<span class="alps-ln__step-text"><span class="alps-ln__step-label">' . esc_html($label) . '<span class="alps-ln__sep"> · </span><span class="alps-ln__step-name">' . esc_html(self::name($item)) . '</span></span> '
            . '<span class="alps-ln__step-title">' . esc_html($item['number'] ? $item['title'] : '') . '</span>'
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

    public function render($attributes)
    {
        $attributes = is_array($attributes) ? $attributes : [];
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
            return ($prev || $next) ? $out . self::step($prev, 'prev', 'alps-ln__step') . self::step($next, 'next', 'alps-ln__step') . '</nav>' : '';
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
