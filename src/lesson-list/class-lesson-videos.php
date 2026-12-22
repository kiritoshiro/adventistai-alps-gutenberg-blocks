<?php
namespace ALPS\Gutenberg\Blocks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Which lesson videos can be watched. YouTube's image server has no thumbnail
 * for a private or deleted video (404), so those are not shown; an unlisted one
 * has it. WP-Cron asks, never the page view, and keeps the answer in the
 * lesson's post meta. Until the first answer a video is shown.
 */
class LessonVideos
{
    const META = '_alps_gb_video';
    const CHECK = 'alps_gb_check_lesson_videos';

    public function init()
    {
        add_action(self::CHECK, [$this, 'check']);
    }

    /** From [lesson ID => video ID], those that can be watched; schedules a check of the ones last checked over 12 hours ago. */
    public static function watchable($videos)
    {
        $videos = array_filter($videos);
        $due = [];
        foreach ($videos as $postId => $id) {
            $known = self::known($postId, $id);
            if (($known['until'] ?? 0) <= time()) {
                $due[] = $postId;
            }
            if (! ($known['public'] ?? true)) {
                unset($videos[$postId]);
            }
        }
        if ($due && ! wp_next_scheduled(self::CHECK, [$due])) {
            wp_schedule_single_event(time(), self::CHECK, [$due]);
        }
        return $videos;
    }

    private static function known($postId, $id)
    {
        $known = get_post_meta($postId, self::META, true);
        return is_array($known) && ($known['video'] ?? '') === $id ? $known : [];
    }

    /** Checks the videos of the given lessons, which are of one quarter. */
    public function check($postIds)
    {
        $changed = 0;
        $answers = true;
        foreach ((array) $postIds as $postId) {
            $post = get_post($postId);
            $id = $post ? LessonListBlock::video($post->post_content) : '';
            if ('' === $id) {
                continue;
            }
            $known = self::known($postId, $id);
            if (($known['until'] ?? 0) > time()) {
                continue; // Another check, of this lesson alone or of its quarter, was first.
            }
            $code = ! $answers ? 0 : (int) wp_remote_retrieve_response_code(wp_remote_head('https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg', ['timeout' => 5]));
            if (! in_array($code, [200, 404], true)) {
                // YouTube does not answer: ask no more now, keep what is known and try again in 10 minutes.
                $answers = false;
                update_post_meta($postId, self::META, ['video' => $id, 'public' => $known['public'] ?? true, 'until' => time() + 10 * MINUTE_IN_SECONDS]);
                continue;
            }
            update_post_meta($postId, self::META, ['video' => $id, 'public' => 200 === $code, 'until' => time() + 12 * HOUR_IN_SECONDS]);
            if ((200 === $code) !== ($known['public'] ?? true)) {
                $changed = $postId;
            }
        }
        if ($changed) {
            do_action(LessonCache::CHANGED, $changed); // Purges the whole quarter from Cloudflare.
        }
    }
}
