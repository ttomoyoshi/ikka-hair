<?php
/*
 * IKKA ホームページ（ikka-hair.rowtech.jp）
 * 営業時間・営業カレンダー・店内写真・LINE などは ReCarte（recarte.rowtech.jp）から読みます。
 * 文章を変えるときは config.php を直してください。
 */
declare(strict_types=1);

require __DIR__.'/lib/recarte.php';
$config = require __DIR__.'/config.php';
date_default_timezone_set('Asia/Tokyo');

$site = recarte_site($config) ?? [];
$fb = $config['fallback'];
$v = fn (string $key) => ($site[$key] ?? null) ?: ($fb[$key] ?? null);

$name = $v('name');
$kana = $v('name_kana');
$phone = $v('phone');
$address = $v('address');
$postal = $v('postal_code');
$bookingUrl = $v('booking_url');
$lineUrl = $v('line_url');
$instagramUrl = $v('instagram_url');
$profile = $site['profile'] ?? null;
$accessNote = ($profile['access_note'] ?? null) ?: $fb['access_note'];
$hours = $site['hours'] ?? [];
$calendars = array_slice($site['calendars'] ?? [], 0, 2);   // 今月と来月
$photos = $profile['photos'] ?? [];
// トップの写真とロゴ：images/ に置いたものがあれば優先。なければ ReCarte の店内写真の1枚目・ロゴ
$localHero = ! empty($config['hero_image']) && is_file(__DIR__.'/'.$config['hero_image']) ? $config['hero_image'] : null;
$localLogo = ! empty($config['logo_image']) && is_file(__DIR__.'/'.$config['logo_image']) ? $config['logo_image'] : null;
$hero = $photos[0]['url'] ?? null;
$heroSrc = $localHero ?? ($hero ? site_image($hero) : null);
// トップで自動で切り替える写真：images/hero.jpg → ReCarte の店内写真（最大6枚）
$slides = array_values(array_filter(array_merge(
    [$localHero],
    array_map(fn (array $photo) => site_image($photo['url']), array_slice($photos, 0, 6)),
)));
$ownerImage = ! empty($config['owner_image']) && is_file(__DIR__.'/'.$config['owner_image']) ? $config['owner_image'] : null;
$logo = $localLogo ?? ($site['logo_url'] ?? null);
$absolute = fn (?string $path) => ($path && ! preg_match('#^https?://#', $path)) ? $config['site_url'].'/'.$path : $path;
$telLink = 'tel:'.preg_replace('/[^0-9+]/', '', (string) $phone);
$lat = $config['map_lat'] ?? null;
$lng = $config['map_lng'] ?? null;
$mapPoint = ($lat && $lng) ? $lat.','.$lng : (string) $address;
// 「Googleマップで開く」：お店のページ（ReCarte に登録したURL）があればそれ、なければピンの位置
$mapOpenUrl = ($site['google_map_url'] ?? null) ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($mapPoint);
$weekdays = ['日', '月', '火', '水', '木', '金', '土'];

// 検索エンジン向けのお店の情報（構造化データ）
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'HairSalon',
    'name' => $name,
    'alternateName' => $kana,
    'url' => $config['site_url'].'/',
    'telephone' => $phone,
    'address' => [
        '@type' => 'PostalAddress',
        'postalCode' => $postal,
        'addressRegion' => '大分県',
        'addressLocality' => '大分市',
        'streetAddress' => preg_replace('/^大分県大分市\s*/u', '', (string) $address),
        'addressCountry' => 'JP',
    ],
    'geo' => ($lat && $lng) ? ['@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng] : null,
    'image' => $heroSrc ? [$absolute($heroSrc)] : null,
    'logo' => $absolute($logo),
    'sameAs' => array_values(array_filter([$instagramUrl, $site['google_map_url'] ?? null, $bookingUrl])),
    'potentialAction' => ['@type' => 'ReserveAction', 'target' => $bookingUrl],
];
$jsonLd = array_filter($jsonLd, fn ($value) => $value !== null && $value !== '');

$icon = [
    'calendar' => '<path d="M7 3v3M17 3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/>',
    'phone' => '<path d="M6.6 3.5 9 3l1.6 4-2 1.3a12 12 0 0 0 7.1 7.1l1.3-2 4 1.6-.5 2.4a2 2 0 0 1-2 1.6C10.4 19 5 13.6 5 5.5a2 2 0 0 1 1.6-2z"/>',
    'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
    'line' => '<path d="M12 4C7 4 3 7.2 3 11.2c0 3.6 3.2 6.6 7.5 7.1l-.4 2.2c-.1.4.3.7.7.5l3.7-2.4c4.2-.9 6.5-3.8 6.5-7.4C21 7.2 17 4 12 4z"/><path d="M8 9.5v3.5h2M12 9.5v3.5M14.5 13V9.5l2.5 3.5V9.5"/>',
    'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'car' => '<path d="M5 16V11l2-4.5h10L19 11v5M5 16h14M5 16v2M19 16v2M5 11h14"/><circle cx="8" cy="13.5" r=".8" fill="currentColor"/><circle cx="16" cy="13.5" r=".8" fill="currentColor"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
];
$svg = fn (string $key, string $class = 'ic') => '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icon[$key].'</svg>';
?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($config['seo_title']) ?></title>
<meta name="description" content="<?= h($config['seo_description']) ?>">
<?php if (! empty($config['google_site_verification'])): ?><meta name="google-site-verification" content="<?= h($config['google_site_verification']) ?>">
<?php endif; ?>
<link rel="canonical" href="<?= h($config['site_url']) ?>/">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h($config['seo_title']) ?>">
<meta property="og:description" content="<?= h($config['seo_description']) ?>">
<meta property="og:url" content="<?= h($config['site_url']) ?>/">
<?php if ($heroSrc): ?><meta property="og:image" content="<?= h($absolute($heroSrc)) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<?php if ($logo): ?><link rel="icon" href="<?= h($logo) ?>">
<?php endif; ?>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__.'/assets/style.css') ?>">
<script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body>

<header class="nav">
  <nav aria-label="ページ内のメニュー">
    <a href="#calendar">お休み・カレンダー</a>
    <a href="#about">IKKAのこと</a>
    <a href="#access">アクセス</a>
    <?php if ($instagramUrl): ?><a href="<?= h($instagramUrl) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
    <a href="<?= h($bookingUrl) ?>" class="nav-book">WEB予約・空き状況</a>
  </nav>
</header>

<main>
  <section class="hero">
    <div class="hero-photo" role="img" aria-label="<?= h($name) ?>の店内" data-seconds="<?= (int) ($config['slide_seconds'] ?? 5) ?>">
      <?php foreach ($slides as $i => $src): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?>" style="background-image:url('<?= h($src) ?>')"></div>
      <?php endforeach; ?>
    </div>
    <div class="hero-body">
      <?php if ($logo): ?><img class="hero-logo" src="<?= h($logo) ?>" alt="<?= h($name) ?>" width="120" height="120"><?php endif; ?>
      <h1 class="hero-name"><?= h($name) ?></h1>
      <p class="hero-sub"><?= h($kana) ?>｜大分市大在の美容室</p>
      <p class="hero-lead"><?= phrases($config['lead']) ?></p>
      <ul class="hero-info">
        <li><?= $svg('phone') ?><a href="<?= h($telLink) ?>"><?= h($phone) ?></a></li>
        <li><?= $svg('pin') ?><span><?= h($address) ?></span></li>
      </ul>
      <div class="btns">
        <a class="btn btn-main" href="<?= h($bookingUrl) ?>"><?= $svg('calendar') ?>WEBで予約する</a>
        <?php if ($lineUrl): ?><a class="btn" href="<?= h($lineUrl) ?>" target="_blank" rel="noopener"><?= $svg('line') ?>LINEで問い合わせ</a><?php endif; ?>
        <?php if ($instagramUrl): ?><a class="btn" href="<?= h($instagramUrl) ?>" target="_blank" rel="noopener"><?= $svg('instagram') ?>Instagram</a><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="sec" id="calendar">
    <div class="card">
      <h2 class="sec-title">営業カレンダー</h2>
      <?php if ($calendars): ?>
        <div class="cals">
          <?php foreach ($calendars as $cal): ?>
            <div class="cal">
              <h3 class="cal-title"><?= h($cal['label']) ?></h3>
              <table>
                <thead><tr><?php foreach ($weekdays as $i => $wd): ?><th class="<?= $i === 0 ? 'sun' : ($i === 6 ? 'sat' : '') ?>"><?= $wd ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                  <?php foreach ($cal['weeks'] as $week): ?>
                    <tr>
                      <?php foreach ($week as $i => $day): ?>
                        <?php if ($day === null): ?><td></td><?php continue; endif; ?>
                        <?php
                          $classes = [$day['state']];
                          if ($i === 0 || $day['holiday']) { $classes[] = 'sun'; } elseif ($i === 6) { $classes[] = 'sat'; }
                          $note = $day['state'] === 'closed' ? '休' : ($day['state'] === 'short' ? '〜'.$day['closing'] : '');
                        ?>
                        <td class="<?= h(implode(' ', $classes)) ?>"<?php if ($day['holiday']): ?> title="<?= h($day['holiday']) ?>"<?php endif; ?>>
                          <span class="d"><?= (int) $day['day'] ?></span><?php if ($note !== ''): ?><span class="n"><?= h($note) ?></span><?php endif; ?>
                        </td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="legend"><span class="key closed"></span>お休み　<span class="key short"></span>時短営業（〜最終受付）</p>
      <?php else: ?>
        <p class="muted">カレンダーを読み込めませんでした。お休みは<a href="<?= h($bookingUrl) ?>">予約ページ</a>でご確認ください。</p>
      <?php endif; ?>

      <dl class="facts">
        <?php if ($hours): ?><div><dt><?= $svg('clock') ?>営業時間</dt><dd><?= implode('<br>', array_map('h', $hours)) ?><?php if (! empty($profile['hours_note'])): ?><br><span class="muted"><?= nl($profile['hours_note']) ?></span><?php endif; ?></dd></div><?php endif; ?>
        <?php if (! empty($profile['holidays_note'])): ?><div><dt><?= $svg('calendar') ?>定休日</dt><dd><?= nl($profile['holidays_note']) ?></dd></div><?php endif; ?>
      </dl>
      <p class="center"><a class="btn btn-main" href="<?= h($bookingUrl) ?>"><?= $svg('calendar') ?>空き状況を見る・予約する</a></p>
    </div>
  </section>


  <section class="sec" id="about">
    <div class="card card-narrow">
      <h2 class="sec-title"><?= h($config['profile_title']) ?></h2>
      <?php if ($ownerImage): ?><figure class="owner"><img src="<?= h($ownerImage) ?>" alt="<?= h($config['owner_image_alt'] ?? '') ?>" loading="lazy"></figure><?php endif; ?>
      <?php foreach ($config['profile'] as $paragraph): ?><p><?= h($paragraph) ?></p><?php endforeach; ?>
    </div>
  </section>

  <section class="sec" id="booking">
    <div class="card card-narrow">
      <h2 class="sec-title">ご予約について</h2>
      <p><?= nl($config['booking_note']) ?></p>
      <div class="btns center">
        <a class="btn btn-main" href="<?= h($bookingUrl) ?>"><?= $svg('calendar') ?>WEBで予約する</a>
        <?php if ($lineUrl): ?><a class="btn" href="<?= h($lineUrl) ?>" target="_blank" rel="noopener"><?= $svg('line') ?>LINEで問い合わせ</a><?php endif; ?>
        <a class="btn" href="<?= h($telLink) ?>"><?= $svg('phone') ?>電話する</a>
      </div>
    </div>
  </section>

  <section class="sec" id="access">
    <div class="card">
      <h2 class="sec-title">アクセス</h2>
      <div class="access">
        <dl class="facts">
          <div><dt><?= $svg('pin') ?>住所</dt><dd>〒<?= h($postal) ?><br><?= h($address) ?><br><a href="<?= h($mapOpenUrl) ?>" target="_blank" rel="noopener">Googleマップで開く<?= $svg('arrow', 'ic ic-s') ?></a></dd></div>
          <div><dt><?= $svg('car') ?>アクセス</dt><dd><?= nl($accessNote) ?></dd></div>
          <?php if (! empty($profile['parking_note'])): ?><div><dt><?= $svg('car') ?>駐車場</dt><dd><?= nl($profile['parking_note']) ?></dd></div><?php endif; ?>
          <?php if (! empty($profile['payment_methods'])): ?><div><dt><?= $svg('clock') ?>お支払い</dt><dd><?= h(implode('・', $profile['payment_methods'])) ?><?php if (! empty($profile['payment_note'])): ?><br><span class="muted"><?= nl($profile['payment_note']) ?></span><?php endif; ?></dd></div><?php endif; ?>
          <div><dt><?= $svg('phone') ?>お電話</dt><dd><a href="<?= h($telLink) ?>"><?= h($phone) ?></a></dd></div>
        </dl>
        <iframe class="map" src="https://maps.google.com/maps?q=<?= rawurlencode($mapPoint) ?>&amp;z=17&amp;output=embed" title="<?= h($name) ?>の地図" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
    </div>
  </section>
</main>

<footer class="foot">
  <p class="foot-name"><?= h($name) ?>（<?= h($kana) ?>）　大分市大在の美容室</p>
  <p class="foot-links">
    <a href="<?= h($bookingUrl) ?>">WEB予約</a>
    <?php if ($instagramUrl): ?><a href="<?= h($instagramUrl) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
    <?php if ($lineUrl): ?><a href="<?= h($lineUrl) ?>" target="_blank" rel="noopener">LINE</a><?php endif; ?>
  </p>
  <p class="foot-copy">&copy; <?= date('Y') ?> <?= h($name) ?></p>
</footer>

<a class="float-book" href="<?= h($bookingUrl) ?>"><?= $svg('calendar') ?>WEB予約</a>
<script>
// トップの写真を自動で切り替える（動きを減らす設定のときは切り替えない）
(function () {
  var box = document.querySelector('.hero-photo');
  var slides = box ? box.querySelectorAll('.slide') : [];
  if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var i = 0, wait = (parseInt(box.getAttribute('data-seconds'), 10) || 5) * 1000;
  setInterval(function () {
    slides[i].classList.remove('is-active');
    i = (i + 1) % slides.length;
    slides[i].classList.add('is-active');
  }, wait);
})();
</script>
</body>
</html>
