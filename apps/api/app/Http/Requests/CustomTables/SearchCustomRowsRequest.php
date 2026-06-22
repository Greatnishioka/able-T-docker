<?php

namespace App\Http\Requests\CustomTables;

use Illuminate\Foundation\Http\FormRequest;

final class SearchCustomRowsRequest extends FormRequest
{
    /**
     * 認証済み user であれば詳細な認可は Application / Infrastructure に委譲する。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * row search request の基本構造を検証する。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tableUuid' => ['required', 'uuid'],
            'filters' => ['sometimes', 'array'],
            'filters.*.column_uuid' => ['required_with:filters', 'uuid'],
            'filters.*.operator' => ['required_with:filters', 'string'],
            'filters.*.value' => ['sometimes'],
            'filters.*.value.from' => ['sometimes'],
            'filters.*.value.to' => ['sometimes'],
            'sort' => ['sometimes', 'array'],
            'sort.column_uuid' => ['required_with:sort', 'uuid'],
            'sort.direction' => ['sometimes', 'string', 'in:asc,desc'],
            'sort.empty' => ['sometimes', 'string', 'in:first,last'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * route parameter を validation 対象に含める。
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid')];
    }
}
