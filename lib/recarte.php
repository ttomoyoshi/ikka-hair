<?php
/*
 * ReCarte から営業情報（営業時間・カレンダー・写真など）を読む。
 * 読んだ内容は cache/ に10分ほど覚えておく。ReCarte が止まっていても、最後に読めた内容でページを出す。
 */

function recarte_site(array $config): ?array
{
    $file = __DIR__.'/../cache/site.json';
    $fresh = is_file($file) && (time() - filemtime($file)) < $config['cache_seconds'];

    if ($fresh) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            return $data;
        }
    }

    $url = rtrim($config['recarte_base'], '/').'/api/public/v1/stores/'.rawurlencode($config['store_key']).'/site';
    $body = http_get($url, 8);
    $data = $body !== null ? json_decode($body, true) : null;

    if (is_array($data) && isset($data['calendars'])) {
        @file_put_contents($file, $body, LOCK_EX);

        return $data;
    }

    // 読めなかったときは、古くても最後に読めた内容を使う
    if (is_file($file)) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            @touch($file, time() - $config['cache_seconds'] + 60);   // 1分後にもう一度読みに行く

            return $data;
        }
    }

    return null;
}

function http_get(string $url, int $timeout): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'IKKA-homepage',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($body !== false && $code === 200) ? (string) $body : null;
    }

    $context = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "Accept: application/json\r\n"]]);
    $body = @file_get_contents($url, false, $context);

    return $body === false ? null : $body;
}

/*
 * ReCarte の写真（大きいPNG）を、ホームページ用に小さいJPEGにして cache/img/ に置く。
 * 作れないとき（GDがない・読めない）は、元のURLをそのまま返す。
 */
function site_image(string $url, int $width = 1400): string
{
    if (! function_exists('imagecreatefromstring')) {
        return $url;
    }

    $name = substr(sha1($url.'|'.$width), 0, 20).'.jpg';
    $path = __DIR__.'/../cache/img/'.$name;

    if (! is_file($path)) {
        $binary = http_get($url, 15);
        $source = $binary !== null ? @imagecreatefromstring($binary) : false;
        if (! $source) {
            return $url;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, $width / max(1, $w));
        $out = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $source, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        @imagejpeg($out, $path, 82);
        imagedestroy($source);
        imagedestroy($out);

        if (! is_file($path)) {
            return $url;
        }
    }

    return 'cache/img/'.$name;
}

function h(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function nl(?string $text): string
{
    return nl2br(h($text), false);
}

/*
 * 日本語の文章を「、」「。」の後ろでだけ折り返すようにする（スマホで「プライベートサロ／ンです。」のように言葉の途中で切れないように）。
 * 「/」を書いたところでも折り返せる。区切りごとに <span class="ph"> で包む。1つの区切りが1行より長いときは、その中で折り返す。改行はそのまま <br>。
 */
function phrases(?string $text): string
{
    $lines = preg_split('/\R/u', (string) $text) ?: [];
    $out = [];
    foreach ($lines as $line) {
        // 「/」を書いたところでも折り返せる（「/」は画面には出ない）
        $parts = preg_split('#/|(?<=[、。！？])#u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out[] = implode('', array_map(fn (string $part): string => '<span class="ph">'.h($part).'</span>', $parts));
    }

    return implode('<br>', $out);
}
