# オンラインクリニック 予約・問診デモ（Laravel + React）

[![tests](https://github.com/smartphone-pro/online-clinic-laravel-demo/actions/workflows/tests.yml/badge.svg)](https://github.com/smartphone-pro/online-clinic-laravel-demo/actions/workflows/tests.yml)

オンラインクリニックの「予約 → 問診 → 医師側の確認」を想定した、Laravel の小規模デモです。
患者と医師の2つの役割で、画面からひと通り操作できます。

> これは本番の医療情報システムの要件を満たすものではなく、設計の考え方を示すための小規模デモです。
> 登場する氏名・メールアドレス・問診の内容はすべてダミーです。

## 5分で見るところ

| 見たいもの                                     | 場所                                                                     |
| ---------------------------------------------- | ------------------------------------------------------------------------ |
| 画面・API・DB を1枚にまとめた設計              | [docs/design.md](docs/design.md)                                         |
| 画面の様子                                     | 下の「画面」                                                             |
| 二重予約を DB でも防ぐ仕組み                   | [docs/design.md の「二重予約の防止」](docs/design.md#二重予約の防止)     |
| 実行計画を見てクエリを直した記録               | [docs/explain.md](docs/explain.md)                                       |
| 業務ルール（予約・取消・問診・診察済み）       | [app/Actions/](app/Actions)                                              |
| 誰が何を触れるか（権限）                       | [app/Policies/ReservationPolicy.php](app/Policies/ReservationPolicy.php) |
| テスト（権限の一覧、ログに個人情報が出ないか） | [tests/Feature/Security/](tests/Feature/Security)                        |

## できること

| 役割 | 操作                                                                                                                             |
| ---- | -------------------------------------------------------------------------------------------------------------------------------- |
| 患者 | 空き枠を見て予約する / 自分の予約の一覧 / 開始前の予約の取り消し / 診察前の問診の入力・修正                                      |
| 医師 | 自分が担当する予約の一覧（問診の有無つき）/ 予約の詳細と問診の閲覧（閲覧は記録される）/ 開始時刻を過ぎた予約を「診察済み」にする |

決済・在庫・ビデオ通話・通知メール・管理画面は対象外です（「次のステップ」を参照）。

## 画面

| 患者: 予約一覧                                               | 患者: 予約する（空き枠）                                         |
| ------------------------------------------------------------ | ---------------------------------------------------------------- |
| ![予約一覧](docs/screenshots/01-patient-reservations.png)    | ![空き枠](docs/screenshots/02-slots.png)                         |
| **患者: 同じ時間帯の予約はできない**                         | **患者: 問診**                                                   |
| ![同じ時間帯の予約](docs/screenshots/03-same-time-error.png) | ![問診](docs/screenshots/04-questionnaire.png)                   |
| **医師: 担当の予約**                                         | **医師: 予約の詳細と問診**                                       |
| ![担当の予約](docs/screenshots/05-doctor-reservations.png)   | ![予約の詳細](docs/screenshots/06-doctor-reservation-detail.png) |

## 起動のしかた

必要なものは Docker（Docker Compose）だけです。PHP や Node.js をホストに入れる必要はありません。

```bash
docker compose up -d --build
```

http://localhost:8000 を開きます（ポート 8000 が使用中なら `APP_PORT=8010 docker compose up -d --build` のように変更できます）。
初回のビルドは依存パッケージの取得があるため、環境によって数分〜10分ほどかかります。起動のたびにデモデータで初期化されるので、何度でも同じ状態から試せます。

### デモ用アカウント

パスワードはすべて `password` です。

| 役割 | 名前                 | メールアドレス       |
| ---- | -------------------- | -------------------- |
| 患者 | デモ患者 1           | patient1@example.com |
| 患者 | デモ患者 2           | patient2@example.com |
| 医師 | デモ医師 A（内科）   | doctor1@example.com  |
| 医師 | デモ医師 B（皮膚科） | doctor2@example.com  |

### 試す順番の例

1. `patient1@example.com` でログインし、「予約する」から空き枠を選んで予約する
2. 自分の予約と同じ時間帯を選ぶと予約できないことを確認する（例: 翌日のデモ医師 B の 10:00。同じ時刻にデモ医師 A の予約が入っています）
3. 予約一覧から「問診を入力」を開き、空のまま送信して入力チェックを確認してから、入力して送信する
4. ログアウトして `doctor1@example.com` でログインし、「担当の予約」から予約を開いて問診を確認する
5. 本日の予約（起動した時刻の1時間前に始まった、開始済みの予約）を開き、「診察済みにする」を押す

### テストと静的解析

```bash
docker compose exec app php artisan test
```

```bash
docker compose exec app composer ci:check
```

`ci:check` は GitHub Actions と同じ内容で、フロントエンドの書式・Lint、TypeScript の型チェック、Pint、Larastan（level 7）、テストを順に実行します。
テストはアプリと同じ MySQL 8.4 で動かします（デモ用とは別の `testing` データベースを使うので、デモデータは消えません）。

## 構成

| 項目           | 内容                                                                                           |
| -------------- | ---------------------------------------------------------------------------------------------- |
| バックエンド   | PHP 8.4 / Laravel 13 / Fortify（ログイン）                                                     |
| フロントエンド | React 19 / TypeScript / Inertia.js 3 / Tailwind CSS 4（Laravel 公式の React スターターキット） |
| DB             | MySQL 8.4                                                                                      |
| 実行環境       | Docker Compose（app と mysql の2コンテナ）                                                     |
| 品質           | PHPUnit / Larastan level 7 / Pint / GitHub Actions                                             |

### 処理の置き場所

```
リクエスト
  → ルートのミドルウェア（患者用か医師用か）         routes/web.php, app/Http/Middleware/EnsureUserHasRole.php
  → FormRequest（入力の形式チェック）                app/Http/Requests/
  → Policy（そのデータを触ってよいか。他人のものは 404） app/Policies/ReservationPolicy.php
  → Action（業務ルールと更新。トランザクションとロック） app/Actions/
  → Inertia で React の画面へ                         resources/js/pages/
```

コントローラーは受け渡しだけにして、業務ルールは Action に、権限は Policy に集めています。
今回は画面を Inertia で作っていますが、同じ Action・FormRequest・Policy を JSON API のコントローラーからも呼べるので、既存の SPA やモバイルアプリ向けの API に載せ替える場合も業務ルールを書き直さずに済みます。

## 設計で気をつけたこと

### 二重予約を2段階で防ぐ

- 予約処理の中で枠の行をロック（`SELECT ... FOR UPDATE`）してから空きを確認します。同じ患者の処理も直列化し、別の医師の同じ時刻を同時に取ることも防ぎます
- それでもすり抜けた場合に備えて、DB 側に「キャンセル以外なら枠 ID、キャンセルなら NULL」になる生成列を作り、UNIQUE 制約を張っています。キャンセルした枠は取り直せます

詳しくは [docs/design.md](docs/design.md#二重予約の防止) にあります。

### 問診（個人の医療情報）の扱い

- 自由記述（症状・アレルギー・服用中の薬）は保存時に暗号化します（Laravel の `encrypted` キャスト）
- アプリのログには ID と操作名だけを書き、氏名や症状は書きません。入力エラーで画面に戻すときも、問診の自由記述はセッションに残しません
- 予約から問診の送信、医師の閲覧、診察済みまでを通して実行し、ログに問診の内容や氏名が一度も出ないことをテストで確認しています（[PersonalDataInLogsTest](tests/Feature/Security/PersonalDataInLogsTest.php)）
- 医師が問診を開いた記録と「診察済み」にした記録を `access_logs` に残します。記録はアプリから更新・削除できません
- 他人の予約・問診は 404 を返し、ID を推測されても存在がわからないようにしています

### 権限をテストで一覧にする

全画面・全操作について「未ログインならログイン画面へ」「役割が違えば 403」「他人のデータなら 404」を、1つのテストで一覧として確認しています（[AuthorizationMatrixTest](tests/Feature/Security/AuthorizationMatrixTest.php)）。画面やルートを追加したときは、ここに1行足せば同じ確認が走ります。

### 実行計画を見てクエリを直す

医師の「担当の予約」一覧は、枠と予約が増えるほど重くなりやすい画面です。約10万枠のダミーデータを入れて `EXPLAIN ANALYZE` を取り、`(doctor_id, starts_at)` の索引を範囲で使える書き方に変えました。比較は [docs/explain.md](docs/explain.md) にあります。

## 自作部分

最初のコミットは Laravel 公式 React スターターキットを生成したままの状態です。2つ目以降のコミットがこのデモのために書いた部分で、実行環境 → ドメイン → 予約 → 問診 → 医師側 → 品質 → 文書の順に、機能ごとにコミットを分けています。

| 種類             | 主なファイル                                                                                       |
| ---------------- | -------------------------------------------------------------------------------------------------- |
| 設計             | `docs/design.md`, `docs/explain.md`                                                                |
| DB               | `database/migrations/2026_12_11_*`, `database/seeders/DemoSeeder.php`, `database/factories/`       |
| ドメイン         | `app/Models/`（TimeSlot, Reservation, Questionnaire, AccessLog）, `app/Enums/`                     |
| 業務ルール・権限 | `app/Actions/`, `app/Policies/`, `app/Http/Requests/`, `app/Http/Middleware/EnsureUserHasRole.php` |
| 画面             | `app/Http/Controllers/`, `resources/js/pages/{slots,reservations,questionnaire,doctor}/`           |
| テスト           | `tests/Feature/{Reservations,Questionnaires,Doctor,Domain,Security}/`                              |
| 実行環境・CI     | `docker/`, `compose.yaml`, `.github/workflows/tests.yml`                                           |

テストは全部で106件あり、そのうち67件がこのデモで追加・変更したもの、残りはスターターキット由来（ログイン・設定画面など）です。

## 次のステップ（今回は作っていないもの）

- 決済: 予約確定時の事前決済や、診察後の請求。決済サービスの Webhook を受けて予約の状態を進める形を想定しています
- 在庫: 処方薬や物販の在庫引当。予約と同じく、行ロックと DB 制約の2段階で数量の整合を守ります
- 通知: 予約確定・前日リマインダーのメールや SMS（キューで非同期に送る）
- 本番運用に向けて: `APP_ENV=production`・`APP_DEBUG=false` での運用、監査ログの保管期間と閲覧手順、バックアップと暗号鍵（`APP_KEY`）の管理、医療情報システムのガイドラインに沿った運用設計

### 拡張例: Go のサービスと組み合わせる場合

たとえば予約リマインダーの送信を Go のワーカーに切り出す場合は、Laravel 側で予約の確定・取り消しをキュー（またはイベント用のテーブル）に書き出し、Go のワーカーがそれを読んで送信する形が考えられます。業務ルールは Laravel の Action に残したまま、送信のような量の多い処理だけを分けられます。今回のデモには Go のコードは含めていません。
