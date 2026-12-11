# 実行計画の確認（医師の「担当の予約」一覧）

医師が開く「担当の予約」は、枠と予約が増えるほど重くなりやすい画面です。
実装後に `EXPLAIN ANALYZE` で実行計画を確認し、クエリを書き換えました。

## 条件

- MySQL 8.4（このリポジトリの Docker 環境）
- 負荷確認用に投入したダミーデータ: 医師50名、枠 約10万件（医師1名あたり2,000枠、30分刻み）、予約 約6.7万件
- 対象: 医師1名の、本日以降のキャンセル以外の予約（該当 594 件）
- 投入用 SQL はこのファイルの末尾。デモ環境は再起動で初期データに戻ります

## 変更前: whereHas（EXISTS）で絞り込み

```php
Reservation::query()
    ->whereHas('timeSlot', fn ($q) => $q->where('doctor_id', $doctor->id))
    ->whereHas('timeSlot', fn ($q) => $q->where('starts_at', '>=', today()))
    ->where('status', '!=', 'cancelled')
```

```
-> Nested loop inner join  (cost=1266 rows=936) (actual time=1.56..6 rows=594 loops=1)
    -> Nested loop inner join  (cost=902 rows=1000) (actual time=1.55..3.46 rows=1040 loops=1)
        -> Covering index lookup on time_slots using time_slots_doctor_id_starts_at_unique (doctor_id=29)  (cost=202 rows=2000) (actual time=0.0345..0.392 rows=2000 loops=1)
        -> Filter: (time_slots.starts_at >= TIMESTAMP'2026-12-11 00:00:00')  (cost=0.25 rows=0.5) (actual time=0.00139..0.00143 rows=0.52 loops=2000)
            -> Single-row index lookup on time_slots using PRIMARY (id=time_slots.id)  (cost=0.25 rows=1) (actual time=0.00116..0.00118 rows=1 loops=2000)
    -> Filter: (reservations.`status` <> 'cancelled')  (cost=0.26 rows=0.936) (actual time=0.00206..0.0023 rows=0.571 loops=1040)
        -> Index lookup on reservations using reservations_time_slot_id_foreign (time_slot_id=time_slots.id)  (cost=0.26 rows=1.04) (actual time=0.00187..0.0021 rows=0.666 loops=1040)
-> Select #2 (subquery in projection; dependent)
    -> Limit: 1 row(s)  (cost=0.35 rows=1) (actual time=855e-6..855e-6 rows=0 loops=594)
        -> Single-row covering index lookup on questionnaires using questionnaires_reservation_id_unique (reservation_id=reservations.id)  (cost=0.35 rows=1) (actual time=750e-6..750e-6 rows=0 loops=594)
```

MySQL が EXISTS を結合に書き換えてはいますが、医師の枠 2,000 件をすべて読み、
そのたびに主キーで枠を引き直して `starts_at` を確認しています（loops=2000）。並べ替えは PHP 側で行っていました。

## 変更後: JOIN で絞り込み、DB で並べ替え

```php
Reservation::query()
    ->select('reservations.*')
    ->join('time_slots', 'time_slots.id', '=', 'reservations.time_slot_id')
    ->where('time_slots.doctor_id', $doctor->id)
    ->where('time_slots.starts_at', '>=', today())
    ->where('reservations.status', '!=', 'cancelled')
    ->orderBy('time_slots.starts_at')
```

（`app/Models/Reservation.php` の `forDoctorFrom` スコープ）

```
-> Nested loop inner join  (cost=588 rows=974) (actual time=0.0415..2.81 rows=594 loops=1)
    -> Filter: ((time_slots.doctor_id = 29) and (time_slots.starts_at >= TIMESTAMP'2026-12-11 00:00:00'))  (cost=209 rows=1040) (actual time=0.0315..0.389 rows=1040 loops=1)
        -> Covering index range scan on time_slots using time_slots_doctor_id_starts_at_unique over (doctor_id = 29 AND '2026-12-11 00:00:00' <= starts_at)  (cost=209 rows=1040) (actual time=0.0301..0.246 rows=1040 loops=1)
    -> Filter: (reservations.`status` <> 'cancelled')  (cost=0.26 rows=0.936) (actual time=0.00198..0.00219 rows=0.571 loops=1040)
        -> Index lookup on reservations using reservations_time_slot_id_foreign (time_slot_id=time_slots.id)  (cost=0.26 rows=1.04) (actual time=0.0018..0.002 rows=0.666 loops=1040)
-> Select #2 (subquery in projection; dependent)
    -> Limit: 1 row(s)  (cost=0.35 rows=1) (actual time=865e-6..865e-6 rows=0 loops=594)
        -> Single-row covering index lookup on questionnaires using questionnaires_reservation_id_unique (reservation_id=reservations.id)  (cost=0.35 rows=1) (actual time=759e-6..759e-6 rows=0 loops=594)
```

`time_slots (doctor_id, starts_at)` の UNIQUE 索引を範囲で使い、本日以降の 1,040 件だけを読むようになりました。
索引の順に読むため、`ORDER BY starts_at` の並べ替え処理（filesort）も発生していません。

## 結果

|        | 読んだ枠の件数                          | 実行時間（actual time） |
| ------ | --------------------------------------- | ----------------------- |
| 変更前 | 2,000 件 ＋ 主キーでの引き直し 2,000 回 | 約 6.0 ms               |
| 変更後 | 1,040 件                                | 約 2.8 ms               |

この規模では差は数ミリ秒ですが、変更前は「医師の過去の枠」の件数に比例して遅くなり、変更後は「本日以降の枠」の件数だけで決まります。
運用が長くなるほど差が開く種類の改善です。
なお時間は手元の Docker 環境で3回実行したうちの最後の値で、環境によって変わります。

## 負荷確認用データの投入 SQL

```sql
SET SESSION cte_max_recursion_depth = 10000;
INSERT INTO users (name, email, password, role, created_at, updated_at)
WITH RECURSIVE n AS (SELECT 1 AS i UNION ALL SELECT i + 1 FROM n WHERE i < 50)
SELECT CONCAT('load doctor ', i), CONCAT('load-doctor-', i, '@example.com'), 'x', 'doctor', NOW(), NOW() FROM n;
INSERT INTO users (name, email, password, role, created_at, updated_at) VALUES ('load patient', 'load-patient@example.com', 'x', 'patient', NOW(), NOW());
INSERT INTO time_slots (doctor_id, starts_at, ends_at, created_at, updated_at)
WITH RECURSIVE n AS (SELECT 0 AS i UNION ALL SELECT i + 1 FROM n WHERE i < 1999)
SELECT u.id, CURDATE() - INTERVAL 20 DAY + INTERVAL (n.i * 30) MINUTE, CURDATE() - INTERVAL 20 DAY + INTERVAL (n.i * 30 + 30) MINUTE, NOW(), NOW()
FROM users u CROSS JOIN n WHERE u.email LIKE 'load-doctor-%';
INSERT INTO reservations (time_slot_id, patient_id, status, created_at, updated_at)
SELECT s.id, (SELECT id FROM users WHERE email = 'load-patient@example.com'), IF(MOD(s.id, 7) = 0, 'cancelled', 'booked'), NOW(), NOW()
FROM time_slots s JOIN users u ON u.id = s.doctor_id WHERE u.email LIKE 'load-doctor-%' AND MOD(s.id, 3) <> 0;
ANALYZE TABLE users, time_slots, reservations, questionnaires;
SELECT (SELECT COUNT(*) FROM time_slots) AS slots, (SELECT COUNT(*) FROM reservations) AS reservations;
```
