<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class SqliteImmediateTransaction
{
    public function run(callable $callback): mixed
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite' || $connection->transactionLevel() > 0) {
            return $connection->transaction($callback, 1);
        }

        $pdo = $connection->getPdo();
        $pdo->exec('BEGIN IMMEDIATE TRANSACTION');

        try {
            $result = $callback();
            $pdo->exec('COMMIT');

            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }

            throw $exception;
        }
    }
}