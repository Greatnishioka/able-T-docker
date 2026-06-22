<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\DashboardVisibility;

final readonly class CreateDashboardInputDto
{
    public function __construct(
        public string $name,
        public ?string $description,
        public DashboardVisibility $visibility,
    ) {}

    /**
     * @param  array{name:string,description?:string|null,visibility?:string|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            $data['name'],
            $data['description'] ?? null,
            new DashboardVisibility($data['visibility'] ?? 'private'),
        );
    }
}
