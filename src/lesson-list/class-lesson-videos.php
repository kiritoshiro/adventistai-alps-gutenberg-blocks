<?php
namespace ALPS\Gutenberg\Blocks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Which lesson videos can be watched. YouTube's image server has no thumbnail
 * for a private or deleted video (404), so those are not shown; an unlisted one
 * has it. The answers are kept for 12 hours, so a video made public again
 * appears by itself.
 */
class LessonVideos
{
    const OPTION = 'alps_gb_lesson_videos';

    /** The given video IDs that can be watched; all new ones are asked about at once. */
    public static function watchable($ids)
    {
        $ids = array_values(array_unique(array_filter($ids)));
        $known = get_option(self::OPTION);
        $known = is_array($known) ? $known : [];
        $now = time();
        $ask = array_filter($ids, function ($id) use ($known, $now) {
            return ($known[$id][1] ?? 0) <= $now;
        });
        if ($ask) {
            foreach (static::codes($ask) as $id => $code) {
                $answered = in_array($code, [200, 404], true);
                // Without an answer the last one stays, or the video is shown, and it is asked again soon.
                $known[$id] = [$answered ? 200 === $code : $known[$id][0] ?? true, $now + ($answered ? 12 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS)];
            }
            update_option(self::OPTION, array_filter($known, function ($video) use ($now) {
                return $video[1] > $now - 30 * DAY_IN_SECONDS; // Forget videos no longer in use.
            }), false);
        }
        return array_values(array_filter($ids, function ($id) use ($known) {
            return $known[$id][0];
        }));
    }

    /** Video ID => HTTP status of its thumbnail, 0 without an answer. */
    protected static function codes($ids)
    {
        $requests = [];
        foreach ($ids as $id) {
            $requests[$id] = ['url' => 'https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg', 'type' => 'HEAD'];
        }
        try {
            $answers = \WpOrg\Requests\Requests::request_multiple($requests, ['timeout' => 3, 'connect_timeout' => 3, 'verify' => ABSPATH . WPINC . '/certificates/ca-bundle.crt']);
        } catch (\Throwable $e) {
            $answers = [];
        }
        $codes = [];
        foreach ($ids as $id) {
            $codes[$id] = (int) ($answers[$id]->status_code ?? 0);
        }
        return $codes;
    }
}
