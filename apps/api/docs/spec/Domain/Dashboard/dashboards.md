# ダッシュボード機能 仕様

> ステータス: ドラフト（壁打ちで合意した範囲を文書化）
> 最終更新: 2026-06-09

CustomTable をソースに、複数のウィジェットを並置してデータを可視化する「ダッシュボード」機能の仕様。

---

## 1. 目的・スコープ

- 既存の CustomTable（列＝text/number/boolean/date/select、行＝セル値）をデータソースとして、集計・絞り込み・可視化を行うダッシュボードを提供する。
- ダッシュボードは複数のウィジェットを持ち、各ウィジェットが「どのテーブルを・どう絞り・どう集計し・どう見せるか」を定義する。
- 公開範囲を柔軟に制御（private 〜 完全 public）し、BI ツールのように owner のデータを閲覧者へ公開できる。

### スコープ外（将来拡張）
- 複数テーブルの **union / join**（v1 は 1 widget = 1 テーブル）
- 集計結果の **キャッシュ / スナップショット**（v1 は毎回ライブ計算）

---

## 2. ドメインモデル / 用語

```
Dashboard（dashboard_uuid, 名前, 説明, visibility, share_token, members）
  └─ Widget（widget_uuid, タイトル, 表示種別, レイアウト位置）× N
        ├─ ソース: CustomTable 1個
        ├─ フィルタ: 行を条件で絞る（複数条件 AND）
        ├─ 集計: group by 列 + メトリクス（count/sum/avg/min/max）
        └─ 並び替え + 上限: 指定列で sort + limit N
```

- **Dashboard** … ウィジェットの集合。公開範囲とメンバーを持つ。
- **Widget** … 1 つのテーブルに対する可視化単位。
- **フィルタ** … 行の絞り込み条件。既存 `SearchCondition` VO 群（contains/equals/between/日付/select…）を流用。「特定カラム=値」「特定文字列を含む」はすべてここで表現。
- **集計** … group by 列 + メトリクス。KPI/棒/円/折れ線で使用。table/list は集計なし（生データ）。
- **並び替え + 上限（top N）** … 絞った/集計した結果の sort + limit。「上位3つ」はここ。

---

## 3. 権限・公開モデル

### 3.1 公開範囲（visibility, master table）
| code | 説明 | 認証 |
|---|---|---|
| `private` | owner のみ | 要 |
| `restricted` | 限定共有（members）に限定 | 要 |
| `internal` | ログイン済み全ユーザーが閲覧可 | 要 |
| `unlisted` | 公開リンク(share_token)を知る人が閲覧可 | 不要 |
| `public` | 完全公開（検索エンジン等からも到達可） | 不要 |

### 3.2 共有メンバー
- `restricted` 時、`owner` / `editor` / `viewer` で共有（CustomTable の member 機構を踏襲、master table `dashboard_member_roles`）。
- owner = 管理（削除・visibility 変更・member 管理）。editor = widget 編集。viewer = 閲覧のみ。

### 3.3 データ信頼境界（重要）
- **owner 権限で計算して公開（BI 型）**。ダッシュボードは常に **owner のテーブルアクセス権**で集計し、結果を閲覧者へ見せる。閲覧者は元テーブルへの権限不要。
- **帰結①**: widget が参照できるのは **owner がアクセス可能なテーブルのみ**（widget 作成/更新時に検証）。
- **帰結②**: `unlisted` / `public` 用に推測困難な `share_token` と、**未認証 read 専用エンドポイント**を用意する。
- **注意（owner 責務）**: owner が public 公開した場合、元テーブルにアクセス権のない第三者にも集計結果が見える。何を公開するかは owner（widget 選択）の責任。

---

## 4. ウィジェット仕様

| 要素 | 内容 | 必須 |
|---|---|---|
| source table | CustomTable 1個（owner がアクセス可能なもの） | ✓ |
| 表示種別 | `kpi` / `table` / `list` / `bar` / `line` / `pie` …（master table・拡張可） | ✓ |
| フィルタ | 0..N 条件（AND）。対象列 + operator + 値。`SearchCondition` 流用 | 任意 |
| 集計メトリクス | `count`/`sum`/`avg`/`min`/`max`（master table）。sum/avg/min/max は対象 number 列が必要 | 表示種別による |
| group by 列 | 棒/円/折れ線で使用（カテゴリ軸） | 表示種別による |
| 並び替え | 指定列 + asc/desc | 任意 |
| 上限 N | limit | 任意 |
| レイアウト | position（順序）または grid（x,y,w,h） | ✓ |

### 表示種別ごとの利用要素（目安）
- **kpi**: メトリクス（単一値）。group by なし。
- **table / list**: 生データ行（フィルタ + 並び替え + 上限）。集計なし。
- **bar / pie**: group by 列 + メトリクス。
- **line**: group by 列（多くは date）+ メトリクス（時系列）。

---

## 5. フィルタ

- **widget 単位フィルタ**: 各ウィジェット固有（v1 で実装）。
- **ダッシュボード共通フィルタ**: 全ウィジェットに適用（例: 期間絞り込み）。
  - 設計メモ: widget ごとにソーステーブルが異なるため、共通フィルタは「コントロール（例: 日付レンジ）」を定義し、各 widget が**自分のどの列に束ねるか（binding）**を持つ方式とする。実装は v1.3（後述）。

---

## 6. データ計算

- **毎回ライブ計算**（v1）。閲覧のたびに最新データを集計。
- 集計は **Infrastructure 層**で実行: `custom_rows` × 型別値テーブル（`custom_number_values` 等）を join し、group by / 集計関数 / sort / limit を適用。
- owner の `CustomTableUserId` をアクセス境界として使用（owner がメンバーであるテーブルのみ）。
- Domain/Application は集計結果を `WidgetResultEntity`（列定義 + 行 or 単一値 + メタ）で受け取る。Eloquent を露出しない。

---

## 7. アーキテクチャ配置（既存規約準拠）

- `app/Domain/Dashboards`, `app/Application/Dashboards`, `app/Infrastructure/Dashboards`, `app/Http/{Actions,Requests,Responders,Resources}/Dashboards`
- deptrac に `DashboardsDomain` layer を追加（共通 Domain → feature Domain への逆依存禁止、Application/Infrastructure/Http が依存可）。
- 公開識別子は `dashboard_uuid` / `widget_uuid`、内部は integer id。
- Enum 相当（visibility / member_role / widget_type / metric / filter_operator）はすべて **master table**。
- 集計・公開は Application UseCase（`__invoke` のみ）→ Port → Infrastructure。transaction は `TransactionManager`。

### 主な Domain 要素（案）
- Entity: `DashboardEntity` / `DashboardOverviewEntity`（一覧用）/ `WidgetEntity` / `WidgetResultEntity` / `DashboardMemberEntity`
- VO: `DashboardUuid` / `WidgetUuid` / `DashboardVisibility` / `WidgetTypeCode` / `WidgetMetricCode` / `ShareToken` / `DashboardMemberRole` / `DashboardMemberUserUuid`、フィルタは既存 `SearchCondition` 系を流用

---

## 8. DB テーブル設計（案）

### master
- `dashboard_visibilities` (id, code, name, description) — private/restricted/internal/unlisted/public
- `dashboard_member_roles` (id, code, name, description) — owner/editor/viewer
- `widget_types` (id, code, name, description) — kpi/table/list/bar/line/pie
- `widget_metrics` (id, code, name, description) — count/sum/avg/min/max
- `filter_operators` (id, code, name, description) — equals/contains/between/before/after/in/is_empty…
- `sort_directions` (id, code, name) — asc/desc（または既存 `SortDirection` 流用）

### entity
- `dashboards` (id, dashboard_uuid[uniq], visibility_id[FK], share_token[null,uniq], timestamps, soft_deletes)
- `dashboard_details` (id, dashboard_id[FK], name, description) — CustomTable の detail パターン踏襲
- `dashboard_members` (id, dashboard_id[FK], user_id[FK], role_id[FK→dashboard_member_roles])
- `widgets` (id, widget_uuid[uniq], dashboard_id[FK], table_id[FK→custom_tables], widget_type_id[FK], title,
  metric_id[FK,null], group_by_column_id[FK→custom_columns,null], value_column_id[FK→custom_columns,null],
  sort_column_id[FK→custom_columns,null], sort_direction_id[FK,null], limit_count[null], position[int], timestamps)
- `widget_filters` (id, widget_id[FK], column_id[FK→custom_columns], operator_id[FK→filter_operators],
  value_text[null], value_number[null], value_number_to[null], value_date[null], value_date_to[null], timestamps)
- `widget_filter_options` (id, widget_filter_id[FK], option_id[FK→custom_column_options]) — select IN 用
- （v1.3）`dashboard_filters` + `dashboard_filter_bindings` (widget_id, dashboard_filter_id, column_id)

> migration は 1 file 1 `Schema::create`。master 投入は Seeder。

---

## 9. API エンドポイント（案）

### 認証あり
- `GET /api/dashboards` — 一覧（overview: name/visibility/role/owner/widget_count/updated_at）
- `POST /api/dashboards`
- `GET /api/dashboards/{dashboard_uuid}`
- `PATCH /api/dashboards/{dashboard_uuid}` — name/description/visibility
- `DELETE /api/dashboards/{dashboard_uuid}`
- `GET|POST|PATCH /api/dashboards/{dashboard_uuid}/members`、`DELETE .../members/{user_uuid}`
- `GET|POST /api/dashboards/{dashboard_uuid}/widgets`、`GET|PATCH|DELETE .../widgets/{widget_uuid}`
- `GET /api/dashboards/{dashboard_uuid}/data` — 全 widget の集計結果（ライブ計算）
- `GET /api/dashboards/{dashboard_uuid}/widgets/{widget_uuid}/data` — 単一 widget の集計結果
- master: `GET /api/dashboard-widget-types` / `/api/dashboard-metrics` / `/api/dashboard-visibilities` / `/api/filter-operators`

### 未認証（unlisted / public 用）
- `GET /api/public/dashboards/{share_token}` — 公開ダッシュボード定義
- `GET /api/public/dashboards/{share_token}/data` — 公開ダッシュボードの集計結果（owner 権限で計算）

> 公開エンドポイントは auth middleware を通さず、visibility（unlisted/public）と share_token で都度認可。

---

## 10. マイルストーン（実装順 案）

- **v1.0**: Dashboard CRUD + members + visibility(private/restricted) + widgets（source/フィルタ/集計/sort-limit、表示種別=kpi・table・list）+ ライブ計算（認証あり）
- **v1.1**: 表示種別 bar / line / pie（group by 集計）
- **v1.2**: visibility internal / unlisted / public + share_token + 未認証 public read エンドポイント
- **v1.3**: ダッシュボード共通フィルタ（binding 方式）
- **将来**: union / join、集計キャッシュ、より多様な可視化

---

## 11. 未決・要検討
- レイアウトの粒度（順序のみ か grid x/y/w/h か）
- `line` の時系列粒度（日/週/月のバケット）をどう持つか
- public/unlisted の rate limit・キャッシュ（負荷対策）
- 集計の N+1 / 大規模テーブルでのパフォーマンス指標
- owner が居なくなった（退会）ダッシュボードの扱い
