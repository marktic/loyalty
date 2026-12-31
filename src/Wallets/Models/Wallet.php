<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Wallets\Models;

use Marktic\Loyalty\AbstractBase\Models\HasMetadata\RecordHasMetadataTrait;
use Marktic\Loyalty\AbstractBase\Models\LoyaltyRecord;

/**
 * Class Wallet
 * @package Marktic\Loyalty\Wallets\Models
 *
 * @property int $points the total of the approved transactions
 */
class Wallet extends LoyaltyRecord
{
    use RecordHasMetadataTrait;
}
