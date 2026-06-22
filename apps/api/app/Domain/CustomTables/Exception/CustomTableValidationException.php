<?php

namespace App\Domain\CustomTables\Exception;

use RuntimeException;

final class CustomTableValidationException extends RuntimeException
{
    /**
     * field path 付きの Domain validation 例外を保持する。
     */
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * column type に対応しない operator を指定した場合の例外を生成する。
     */
    public static function unsupportedSearchOperator(string $field): self
    {
        return new self($field, 'The selected operator is invalid for the column type.');
    }

    /**
     * search filter の column 指定が table に存在しない場合の例外を生成する。
     */
    public static function invalidSearchColumn(string $field): self
    {
        return new self($field, 'The selected column is invalid.');
    }

    /**
     * search filter の option 指定が column に存在しない場合の例外を生成する。
     */
    public static function invalidSearchOption(string $field): self
    {
        return new self($field, 'The selected option is invalid.');
    }

    /**
     * search filter の value が指定 operator で許可されない場合の例外を生成する。
     */
    public static function searchValueNotAllowed(string $field): self
    {
        return new self($field, 'The value field is not allowed for this operator.');
    }

    /**
     * search filter の value が必須なのに指定されていない場合の例外を生成する。
     */
    public static function searchValueRequired(string $field): self
    {
        return new self($field, 'The value field is required for this operator.');
    }

    /**
     * search filter の value 形式が operator に合致しない場合の例外を生成する。
     */
    public static function searchValueInvalid(string $field): self
    {
        return new self($field, 'The value field is invalid for this operator.');
    }

    /**
     * column type 指定が master data に存在しない場合の例外を生成する。
     */
    public static function unknownColumnType(): self
    {
        return new self('type', 'The selected type is invalid.');
    }

    /**
     * select column に option が指定されていない場合の例外を生成する。
     */
    public static function selectColumnRequiresOptions(): self
    {
        return new self('options', 'Select columns require at least one option.');
    }

    /**
     * 非 select column に option を指定した場合の例外を生成する。
     */
    public static function optionsOnlySupportedForSelect(): self
    {
        return new self('options', 'Options are only supported for select columns.');
    }

    /**
     * cell value 用に指定された column uuid が table に存在しない場合の例外を生成する。
     */
    public static function unknownCellColumn(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'The selected column is invalid.');
    }

    /**
     * cell value の column type が master data 未対応の場合の例外を生成する。
     */
    public static function unsupportedCellColumnType(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Unsupported column type.');
    }

    /**
     * cell value が text として保持できない場合の例外を生成する。
     */
    public static function cellValueMustBeText(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Text values must be strings.');
    }

    /**
     * cell value が numeric として保持できない場合の例外を生成する。
     */
    public static function cellValueMustBeNumeric(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Number values must be numeric.');
    }

    /**
     * cell value が boolean として保持できない場合の例外を生成する。
     */
    public static function cellValueMustBeBoolean(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Boolean values must be booleans.');
    }

    /**
     * cell value が YYYY-MM-DD 形式に合致しない場合の例外を生成する。
     */
    public static function cellValueMustUseDateFormat(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Date values must use YYYY-MM-DD.');
    }

    /**
     * cell value が実在日として解釈できない場合の例外を生成する。
     */
    public static function cellValueMustBeValidDate(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Date values must be valid dates.');
    }

    /**
     * select cell value が option uuid 形式に合致しない場合の例外を生成する。
     */
    public static function cellValueMustBeOptionUuid(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'Select values must be option UUIDs.');
    }

    /**
     * select cell value の option が column に所属しない場合の例外を生成する。
     */
    public static function cellOptionInvalid(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'The selected option is invalid.');
    }

    public static function unknownColumnConstraintType(string $field): self
    {
        return new self($field, 'The selected constraint type is invalid.');
    }

    public static function invalidColumnConstraint(string $field): self
    {
        return new self($field, 'The constraint is invalid for this column type.');
    }

    public static function invalidColumnConstraintParameters(string $field): self
    {
        return new self($field, 'The constraint parameters are invalid.');
    }

    public static function cellValueViolatesConstraint(string $columnUuid): self
    {
        return new self('values.'.$columnUuid, 'The value violates a column constraint.');
    }

    public static function invalidTableMemberUser(): self
    {
        return new self('user_uuid', 'The selected user is invalid.');
    }

    public static function invalidTableMemberRole(): self
    {
        return new self('role', 'The selected role is invalid.');
    }

    public static function cannotRemoveLastOwner(): self
    {
        return new self('role', 'A table must have one owner.');
    }
}
