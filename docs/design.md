# 設計メモ（画面・API・DB）

オンラインクリニックの「予約 → 問診 → 医師側の確認」を想定した小規模デモの設計です。
実装に入る前に画面・API・DB の変更点を1か所にまとめて合意する、という進め方をこのファイルで示しています。

## 1. 役割

| 役割 | できること |
|---|---|
| 患者（patient） | 空き枠の確認と予約、自分の予約の取消（開始前まで）、自分の予約への問診の入力・修正（開始前まで） |
| 医師（doctor） | 自分が担当する予約の一覧、予約の詳細と問診の閲覧（閲覧は記録される）、「診察済み」への変更 |

役割は `users.role` で持ち、誰が何をできるかの判断は Policy にまとめます。新規登録は患者になり、役割は一括代入の対象にしていません。

## 2. DB

### ER 図

```mermaid
erDiagram
    users ||--o{ time_slots : "医師として持つ枠"
    users ||--o{ reservations : "患者として持つ予約"
    time_slots ||--o{ reservations : "予約（有効なものは1件まで）"
    reservations ||--o| questionnaires : "問診"
    users ||--o{ access_logs : "操作した人"

    users {
        bigint id PK
        string name
        string email UK
        string role "patient / doctor"
    }
    time_slots {
        bigint id PK
        bigint doctor_id FK
        datetime starts_at
        datetime ends_at
    }
    reservations {
        bigint id PK
        bigint time_slot_id FK
        bigint patient_id FK
        string status "booked / cancelled / completed"
        timestamp cancelled_at
        timestamp completed_at
        bigint active_time_slot_id UK "生成列"
    }
    questionnaires {
        bigint id PK
        bigint reservation_id FK,UK
        text chief_complaint "暗号化"
        string symptom_onset
        text allergies "暗号化"
        text current_medications "暗号化"
        boolean is_pregnant
        timestamp submitted_at
    }
    access_logs {
        bigint id PK
        bigint actor_id FK
        string action
        string subject_type
        bigint subject_id
        string ip_address
        timestamp created_at
    }
```

### テーブルと設計の意図

| テーブル | 制約・索引 | 意図 |
|---|---|---|
| users | `role` は文字列＋PHP の Enum | MySQL の ENUM 型は値を増やすとテーブルの再構築が必要になるため使わない |
| time_slots | UNIQUE(doctor_id, starts_at)、INDEX(starts_at) | 同じ医師の同じ時刻の枠を二重に作らない。UNIQUE の索引は医師別の日時順一覧にも使える |
| reservations | UNIQUE(active_time_slot_id)、INDEX(patient_id, status) | 二重予約の防止（下記） |
| questionnaires | UNIQUE(reservation_id) | 1予約に問診1件。自由記述は暗号化して保存（下記） |
| access_logs | INDEX(subject_type, subject_id)、INDEX(actor_id, created_at) | 追記のみ。内容は残さず ID と操作だけを残す |

外部キーはすべて `RESTRICT`（親を消しても予約や問診を連鎖削除しない）にしています。医療に関わるデータを意図せず消さないためです。

### 二重予約の防止

1つの枠に有効な予約（キャンセル以外）は1件までです。これを2段階で守ります。

1. アプリ側: 予約処理の中でトランザクションを張り、枠の行をロック（`SELECT ... FOR UPDATE`）してから空きを確認する
2. DB 側: `reservations` に次の生成列を持たせ、UNIQUE 制約を張る

```sql
active_time_slot_id BIGINT UNSIGNED
  GENERATED ALWAYS AS (CASE WHEN status = 'cancelled' THEN NULL ELSE time_slot_id END) STORED,
UNIQUE (active_time_slot_id)
```

キャンセルされた予約では NULL になり、UNIQUE 制約は NULL の重複を許すので、同じ枠を取り直せます。
アプリ側のチェックをすり抜ける同時実行があっても、DB が2件目を拒否します（`tests/Feature/Domain/ReservationSlotConstraintTest.php`）。
なお MySQL では、生成列の元になる列の外部キーに CASCADE / SET NULL を指定できません。ここでは RESTRICT なので問題ありません。

### 問診の保存

- 自由記述の3項目（主訴・アレルギー・服薬中の薬）は Laravel の `encrypted` キャストで、保存時に暗号化します（鍵は `APP_KEY`）。暗号文は平文より長いので TEXT 型です
- 暗号化した列は検索や並べ替えに使えません。検索が必要になった場合は、用途に合わせてハッシュ列などを別に設計します
- モデルの `toArray()` / JSON には含めない設定（Hidden）にしています。画面には必要な項目だけを明示的に渡します

### 日時

アプリのタイムゾーンは `Asia/Tokyo` です。DB の日時も日本時間で保存します。

## 3. 画面と API

（予約・問診・医師側の各機能の実装に合わせて追記）
