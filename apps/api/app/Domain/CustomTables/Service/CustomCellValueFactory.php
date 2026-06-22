<?php

namespace App\Domain\CustomTables\Service;

use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\Cell\BooleanCellValue;
use App\Domain\CustomTables\ValueObject\Cell\CustomCellValue;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\SelectCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use InvalidArgumentException;

final class CustomCellValueFactory
{
    /**
     * column type と raw value から確定済み cell value を生成する。
     * null（または text 列の空文字）は cell 不在を意味し null を返す。
     *
     * @throws CustomTableValidationException
     */
    public function fromRaw(
        ColumnTypeCode $type,
        string $columnUuid,
        string|int|float|bool|null $raw,
    ): ?CustomCellValue {
        if ($raw === null) {
            return null;
        }

        return match ($type->getValue()) {
            'text' => $this->textCellValue($raw, $columnUuid),
            'number' => $this->numberCellValue($raw, $columnUuid),
            'boolean' => $this->booleanCellValue($raw, $columnUuid),
            'date' => $this->dateCellValue($raw, $columnUuid),
            'select' => $this->selectCellValue($raw, $columnUuid),
            default => throw CustomTableValidationException::unsupportedCellColumnType($columnUuid),
        };
    }

    private function textCellValue(string|int|float|bool $raw, string $columnUuid): ?TextCellValue
    {
        if (! is_string($raw)) {
            throw CustomTableValidationException::cellValueMustBeText($columnUuid);
        }

        if ($raw === '') {
            return null;
        }

        return new TextCellValue($raw);
    }

    private function numberCellValue(string|int|float|bool $raw, string $columnUuid): NumberCellValue
    {
        try {
            return new NumberCellValue($raw);
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::cellValueMustBeNumeric($columnUuid);
        }
    }

    private function booleanCellValue(string|int|float|bool $raw, string $columnUuid): BooleanCellValue
    {
        if (! is_bool($raw)) {
            throw CustomTableValidationException::cellValueMustBeBoolean($columnUuid);
        }

        return new BooleanCellValue($raw);
    }

    private function dateCellValue(string|int|float|bool $raw, string $columnUuid): DateCellValue
    {
        if (! is_string($raw)) {
            throw CustomTableValidationException::cellValueMustUseDateFormat($columnUuid);
        }

        try {
            return new DateCellValue($raw);
        } catch (InvalidArgumentException) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
                throw CustomTableValidationException::cellValueMustBeValidDate($columnUuid);
            }

            throw CustomTableValidationException::cellValueMustUseDateFormat($columnUuid);
        }
    }

    private function selectCellValue(string|int|float|bool $raw, string $columnUuid): SelectCellValue
    {
        if (! is_string($raw)) {
            throw CustomTableValidationException::cellValueMustBeOptionUuid($columnUuid);
        }

        try {
            return new SelectCellValue(new CustomColumnOptionUuid($raw));
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::cellValueMustBeOptionUuid($columnUuid);
        }
    }
}
