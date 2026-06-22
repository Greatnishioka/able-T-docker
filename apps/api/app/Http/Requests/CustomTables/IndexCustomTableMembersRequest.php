<?php

namespace App\Http\Requests\CustomTables;

use Illuminate\Foundation\Http\FormRequest;

final class IndexCustomTableMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['tableUuid' => ['required', 'uuid']];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid')];
    }
}
