<?php

namespace App\Application\CustomTables\Dto;

/**
 * @phpstan-type SearchFilterInputArray array{
 *     column_uuid: string,
 *     operator: string,
 *     value?: array<string, string|int|float>|list<string>|string|int|float|bool|null
 * }
 * @phpstan-type SearchSortInputArray array{
 *     column_uuid: string,
 *     direction?: string,
 *     empty?: string
 * }
 * @phpstan-type SearchRowsInputArray array{
 *     filters?: list<SearchFilterInputArray>,
 *     sort?: SearchSortInputArray,
 *     page?: int,
 *     per_page?: int
 * }
 */
final readonly class SearchCustomRowsInputDto
{
    /**
     * row search の Application input を保持する。
     *
     * @param  list<SearchCustomRowFilterInputDto>  $filters
     */
    public function __construct(
        public array $filters,
        public ?SearchCustomRowsSortInputDto $sort,
        public int $page,
        public int $perPage,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  SearchRowsInputArray  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            filters: array_map(
                static fn (array $filter): SearchCustomRowFilterInputDto => SearchCustomRowFilterInputDto::fromValidated($filter),
                $data['filters'] ?? [],
            ),
            sort: isset($data['sort']) ? SearchCustomRowsSortInputDto::fromValidated($data['sort']) : null,
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 50),
        );
    }
}
