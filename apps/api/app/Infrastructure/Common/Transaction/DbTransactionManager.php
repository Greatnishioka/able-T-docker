<?php

declare(strict_types=1);

namespace App\Infrastructure\Common\Transaction;

use App\Application\Common\Transaction\TransactionManager;
use Illuminate\Support\Facades\DB;

final class DbTransactionManager implements TransactionManager
{
    /**
     * UseCase から直接 DB を触らないよう、隠蔽を行うためのクラスです。
     * callback を DB transaction 内で実行します。
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed
    {
        /** @var T $result */
        $result = DB::transaction(static fn (): mixed => $callback());

        return $result;
    }
}
