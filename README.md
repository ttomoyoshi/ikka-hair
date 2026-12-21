# IKKA ホームページ（ikka-hair.rowtech.jp）

大分市大在の美容室 IKKA のホームページ。PHP 1枚（index.php）＋ CSS。

## ReCarte から自動で出るもの

店名・住所・電話・営業時間・**営業カレンダー（今月と来月）**・定休日・アクセス・駐車場・お支払い・店内写真・ロゴ・LINEの友だち追加・予約ボタン。
ReCarte の管理画面（営業カレンダー・お店情報・LINE設定）で直せば、10分ほどでこのページにも出ます。

読み先：`https://recarte.rowtech.jp/api/public/v1/stores/ikka-madokoro/site`

## このフォルダで直すもの

| ファイル | 中身 |
|---|---|
| `config.php` | 検索のタイトル・説明文、トップの紹介文、「IKKAのこと」、ご予約のお願い、予備の値 |
| `assets/style.css` | 色・文字の大きさ・並び |
| `index.php` | ページの組み立て |

## ファイル

- `lib/recarte.php` … ReCarte から読む・写真を小さくする部品
- `cache/` … ReCarte から読んだ内容と、小さくした写真を置く場所（Gitには入れない）
- `.htaccess` … https への転送、設定ファイルを見せない
- `robots.txt` / `sitemap.xml` … 検索エンジン向け

## 更新のしかた

```
cd ~/Developer/ikka-hair
git add -A
git commit -m "変更の内容"
git push
```

```
ssh -p 2222 main.jp-1885dc81e0ae39cd@ssh.lolipop.jp
```

```
cd ~/web/ikka-hair
git pull
```

すぐに ReCarte の最新を出したいときは、サーバーで `rm -f cache/site.json` を実行してください。
