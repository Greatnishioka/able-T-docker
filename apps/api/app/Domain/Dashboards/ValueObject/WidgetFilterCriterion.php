<?php

namespace App\Domain\Dashboards\ValueObject;

use InvalidArgumentException;

final readonly class WidgetFilterCriterion
{
    /**
     * widget の行絞り込み条件。operator code の許可集合は master table（filter_operators）で管理する。
     */
    public function __construct(
        public WidgetColumnUuid $columnUuid,
        public string $operator,
        public ?string $value,
        public ?string $valueTo,
    ) {
        if (trim($operator) === '') {
            throw new InvalidArgumentException('Widget filter operator must not be empty.');
        }
    }
}
