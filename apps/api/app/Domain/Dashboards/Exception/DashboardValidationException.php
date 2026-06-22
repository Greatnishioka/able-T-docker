<?php

namespace App\Domain\Dashboards\Exception;

use RuntimeException;

final class DashboardValidationException extends RuntimeException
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
     * 共有対象の user が存在しない場合の例外を生成する。
     */
    public static function invalidMemberUser(): self
    {
        return new self('user_uuid', 'The selected user is invalid.');
    }

    /**
     * 指定された member role が master data に存在しない場合の例外を生成する。
     */
    public static function invalidMemberRole(): self
    {
        return new self('role', 'The selected role is invalid.');
    }

    /**
     * owner を 0 人にする更新・削除を行おうとした場合の例外を生成する。
     */
    public static function cannotRemoveLastOwner(): self
    {
        return new self('role', 'A dashboard must have one owner.');
    }

    /**
     * 指定された visibility が master data に存在しない場合の例外を生成する。
     */
    public static function invalidVisibility(): self
    {
        return new self('visibility', 'The selected visibility is invalid.');
    }

    /**
     * widget の source table が dashboard owner からアクセスできない場合の例外を生成する。
     */
    public static function inaccessibleSourceTable(): self
    {
        return new self('source_table_uuid', 'The selected source table is invalid.');
    }

    /**
     * 指定された widget type が master data に存在しない場合の例外を生成する。
     */
    public static function invalidWidgetType(): self
    {
        return new self('type', 'The selected widget type is invalid.');
    }

    /**
     * 指定された widget metric が master data に存在しない場合の例外を生成する。
     */
    public static function invalidWidgetMetric(): self
    {
        return new self('metric', 'The selected metric is invalid.');
    }

    /**
     * 指定された sort direction が master data に存在しない場合の例外を生成する。
     */
    public static function invalidWidgetSortDirection(): self
    {
        return new self('sort_direction', 'The selected sort direction is invalid.');
    }

    /**
     * widget の column 指定が source table に属さない場合の例外を生成する。
     */
    public static function invalidWidgetColumn(string $field): self
    {
        return new self($field, 'The selected column is invalid.');
    }

    /**
     * 指定された filter operator が master data に存在しない場合の例外を生成する。
     */
    public static function invalidFilterOperator(): self
    {
        return new self('filters', 'The selected filter operator is invalid.');
    }
}
