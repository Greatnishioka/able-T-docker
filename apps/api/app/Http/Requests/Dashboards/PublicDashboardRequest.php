<?php

namespace App\Http\Requests\Dashboards;

use App\Domain\Dashboards\Exception\DashboardNotFoundException;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

final class PublicDashboardRequest extends FormRequest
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
        return [];
    }

    public function shareToken(): DashboardShareToken
    {
        try {
            return new DashboardShareToken((string) $this->route('shareToken'));
        } catch (InvalidArgumentException) {
            throw DashboardNotFoundException::forUser();
        }
    }
}
