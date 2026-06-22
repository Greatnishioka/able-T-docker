<?php

namespace App\Application\CustomTables\Service;

use App\Application\CustomTables\Dto\CustomColumnConstraintInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\Service\ColumnConstraintCompatibility;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use DateTimeImmutable;

final class CustomColumnConstraintValidator
{
    /**
     * constraint の許容 policy を担う Domain Service を注入する。
     */
    public function __construct(
        private readonly ColumnConstraintCompatibility $constraintCompatibility = new ColumnConstraintCompatibility,
    ) {}

    /**
     * column type と constraint 定義の互換性・parameters を検証する。
     *
     * @param  list<CustomColumnConstraintInputDto>  $constraints
     */
    public function validateDefinitions(ColumnTypeCode $type, array $constraints, string $fieldPrefix = 'constraints'): void
    {
        foreach ($constraints as $index => $constraint) {
            $code = $constraint->code;
            $field = $fieldPrefix.'.'.$index;

            if (! $this->constraintCompatibility->allows($type, $code)) {
                throw CustomTableValidationException::invalidColumnConstraint($field.'.code');
            }

            $this->validateParameters($code, $constraint->parameters, $field.'.parameters');
        }
    }

    /**
     * 値が column constraints を満たすことを検証する。
     *
     * @param  list<CustomColumnConstraintInputDto>  $constraints
     */
    public function validateCellValue(string $columnUuid, TextCellValue|NumberCellValue|DateCellValue $value, array $constraints): void
    {
        foreach ($constraints as $constraint) {
            $parameters = $constraint->parameters ?? [];

            if ($value instanceof NumberCellValue) {
                $valid = $this->validNumber($value, $constraint->code, $parameters);
            } elseif ($value instanceof TextCellValue) {
                $valid = $this->validText($value, $constraint->code, $parameters);
            } else {
                $valid = $this->validDate($value, $constraint->code, $parameters);
            }

            if (! $valid) {
                throw CustomTableValidationException::cellValueViolatesConstraint($columnUuid);
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $parameters
     */
    private function validateParameters(string $code, ?array $parameters, string $field): void
    {
        $parameters ??= [];

        $valid = match ($code) {
            'min', 'max' => $this->hasNumericParameter($parameters, 'value'),
            'integer', 'decimal', 'in_options' => $parameters === [],
            'min_length', 'max_length' => $this->hasNonNegativeIntegerParameter($parameters, 'value'),
            'contains' => isset($parameters['text']) && is_string($parameters['text']) && $parameters['text'] !== '',
            'regex' => isset($parameters['pattern']) && is_string($parameters['pattern']) && $this->isValidRegex($parameters['pattern']),
            'before', 'after' => isset($parameters['value']) && is_string($parameters['value']) && $this->isValidDate($parameters['value']),
            default => false,
        };

        if (! $valid) {
            throw CustomTableValidationException::invalidColumnConstraintParameters($field);
        }
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function validNumber(NumberCellValue $value, string $code, array $parameters): bool
    {
        $number = (float) $value->value;

        return match ($code) {
            'min' => $number >= (float) $parameters['value'],
            'max' => $number <= (float) $parameters['value'],
            'integer' => preg_match('/^-?\d+$/', $value->value) === 1,
            'decimal' => true,
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function validText(TextCellValue $value, string $code, array $parameters): bool
    {
        return match ($code) {
            'min_length' => mb_strlen($value->value) >= (int) $parameters['value'],
            'max_length' => mb_strlen($value->value) <= (int) $parameters['value'],
            'contains' => str_contains($value->value, (string) $parameters['text']),
            'regex' => preg_match((string) $parameters['pattern'], $value->value) === 1,
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function validDate(DateCellValue $value, string $code, array $parameters): bool
    {
        return match ($code) {
            'before' => $value->value < (string) $parameters['value'],
            'after' => $value->value > (string) $parameters['value'],
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function hasNumericParameter(array $parameters, string $key): bool
    {
        $value = $parameters[$key] ?? null;

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function hasNonNegativeIntegerParameter(array $parameters, string $key): bool
    {
        $value = $parameters[$key] ?? null;

        return is_int($value) && $value >= 0;
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }

    private function isValidRegex(string $pattern): bool
    {
        set_error_handler(static fn (): bool => true);

        try {
            return preg_match($pattern, '') !== false;
        } finally {
            restore_error_handler();
        }
    }
}
