<?php
/*
 * IKKA ホームページの設定。
 * 店名・住所・電話・営業時間・営業カレンダー・店内写真・LINE は ReCarte から自動で読みます（ReCarte の管理画面で直せば、ここも変わります）。
 * このファイルで決めるのは、ReCarte にない文章と、ReCarte が読めないときの予備の値だけです。
 */
return [
    // ReCarte の店舗ID（予約ページ https://recarte.rowtech.jp/r/ikka-madokoro の最後の部分）
    'store_key' => 'ikka-madokoro',
    'recarte_base' => 'https://recarte.rowtech.jp',

    // このホームページのURL（最後の / なし）
    'site_url' => 'https://ikka-hair.rowtech.jp',

    // Google Search Console の所有者の確認（HTMLタグの content の値）
    'google_site_verification' => 'JPWh3ejfXUyCWKdFtyR84BAu2DnxjutJv5GJk30wWkE',

    // 検索結果に出るタイトル・説明文
    'seo_title' => 'IKKA（イッカ）｜大分市大在の美容室・一対一のプライベートサロン',
    'seo_description' => '大分市大在（政所）の美容室IKKA（イッカ）。女性オーナーが一人で担当する、自宅兼店舗のマンツーマンサロンです。JR大在駅から車で約5分、駐車場あり。営業カレンダー・ご予約はこちら。',

    // トップの紹介文（改行はそのまま出ます）
    // 「、」「。」と「/」のところでだけ折り返します（「/」は画面には出ません）。スマホで言葉の途中で切れないようにするため
    'lead' => "大在の政所で、女性一人でやっている、プライベートサロンです。\n髪のこと、/今自分が気になっていることを/記録していくことで、/皆さんの気になっている情報を/少しでも得られ、/お客様とつながるための/サイトにしていきたいです。",

    // プロフィール（オーナーのごあいさつ）。段落ごとに1つ
    'profile_title' => 'IKKAのこと',
    'profile' => [
        'IKKAの工藤 知子といいます。',
        '大分市大在の住宅街の中にある自宅兼店舗で、地元・大阪の美容学校を卒業し、現在は子育てをしながら、一人で美容師をしています。',
        '時間やお休みはこちらの都合主体で申し訳ないのですが、子どもの成長と共に、お店も変化していけたらと思っています。',
        'ナチュラルだけど繊細なこだわりがあって、その人の魅力に広がりが出るような、かつ、おうちでも再現できて、毎日に潤いが出るようにと思っています。',
        'IKKAでずっと、安心して髪を任せられるよう努力していきますので、どうぞよろしくお願いいたします。',
    ],

    // ご予約についてのお願い（予約ボタンの近くに出ます）
    'booking_note' => "WEBからのご予約は、ご来店歴のあるお客様を優先してご案内しています。\nWEBがいっぱいでお急ぎの場合は、LINEかお電話で直接お問い合わせください。\nLINEは返信が遅れることがあります。お急ぎの場合はお電話でどうぞ。",

    // このフォルダの images/ に置いた写真（前のホームページ localinfo のもの）。ファイルがなければ ReCarte の写真・ロゴを使う
    'hero_image' => 'images/hero.jpg',   // トップの左の大きい写真（店内のいす）
    'logo_image' => 'images/logo.jpg',   // ロゴ
    'owner_image' => 'images/owner.jpg', // 「IKKAのこと」に出すオーナーの写真（ファイルがなければ出さない）
    'owner_image_alt' => 'IKKAのオーナー 工藤 知子',
    'slide_seconds' => 5,                // トップの写真が切り替わる間隔（秒）

    // 地図のピンの位置（緯度・経度）。住所だけだと「大在支所」に立ってしまうため、Googleマップの IKKA の位置を使う
    'map_lat' => 33.2348779,
    'map_lng' => 131.7169505,

    // ReCarte が読めないときの予備（ふだんは ReCarte の値を使います）
    'fallback' => [
        'name' => 'IKKA',
        'name_kana' => 'イッカ',
        'postal_code' => '870-0268',
        'address' => '大分県大分市大在 政所3152番地1',
        'phone' => '097-594-2860',
        'instagram_url' => 'https://www.instagram.com/ikka.hair/',
        'line_url' => 'https://line.me/R/ti/p/%40mfj6727s',
        'booking_url' => 'https://recarte.rowtech.jp/r/ikka-madokoro',
        'access_note' => 'JR日豊本線「大在駅」から車で約5分（徒歩約20分）。',
    ],

    // ReCarte から読んだ内容を覚えておく時間（秒）
    'cache_seconds' => 600,
];
