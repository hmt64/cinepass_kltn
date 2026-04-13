<?php

namespace App\Support;

class TrailerEmbed
{
    /** Chuỗi an toàn để đưa vào thuộc tính src của iframe. */
    private static function escAttr(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Trả về HTML: iframe nhúng YouTube, giữ nguyên iframe có sẵn, hoặc link ngoài.
     */
    public static function html(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        $raw = trim($raw);
        if (preg_match('/<iframe[\s>]/i', $raw)) {
            return $raw;
        }

        $id = self::extractYoutubeId($raw);
        if ($id === null) {
            $href = self::escAttr($raw);

            return '<p><a class="cp-btn cp-btn--ghost" href="'.$href.'" target="_blank" rel="noopener noreferrer">Mở trailer (liên kết ngoài)</a></p>';
        }

        $src = 'https://www.youtube.com/embed/'.$id.'?rel=0';

        return '<div class="cp-trailer-iframe-inner"><iframe src="'.self::escAttr($src).'" title="Trailer phim" width="560" height="315" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe></div>';
    }

    private static function extractYoutubeId(string $url): ?string
    {
        if (preg_match('~(?:youtube\.com/embed/|youtu\.be/)([a-zA-Z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }
        if (preg_match('~[?&]v=([a-zA-Z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
