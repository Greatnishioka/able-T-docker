<?php

declare(strict_types=1);

namespace App\Application\Common\Transaction;

interface TransactionManager
{
    /**
     * callback を transaction 内で実行します。
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed;
}
