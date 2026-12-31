<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Tests\PointTransactions\Models;

use Marktic\Loyalty\PointTransactions\Enums\TransactionStatus;
use Marktic\Loyalty\PointTransactions\Models\PointTransaction;
use Marktic\Loyalty\Tests\TestCase;

class PointTransactionTest extends TestCase
{
    public function test_status_is_cast_to_the_enum_and_saved_as_text(): void
    {
        $transaction = new PointTransaction();
        $transaction->fill(['status' => 'approved']);
        self::assertSame(TransactionStatus::Approved, $transaction->status);

        $transaction->status = TransactionStatus::Rejected;
        self::assertSame(TransactionStatus::Rejected, $transaction->status);
        self::assertSame('rejected', $transaction->getPropertyRaw('status'));
    }
}
