# 自由テーブル機能 仕様

## 概要

自由テーブル機能は、ログインユーザーが任意のテーブル、カラム、行を作成し、カラム型に応じた値の保存・表示・フィルタリングを行う機能である。

フロントエンドなど外部APIから参照される識別子には UUID を使用し、内部DB処理やリレーションでは bigint の id を使用する。

## 基本方針

- 現時点ではテーブルはログインユーザー専用とするが、所有者もメンバーとして扱う。
- 将来的にはテーブル共有機能を追加できる構造にする。
- 親テーブルには id、uuid などの同一性を中心に持たせる。
- テーブルの所有者・編集者・閲覧者などの権限は `custom_table_members` で管理する。
- 名称、説明、型、制約などの変更されやすい情報は詳細テーブルやマスタテーブルに分離する。
- ロール、カラム型、制約タイプのような Enum 的な値は、文字列カラムに直接保存せず、マスタテーブルとして管理する。
- 行データは `custom_rows` と型別 value テーブルに分離する。
- 1カラムに設定できる型は1つだけとする。
- 複数型を許容するカラムは Phase 1 では対応しない。
- 空セルに該当する value レコードは作成しない。

## テーブル構成

```text
custom_tables
custom_table_details
custom_table_members
custom_table_member_roles

custom_columns
custom_column_details
custom_column_types
custom_column_options
custom_column_constraints
custom_column_constraint_types

custom_rows
custom_text_values
custom_number_values
custom_boolean_values
custom_date_values
custom_select_values
```

## 実装フェーズ

### Phase 1

最小CRUDと型安全を実装する。

```text
- テーブル作成/一覧/詳細/更新/削除
- カラム作成/一覧/詳細/更新/削除
- 行作成/一覧/詳細/更新/削除
- text / number / boolean / date / select
- 1カラム1型
- 型優先のバリデーション
- 空セルは保存しない
- owner のみ操作可能
- フィルタ/ソートは未対応
```

### Phase 2

検索機能を実装する。

```text
- 型ごとのフィルタ
- 複数条件AND
- カラム指定ソート
- ページング
- POST /api/custom-tables/{table_uuid}/rows/search
```

### Phase 3

カラム制約を実装する。

```text
- min / max
- integer / decimal
- min_length / max_length
- contains / regex
- before / after
```

### Phase 4

共有機能を実装する。

```text
- editor / viewer
- owner移譲
- 共有解除
```

## テーブル

### custom_tables

テーブルの同一性を管理する。

```text
id bigint pk
table_uuid uuid unique
created_at timestamp
updated_at timestamp
deleted_at timestamp nullable
```

### custom_table_details

テーブル名や説明など、変更されやすい情報を管理する。

```text
id bigint pk
table_id bigint fk custom_tables.id unique
name string
description text nullable
created_at timestamp
updated_at timestamp
```

## テーブルメンバー

所有者、編集者、閲覧者などのテーブルに対する権限を管理する。

現時点ではログインユーザー専用のテーブルとして扱うが、テーブル作成時に必ず `owner` ロールのメンバーを作成する。

### custom_table_members

```text
id bigint pk
table_id bigint fk custom_tables.id
user_id bigint fk users.id
role_id bigint fk custom_table_member_roles.id
created_at timestamp
updated_at timestamp
```

同一テーブルに同一ユーザーが重複して参加しないようにする。

```text
unique(table_id, user_id)
index(table_id, role_id)
```

### custom_table_member_roles

テーブルメンバーのロールを管理するマスタテーブル。

```text
id bigint pk
code string unique
name string
description text nullable
created_at timestamp
updated_at timestamp
```

初期ロールは以下とする。

```text
owner
editor
viewer
```

ロールは `custom_table_members.role_id` で参照する。アプリケーション上では `code` を Domain の `TableMemberRole` のような VO または Enum 的なドメインオブジェクトに変換して扱う。

所有者も `custom_tables` には直接持たず、`custom_table_members` に `owner` ロールのレコードとして表現する。

テーブル作成時には、以下を同一トランザクション内で作成する。

```text
custom_tables: 1件
custom_table_details: 1件
custom_table_members: 作成ユーザーを owner として1件
```

owner に関するルールは以下とする。

```text
1. テーブル作成時、owner メンバーは必ず1件作成する。
2. owner メンバーが0件になる更新・削除は禁止する。
3. 当面は owner は1テーブルにつき1人とする。
```

`owner` を1テーブルにつき1人だけにする制約は、DB種別によって部分ユニーク制約の表現力が異なるため、Domain/Application 層で必ず検証する。DBでは最低限 `unique(table_id, user_id)` と `index(table_id, role_id)` を設定する。

## カラム

### custom_columns

カラムの同一性、所属テーブル、並び順、必須状態を管理する。

```text
id bigint pk
column_uuid uuid unique
table_id bigint fk custom_tables.id
sort_order unsigned integer
is_required boolean default false
created_at timestamp
updated_at timestamp
```

### custom_column_details

カラム名、型、デフォルト値を管理する。

```text
id bigint pk
column_id bigint fk custom_columns.id unique
column_type_id bigint fk custom_column_types.id
name string
default_value text nullable
created_at timestamp
updated_at timestamp
```

### custom_column_types

カラム型のマスタテーブル。

```text
id bigint pk
code string unique
name string
description text nullable
created_at timestamp
updated_at timestamp
```

初期カラム型は以下とする。

```text
text
number
boolean
date
select
```

DBでは `custom_column_types.code` で型を管理し、Domain層では `ColumnType` のような VO または Enum 的なドメインオブジェクトに変換して扱う。

## 選択肢

### custom_column_options

`select` 型の選択肢を管理する。

```text
id bigint pk
option_uuid uuid unique
column_id bigint fk custom_columns.id
label string
value string
sort_order unsigned integer
created_at timestamp
updated_at timestamp
```

## カラム制約

### custom_column_constraints

カラムに付与される制約を管理する。

```text
id bigint pk
constraint_uuid uuid unique
column_id bigint fk custom_columns.id
constraint_type_id bigint fk custom_column_constraint_types.id
parameters json nullable
created_at timestamp
updated_at timestamp
```

### custom_column_constraint_types

制約タイプのマスタテーブル。

```text
id bigint pk
code string unique
name string
description text nullable
created_at timestamp
updated_at timestamp
```

制約タイプの候補は以下とする。

```text
min
max
integer
decimal
min_length
max_length
contains
regex
before
after
in_options
```

制約例:

```json
{
  "code": "min",
  "parameters": {
    "value": 0
  }
}
```

```json
{
  "code": "contains",
  "parameters": {
    "text": "xxx"
  }
}
```

「0以上の整数」は `integer` と `min: 0` の組み合わせで表現する。

「文字列の一部に xxx を含む text 型」は、カラム型 `text` と `contains` 制約の組み合わせで表現する。

## 行

### custom_rows

行の同一性と所属テーブルを管理する。行そのものは値を持たず、値はカラム型に応じた value テーブルに保存する。

```text
id bigint pk
row_uuid uuid unique
table_id bigint fk custom_tables.id
created_at timestamp
updated_at timestamp
```

### custom_text_values

`text` 型カラムの値を管理する。

```text
id bigint pk
row_id bigint fk custom_rows.id
column_id bigint fk custom_columns.id
value text
created_at timestamp
updated_at timestamp
```

```text
unique(row_id, column_id)
index(row_id)
index(column_id)
```

### custom_number_values

`number` 型カラムの値を管理する。

```text
id bigint pk
row_id bigint fk custom_rows.id
column_id bigint fk custom_columns.id
value decimal(20, 6)
created_at timestamp
updated_at timestamp
```

```text
unique(row_id, column_id)
index(row_id)
index(column_id, value)
```

### custom_boolean_values

`boolean` 型カラムの値を管理する。

```text
id bigint pk
row_id bigint fk custom_rows.id
column_id bigint fk custom_columns.id
value boolean
created_at timestamp
updated_at timestamp
```

```text
unique(row_id, column_id)
index(row_id)
index(column_id, value)
```

### custom_date_values

`date` 型カラムの値を管理する。

```text
id bigint pk
row_id bigint fk custom_rows.id
column_id bigint fk custom_columns.id
value date
created_at timestamp
updated_at timestamp
```

```text
unique(row_id, column_id)
index(row_id)
index(column_id, value)
```

### custom_select_values

`select` 型カラムの値を管理する。

```text
id bigint pk
row_id bigint fk custom_rows.id
column_id bigint fk custom_columns.id
selected_option_id bigint fk custom_column_options.id
created_at timestamp
updated_at timestamp
```

```text
unique(row_id, column_id)
index(row_id)
index(column_id, selected_option_id)
```

## 空セルの扱い

空セルに該当する value レコードは作成しない。

例えば、5カラムあるテーブルで1行のうち2カラムだけ入力された場合、作成されるレコードは以下となる。

```text
custom_rows: 1件
value テーブル全体: 2件
```

空の3セル分の value レコードは作成しない。

空の判定は以下とする。

```text
row_id + column_id に該当する value レコードが存在しない
= 空セル
```

値ごとの扱いは以下とする。

```text
null: 空セルとして value レコードを作らない
"": text では空セルとして value レコードを作らない
0: number の有効値として custom_number_values を作る
false: boolean の有効値として custom_boolean_values を作る
```

## 値の保存・バリデーション

Phase 1 では型優先で値を検証する。カラム型と入力値が一致しない場合は 422 を返す。

```text
text:
- string のみ許可する
- null / "" は空セル扱いにする
- custom_text_values.value に保存する

number:
- int / float / numeric string を許可する
- 非数値は 422 とする
- decimal(20, 6) として custom_number_values.value に保存する

boolean:
- boolean のみ許可する
- "true" / "false" などの文字列は Phase 1 では未対応とする
- custom_boolean_values.value に保存する

date:
- YYYY-MM-DD のみ許可する
- 不正日付は 422 とする
- custom_date_values.value に保存する

select:
- option_uuid を受け取る
- 対象 column に紐づく option のみ許可する
- 存在しない option_uuid、または別 column の option_uuid は 422 とする
- custom_select_values.selected_option_id に保存する
```

1カラムに設定できる型は1つだけとする。複数型を許容するカラムは Phase 1 では対応せず、将来的に `multi_type` のような専用カラム型として検討する。

## フィルタリング

カラム型ごとに使用可能なフィルタ条件を変える。

```text
text:
- equals
- contains
- starts_with
- is_empty
- is_not_empty

number:
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal
- between
- is_empty
- is_not_empty

boolean:
- is_true
- is_false
- is_empty
- is_not_empty

date:
- equals
- before
- after
- between
- is_empty
- is_not_empty

select:
- equals
- in
- is_empty
- is_not_empty
```

空セル検索では、対象カラム型に対応する value テーブルの存在有無で判定する。

```text
is_empty:
value レコードが存在しない

is_not_empty:
value レコードが存在する
```

### Phase 2 検索仕様

Phase 2 では行検索APIを追加する。検索条件は複雑になりやすいため、query string ではなく JSON request body で受け取る。

```text
POST /api/custom-tables/{table_uuid}/rows/search
```

request body は以下とする。

```json
{
  "filters": [
    {
      "column_uuid": "00000000-0000-0000-0000-000000000000",
      "operator": "contains",
      "value": "foo"
    },
    {
      "column_uuid": "00000000-0000-0000-0000-000000000000",
      "operator": "between",
      "value": {
        "from": 10,
        "to": 100
      }
    },
    {
      "column_uuid": "00000000-0000-0000-0000-000000000000",
      "operator": "is_empty"
    }
  ],
  "sort": {
    "column_uuid": "00000000-0000-0000-0000-000000000000",
    "direction": "asc",
    "empty": "last"
  },
  "page": 1,
  "per_page": 50
}
```

request body の各項目は以下とする。

```text
filters:
- 任意
- 未指定または空配列の場合、フィルタなしで検索する
- 複数指定時は AND 条件とする

filters[].column_uuid:
- 必須
- 検索対象 table に所属する column の UUID
- 存在しない column_uuid、別 table の column_uuid、権限外 table に属する column_uuid は 422 とする
- 422 では存在しない/別 table/権限外を区別しない

filters[].operator:
- 必須
- column type ごとに許可された operator のみ指定できる

filters[].value:
- operator によって必須/不要を切り替える
- is_empty / is_not_empty / is_true / is_false では指定不要
- 不要な operator に value が指定された場合は 422 とする

sort:
- 任意
- 未指定の場合、custom_rows.id 昇順とする

sort.column_uuid:
- sort 指定時は必須
- 対象 table に所属する column の UUID
- 不正な column_uuid は filters と同様に 422 とする

sort.direction:
- asc / desc
- 未指定の場合 asc

sort.empty:
- first / last
- 空セルの並び位置を指定する
- 未指定の場合 last

page:
- 任意
- 1以上の整数
- 未指定の場合 1

per_page:
- 任意
- 1以上100以下の整数
- 未指定の場合 50
```

response body は以下とする。

```json
{
  "message": "Custom rows searched.",
  "data": {
    "custom_rows": [
      {
        "row_uuid": "00000000-0000-0000-0000-000000000000",
        "values": {
          "00000000-0000-0000-0000-000000000000": "foo"
        },
        "created_at": "2026-05-25T00:00:00.000000Z",
        "updated_at": "2026-05-25T00:00:00.000000Z"
      }
    ],
    "pagination": {
      "current_page": 1,
      "per_page": 50,
      "total": 123,
      "last_page": 3
    }
  }
}
```

operator ごとの value 形式は以下とする。

```text
text:
- equals: string
- contains: string
- starts_with: string
- is_empty: value 不要
- is_not_empty: value 不要

number:
- equals: int / float / numeric string
- greater_than: int / float / numeric string
- greater_than_or_equal: int / float / numeric string
- less_than: int / float / numeric string
- less_than_or_equal: int / float / numeric string
- between: { "from": int|float|numeric string, "to": int|float|numeric string }
- is_empty: value 不要
- is_not_empty: value 不要

boolean:
- is_true: value 不要
- is_false: value 不要
- is_empty: value 不要
- is_not_empty: value 不要

date:
- equals: YYYY-MM-DD
- before: YYYY-MM-DD
- after: YYYY-MM-DD
- between: { "from": "YYYY-MM-DD", "to": "YYYY-MM-DD" }
- is_empty: value 不要
- is_not_empty: value 不要

select:
- equals: option_uuid
- in: option_uuid の配列
- is_empty: value 不要
- is_not_empty: value 不要
```

`between` は `from <= to` を必須とする。満たさない場合は 422 とする。

`select` の `equals` / `in` では、対象 column に紐づく option_uuid のみ許可する。存在しない option_uuid、別 column の option_uuid は 422 とする。

同一 column に複数 filter を指定することは許可する。例えば同一 number column に `greater_than_or_equal` と `less_than_or_equal` を指定できる。すべて AND 条件として評価する。

Phase 2 では OR 条件、複数カラム sort、全文検索エンジン連携は対応しない。

## インデックス方針

value テーブルはデータ量が増えやすいため、検索に使う組み合わせにインデックスを張る。

```text
custom_text_values:
- index(row_id)
- index(column_id)

custom_number_values:
- index(row_id)
- index(column_id, value)

custom_boolean_values:
- index(row_id)
- index(column_id, value)

custom_date_values:
- index(row_id)
- index(column_id, value)

custom_select_values:
- index(row_id)
- index(column_id, selected_option_id)
```

`text contains` の検索は通常の B-tree index だけでは弱いため、Phase 2 では DB の LIKE による部分一致として実装する。大規模データで性能問題が出る場合は、DB の全文検索 index、trigram/ngram index、専用検索テーブル、外部検索エンジンを検討する。

## パフォーマンス方針

value テーブルは EAV に近い構造のため、入力済みセル数に応じて行数が増える。

例:

```text
1000行 x 20カラム = 最大20000セル
```

ただし、空セルは保存しないため、実際に値が入力されたセル分だけ value レコードが作成される。

パフォーマンス対策は以下とする。

```text
1. 空セルの value レコードは作成しない
2. カラム型ごとに value テーブルを分ける
3. column_id + value に index を張る
4. 一覧取得はページング必須とする
5. 検索対象のカラム型に対応する value テーブルだけ JOIN する
6. 大規模化した場合は検索専用テーブルや外部検索エンジンを検討する
```

## 削除ルール

Phase 1 の削除ルールは以下とする。

```text
table: 論理削除
column: 物理削除
row: 物理削除
cell value: 物理削除
option: 物理削除
```

関連値の削除ルールは以下とする。

```text
column削除時:
- 対象 column の value レコードを物理削除する
- select column の場合、対象 column の options も物理削除する

row削除時:
- 対象 row の value レコードを物理削除する

table削除時:
- custom_tables.deleted_at を設定する
- 配下の columns / rows / values は Phase 1 では即時削除しない
- 取得・更新・削除対象からは除外する
```

## API

Phase 1 では以下のAPIを提供する。

```text
GET    /api/custom-tables
POST   /api/custom-tables
GET    /api/custom-tables/{table_uuid}
PATCH  /api/custom-tables/{table_uuid}
DELETE /api/custom-tables/{table_uuid}

GET    /api/custom-tables/{table_uuid}/columns
POST   /api/custom-tables/{table_uuid}/columns
GET    /api/custom-tables/{table_uuid}/columns/{column_uuid}
PATCH  /api/custom-tables/{table_uuid}/columns/{column_uuid}
DELETE /api/custom-tables/{table_uuid}/columns/{column_uuid}

GET    /api/custom-tables/{table_uuid}/rows
POST   /api/custom-tables/{table_uuid}/rows
GET    /api/custom-tables/{table_uuid}/rows/{row_uuid}
PATCH  /api/custom-tables/{table_uuid}/rows/{row_uuid}
DELETE /api/custom-tables/{table_uuid}/rows/{row_uuid}

GET    /api/custom-column-types
```

`select` 型の options は、Phase 1 では column 作成・更新APIの request body に含めて作成・更新する。option 単体のCRUD APIは Phase 1 では提供しない。

Phase 2 では検索APIを追加する。

```text
POST /api/custom-tables/{table_uuid}/rows/search
```

複雑なフィルタ条件を扱うため、検索は query string ではなく JSON request body で受け取る。

詳細な request / response / operator 仕様は「Phase 2 検索仕様」に従う。

## 認可

Phase 1 では `owner` のみ操作可能とする。

```text
- owner はテーブル、カラム、行を作成・取得・更新・削除できる
- owner 以外は Phase 1 では操作不可
- 未ログインユーザーは全APIを利用できない
- 他人の table_uuid を指定した場合は取得・更新・削除できない
```

共有機能追加後は `editor` / `viewer` の権限を利用する。

## Domain設計方針

Auth と同様に、外部入力やDB値をそのままアプリケーション全体に流さず、Domain の Entity / VO に変換して扱う。

Phase 1 の主要なドメインオブジェクト候補は以下とする。

```text
CustomTableEntity
CustomColumnEntity
CustomRowEntity
CustomCellValue
ColumnType
TableMemberRole
```

主要な ValueObject 候補は以下とする。

```text
CustomTableId
CustomTableUuid
CustomTableName

CustomColumnId
CustomColumnUuid
CustomColumnName
ColumnTypeCode

CustomRowId
CustomRowUuid

TableMemberRoleCode
```

HTTP Request から Application へ値を渡す場合は DTO に詰める。Action 内でレスポンス整形を行わず、Responder / Resource を経由して JSON を返す。

## テスト観点

Phase 1 では Feature テストを中心に、Domain の型変換・空セル判定を Unit テストで補強する。

### Featureテスト

```text
- 未ログインでは custom table を作成できない
- ログインユーザーは custom table を作成できる
- table 作成時に owner member が作成される
- 他人の table は取得/更新/削除できない

- column を作成できる
- 存在しない column_type では作成できない
- column 削除で関連 value も削除される

- select column に option を作成できる
- 存在しない option_uuid では select 値を保存できない
- 別 column の option_uuid では select 値を保存できない

- row を作成できる
- text / number / boolean / date / select の値を保存できる
- 型に合わない値は 422 になる
- null / "" は空セルとして value レコードを作らない
- 0 は custom_number_values に保存される
- false は custom_boolean_values に保存される
- row 削除で関連 value も削除される
```

### Unitテスト

```text
- ColumnType の生成・不正値拒否
- TableMemberRole の生成・不正値拒否
- 各 CellValue の型変換
- 空セル判定
```

### Phase 2 Featureテスト

```text
- 未ログインでは row search を利用できない
- owner は row search を利用できる
- 他人の table_uuid では row search できない
- 存在しない column_uuid / 別 table の column_uuid は 422 になる

- text equals / contains / starts_with で検索できる
- number equals / 比較 / between で検索できる
- boolean is_true / is_false で検索できる
- date equals / before / after / between で検索できる
- select equals / in で検索できる
- is_empty / is_not_empty で空セルを検索できる

- 複数 filters は AND 条件になる
- 不正な operator は 422 になる
- column type に対応しない operator は 422 になる
- operator に合わない value は 422 になる
- value 不要 operator に value を指定すると 422 になる
- between の from > to は 422 になる
- select で別 column の option_uuid を指定すると 422 になる

- カラム指定 sort ができる
- sort.empty first / last が反映される
- paging metadata が返る
- per_page は最大100に制限される
```

## 識別子方針

外部APIでは UUID を使用する。

```text
table_uuid
column_uuid
row_uuid
option_uuid
constraint_uuid
```

内部DB処理やリレーションでは bigint id を使用する。

```text
table_id
column_id
row_id
option_id
constraint_id
```

Domain層では UUID と内部 id を別々の VO として扱い、用途を混在させない。
