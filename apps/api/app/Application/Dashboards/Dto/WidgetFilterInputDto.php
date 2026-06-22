<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\WidgetColumnUuid;

final readonly class WidgetFilterInputDto
{
    public function __construct(
        public WidgetColumnUuid $columnUuid,
        public string $operator,
        public ?string $value,
        public ?string $valueTo,
    ) {}

    /**
     * @param  array{column_uuid:string,operator:string,value?:mixed,value_to?:mixed}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            new WidgetColumnUuid($data['column_uuid']),
            $data['operator'],
            isset($data['value']) ? (string) $data['value'] : null,
            isset($data['value_to']) ? (string) $data['value_to'] : null,
        );
    }
}
