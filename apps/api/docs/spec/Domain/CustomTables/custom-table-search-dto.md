# 自由テーブル検索 DTO 設計仕様

## 目的

自由テーブル Phase 2 の row search では、HTTP JSON body 由来の値が `string|int|float|bool|array|null` のような広い union type として Infrastructure 層まで流れやすい。

この状態では、以下の問題が起きる。

- source code から「この時点で validation 済みか」が読みにくい。
- `operator` ごとの `value` の期待型が method signature から分からない。
- query building 側で `(string) $value` や `$value['from']` のような暗黙変換・暗黙前提が残る。
- PHPStan 上も型 narrow 済みであることを表現しづらい。

そのため、row search では raw request payload を直接 repository / query builder に渡さず、Application DTO、raw value VO、typed value VO、typed condition DTO に変換してから処理する。

`SearchFilterRawValue` は column 定義を確認する前の一時表現としてのみ使用する。Infrastructure で対象 column の type / option を確認した後は、型ごとに validation 済みの VO へ変換し、query builder には typed value VO / typed condition DTO だけを渡す。

## 基本方針

```text
HTTP Request
-> Application Input DTO
-> SearchFilterRawValue
-> Infrastructure compile
-> Typed Search Value VO
-> Typed Search Condition DTO
-> Query Builder
```

各段階の責務は以下とする。

```text
Request:
- HTTP payload の基本構造を検証する
- table_uuid / uuid format / page / per_page のような transport level validation を行う
- column type 依存 validation は行わない

Application Input DTO:
- request array を明示的な input object に変換する
- page / per_page / sort default を確定させる
- column type 解決前の raw value は SearchFilterRawValue に閉じ込める

Infrastructure compile:
- 対象 table の column / option / type を取得する
- column が対象 table に所属することを検証する
- column type と operator の組み合わせを検証する
- SearchFilterRawValue を operator ごとの typed value VO に変換する

Typed Search Value VO:
- operator ごとの value validation を完了済みの値だけを保持する
- 以降の処理から raw union type を排除する

Typed Search Condition DTO:
- query builder が必要とする column id と typed value VO だけを保持する
- class 名と constructor signature から検索条件の意味が読めるようにする

Query Builder:
- raw request value を扱わない
- SearchFilterRawValue を扱わない
- typed value VO / typed condition DTO のみを受け取って SQL 条件に変換する
```

## 配置

Application Input DTO は Application 層に置く。

```text
app/Application/CustomTables/Dto/SearchCustomRowsInputDto.php
app/Application/CustomTables/Dto/SearchCustomRowFilterInputDto.php
app/Application/CustomTables/Dto/SearchCustomRowsSortInputDto.php
```

検索 request の値表現や Enum 的 value object は Domain 層に置く。

```text
app/Domain/CustomTables/ValueObject/SearchFilterRawValue.php
app/Domain/CustomTables/ValueObject/SearchOperatorCode.php
app/Domain/CustomTables/ValueObject/SortDirection.php
app/Domain/CustomTables/ValueObject/EmptySortPosition.php
```

型ごとの検索値 VO も Domain 層に置く。

```text
app/Domain/CustomTables/ValueObject/SearchValues/TextSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/NumberSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/NumberRangeSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/DateSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/DateRangeSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/SelectOptionUuidSearchValue.php
app/Domain/CustomTables/ValueObject/SearchValues/SelectOptionUuidListSearchValue.php
```

DB の内部 id、value table、JOIN、option id など Infrastructure 固有の情報を含む compiled condition は Infrastructure 層に置く。

```text
app/Infrastructure/CustomTables/SearchConditions/
```

## Application Input DTO

### SearchCustomRowsInputDto

row search API の入力全体を表す。

```php
final readonly class SearchCustomRowsInputDto
{
    /**
     * @param list<SearchCustomRowFilterInputDto> $filters
     */
    public function __construct(
        public array $filters,
        public ?SearchCustomRowsSortInputDto $sort,
        public int $page,
        public int $perPage,
    ) {}
}
```

ルール:

- `filters` 未指定時は空配列に変換する。
- `sort` 未指定時は `null` に変換する。
- `page` 未指定時は `1` に変換する。
- `per_page` 未指定時は `50` に変換する。
- `per_page` は Request validation で `1..100` に制限する。

### SearchCustomRowFilterInputDto

1つの filter 条件を表す。

```php
final readonly class SearchCustomRowFilterInputDto
{
    public function __construct(
        public CustomColumnUuid $columnUuid,
        public SearchOperatorCode $operator,
        public SearchFilterRawValue $value,
    ) {}
}
```

ルール:

- `column_uuid` は `CustomColumnUuid` に変換する。
- `operator` は `SearchOperatorCode` に変換する。
- `value` は指定有無を含めて `SearchFilterRawValue` に閉じ込める。

### SearchCustomRowsSortInputDto

sort 指定を表す。

```php
final readonly class SearchCustomRowsSortInputDto
{
    public function __construct(
        public CustomColumnUuid $columnUuid,
        public SortDirection $direction,
        public EmptySortPosition $empty,
    ) {}
}
```

ルール:

- `direction` 未指定時は `asc` に変換する。
- `empty` 未指定時は `last` に変換する。

## SearchFilterRawValue

raw JSON value の広い union type は、この VO の中だけに閉じ込める。

この VO は column type を解決する前だけに使用する。Infrastructure の compile 処理で column type / operator が確定したら、必ず typed search value VO に変換する。

```php
final readonly class SearchFilterRawValue
{
    private function __construct(
        private bool $provided,
        private string|int|float|bool|array|null $value,
    ) {}

    public static function missing(): self {}

    public static function provided(string|int|float|bool|array|null $value): self {}

    public function isProvided(): bool {}

    public function assertMissing(string $field): void {}

    public function raw(): string|int|float|bool|array|null {}
}
```

ルール:

- `assertMissing()` は `value` 不要 operator に `value` が指定された場合 422 を発生させる。
- 型ごとの validation はこの VO では行わない。
- typed search value VO の factory に raw value を渡して型を確定させる。
- query builder 適用 method に `SearchFilterRawValue` を渡してはならない。

## Typed Search Value VO

column type と operator が確定した後、`SearchFilterRawValue` は typed search value VO に変換する。

typed search value VO は `ValidationException` を発生させる field path を受け取る factory method を持つ。

### TextSearchValue

```php
final readonly class TextSearchValue
{
    private function __construct(public string $value) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `string` のみ許可する。

### NumberSearchValue

```php
final readonly class NumberSearchValue
{
    private function __construct(public float $value) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `int / float / numeric string` を許可する。
- 内部表現は `float` とする。

### NumberRangeSearchValue

```php
final readonly class NumberRangeSearchValue
{
    private function __construct(
        public float $from,
        public float $to,
    ) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `{from,to}` を持つ array のみ許可する。
- `from / to` は `int / float / numeric string` を許可する。
- `from <= to` を必須とする。

### DateSearchValue

```php
final readonly class DateSearchValue
{
    private function __construct(public string $value) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `YYYY-MM-DD` 形式のみ許可する。
- 実在日であることを検証する。

### DateRangeSearchValue

```php
final readonly class DateRangeSearchValue
{
    private function __construct(
        public string $from,
        public string $to,
    ) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `{from,to}` を持つ array のみ許可する。
- `from / to` は `YYYY-MM-DD` 形式かつ実在日であることを検証する。
- `from <= to` を必須とする。

### SelectOptionUuidSearchValue

```php
final readonly class SelectOptionUuidSearchValue
{
    private function __construct(public CustomColumnOptionUuid $optionUuid) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- `string` のみ許可する。
- UUID 形式であることを `CustomColumnOptionUuid` で検証する。
- 対象 column に所属する option かどうかは Infrastructure compile で確認する。

### SelectOptionUuidListSearchValue

```php
final readonly class SelectOptionUuidListSearchValue
{
    /**
     * @param list<CustomColumnOptionUuid> $optionUuids
     */
    private function __construct(public array $optionUuids) {}

    public static function fromRaw(string|int|float|bool|array|null $value, string $field): self {}
}
```

ルール:

- 空でない `list<string>` のみ許可する。
- 各値は UUID 形式であることを `CustomColumnOptionUuid` で検証する。
- 対象 column に所属する option かどうかは Infrastructure compile で確認する。

## Typed Search Condition DTO

query builder は raw value ではなく typed condition DTO を受け取る。

### Text

```php
final readonly class TextEqualsCondition
{
    public function __construct(
        public int $columnId,
        public TextSearchValue $value,
    ) {}
}

final readonly class TextContainsCondition
{
    public function __construct(
        public int $columnId,
        public TextSearchValue $value,
    ) {}
}

final readonly class TextStartsWithCondition
{
    public function __construct(
        public int $columnId,
        public TextSearchValue $value,
    ) {}
}
```

### Number

```php
final readonly class NumberEqualsCondition
{
    public function __construct(
        public int $columnId,
        public NumberSearchValue $value,
    ) {}
}

final readonly class NumberGreaterThanCondition
{
    public function __construct(
        public int $columnId,
        public NumberSearchValue $value,
    ) {}
}

final readonly class NumberBetweenCondition
{
    public function __construct(
        public int $columnId,
        public NumberRangeSearchValue $value,
    ) {}
}
```

`greater_than_or_equal`、`less_than`、`less_than_or_equal` も同様に個別 condition を作成する。

### Boolean

```php
final readonly class BooleanIsTrueCondition
{
    public function __construct(public int $columnId) {}
}

final readonly class BooleanIsFalseCondition
{
    public function __construct(public int $columnId) {}
}
```

### Date

```php
final readonly class DateEqualsCondition
{
    public function __construct(
        public int $columnId,
        public DateSearchValue $value,
    ) {}
}

final readonly class DateBeforeCondition
{
    public function __construct(
        public int $columnId,
        public DateSearchValue $value,
    ) {}
}

final readonly class DateBetweenCondition
{
    public function __construct(
        public int $columnId,
        public DateRangeSearchValue $value,
    ) {}
}
```

`after` も同様に個別 condition を作成する。

### Select

```php
final readonly class SelectEqualsCondition
{
    public function __construct(
        public int $columnId,
        public SelectOptionUuidSearchValue $optionUuid,
        public int $optionId,
    ) {}
}

final readonly class SelectInCondition
{
    /**
     * @param list<int> $optionIds
     */
    public function __construct(
        public int $columnId,
        public SelectOptionUuidListSearchValue $optionUuids,
        public array $optionIds,
    ) {}
}
```

### Empty

空セル判定は column type ごとに参照する value table が異なるため、`ColumnTypeCode` を保持する。

```php
final readonly class IsEmptyCondition
{
    public function __construct(
        public int $columnId,
        public ColumnTypeCode $columnType,
    ) {}
}

final readonly class IsNotEmptyCondition
{
    public function __construct(
        public int $columnId,
        public ColumnTypeCode $columnType,
    ) {}
}
```

## Sort DTO

```php
final readonly class CompiledCustomRowsSort
{
    public function __construct(
        public int $columnId,
        public ColumnTypeCode $columnType,
        public SortDirection $direction,
        public EmptySortPosition $empty,
    ) {}
}
```

ルール:

- sort 対象 column は対象 table に所属している必要がある。
- `direction` は `asc / desc` のみ。
- `empty` は `first / last` のみ。
- sort 未指定時は `custom_rows.id asc` とする。

## Compile 処理

Infrastructure は `SearchCustomRowsInputDto` を typed condition DTO に変換する。

```php
private function compileFilter(
    EloquentCollection $columnsByUuid,
    SearchCustomRowFilterInputDto $filter,
    int $index,
): CustomRowSearchCondition {
    $column = $this->resolveSearchColumn($columnsByUuid, $filter->columnUuid, "filters.$index.column_uuid");
    $type = new ColumnTypeCode($column->detail->type->code);

    return match ($type->getValue()) {
        'text' => $this->compileTextFilter($column, $filter, $index),
        'number' => $this->compileNumberFilter($column, $filter, $index),
        'boolean' => $this->compileBooleanFilter($column, $filter, $index),
        'date' => $this->compileDateFilter($column, $filter, $index),
        'select' => $this->compileSelectFilter($column, $filter, $index),
    };
}
```

compile method の責務:

- column type に対応しない operator を 422 にする。
- value 不要 operator では `SearchFilterRawValue::assertMissing()` を呼ぶ。
- value 必須 operator では `SearchFilterRawValue::raw()` を typed search value VO の factory に渡す。
- select operator では option UUID を対象 column の option id に変換する。
- compile 後の query builder には raw value を渡さない。

## Query Builder 適用

query builder に条件を適用する method は typed condition のみを受け取る。

```php
private function applyCondition(Builder $query, CustomRowSearchCondition $condition): void
{
    match ($condition::class) {
        TextEqualsCondition::class => $this->applyTextEquals($query, $condition),
        TextContainsCondition::class => $this->applyTextContains($query, $condition),
        NumberBetweenCondition::class => $this->applyNumberBetween($query, $condition),
        BooleanIsTrueCondition::class => $this->applyBooleanIsTrue($query, $condition),
        SelectInCondition::class => $this->applySelectIn($query, $condition),
        IsEmptyCondition::class => $this->applyIsEmpty($query, $condition),
    };
}
```

禁止事項:

- query builder 適用 method で `string|int|float|bool|array|null` を受け取らない。
- query builder 適用 method で `SearchFilterRawValue` を受け取らない。
- query builder 適用 method で request field name を組み立てない。
- query builder 適用 method で `$value['from']` のような raw array access をしない。
- query builder 適用 method で `(string) $value` のような validation 前提の cast をしない。

## Repository Port

Repository port は `array $criteria` を受け取らない。

```php
public function searchRows(
    CustomTableUserId $userId,
    CustomTableUuid $tableUuid,
    SearchCustomRowsInputDto $input,
): CustomRowSearchResultData;
```

## Action

Action は request array を `SearchCustomRowsInputDto` に変換してから repository に渡す。

```php
public function __invoke(SearchCustomRowsRequest $request, string $tableUuid): JsonResponse
{
    return $this->responder->success(
        $this->repository->searchRows(
            $this->currentUserProvider->currentUserId(),
            new CustomTableUuid($tableUuid),
            SearchCustomRowsInputDto::fromValidated($request->validated()),
        ),
    );
}
```

`fromValidated()` を DTO に置くか、専用 factory に分離するかは実装時に決める。ただし、Action 内で detailed parsing logic を持たない。

## Validation Error

422 の field name は API 仕様に合わせて request path を使う。

```text
filters.0.column_uuid
filters.0.operator
filters.0.value
sort.column_uuid
sort.direction
sort.empty
page
per_page
```

compiled condition 内部の class 名や DB column 名は validation error に出さない。

## テスト方針

既存の Phase 2 Feature test は維持する。

追加で以下の Unit test を検討する。

```text
SearchFilterRawValue:
- missing value を判定できる
- value 不要 operator に value がある場合 422 にできる

Typed Search Value VO:
- text value を validation できる
- number value を validation し、float に変換できる
- number range の from <= to を検証できる
- date value の形式と実在日を検証できる
- date range の from <= to を検証できる
- select option UUID value を VO に変換できる
- select option UUID list の空配列と不正要素を拒否できる

SearchCustomRowsInputDto:
- filters 未指定を空配列にできる
- page / per_page default を設定できる
- sort default を設定できる

compileFilter:
- column type と operator の組み合わせを typed condition に変換できる
- 不正 operator を 422 にできる
- select option UUID を option id に変換できる
- 別 column の option UUID を 422 にできる
```

## 完了条件

- Repository port から `array $criteria` が消えている。
- Infrastructure の query builder 適用 method から `string|int|float|bool|array|null` parameter が消えている。
- raw union type は `SearchFilterRawValue` 内と typed search value VO factory の境界に閉じ込められている。
- Infrastructure compile 後の処理から `SearchFilterRawValue` が消えている。
- typed condition DTO は typed search value VO を保持している。
- Phase 2 Feature test が通る。
- CustomTable contract test が通る。
- `php artisan test` が通る。
- `composer lint` が通る。
- `composer arch` で violation がなく、Uncovered を増やしていない。
