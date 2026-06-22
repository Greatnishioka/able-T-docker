<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\DashboardVisibility;

final readonly class UpdateDashboardInputDto
{
    public function __construct(
        public ?string $name,
        public ?string $description,
        public bool $descriptionProvided,
        public ?DashboardVisibility $visibility,
    ) {}

    /**
     * @param  array{name?:string,description?:string|null,visibility?:string}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            $data['name'] ?? null,
            $data['description'] ?? null,
            array_key_exists('description', $data),
            isset($data['visibility']) ? new DashboardVisibility($data['visibility']) : null,
        );
    }
}
