<?php

declare(strict_types=1);

namespace Marktic\Loyalty\PointTransactions\Models;

use Marktic\Loyalty\AbstractBase\Casts\EnumCast;
use Marktic\Loyalty\PointTransactions\Enums\TransactionStatus;

/**
 * @property TransactionStatus $status
 */
trait HasTransactionStatusTrait
{
    public function bootHasTransactionStatusTrait(): void
    {
        $this->addCast('status', EnumCast::class . ':' . TransactionStatus::class);
    }
}
