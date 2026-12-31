<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Wallets\Actions;

use Bytic\Actions\Action;
use LogicException;
use Marktic\Loyalty\AbstractBase\Actions\HasTenantAndContext;
use Marktic\Loyalty\AbstractBase\Actions\InsertsRows;
use Marktic\Loyalty\Utility\LoyaltyModels;
use Marktic\Loyalty\Wallets\Models\Wallet;
use Nip\Records\AbstractModels\Record;

/**
 * The wallet of an owner in a tenant.
 */
class FindOrCreateWallet extends Action
{
    use HasTenantAndContext;
    use InsertsRows;

    final protected function __construct(protected Record $owner)
    {
    }

    public static function for(Record $owner): static
    {
        return new static($owner);
    }

    public function fetch(): ?Wallet
    {
        return LoyaltyModels::wallets()->findOneByParams(['where' => self::toWhere($this->values())]) ?: null;
    }

    public function fetchOrCreate(): Wallet
    {
        $wallet = $this->fetch();
        if ($wallet) {
            return $wallet;
        }

        // Another request can create it meanwhile
        self::insertRow(LoyaltyModels::wallets(), $this->values() + ['points' => 0], '`id` = `id`');

        // An owner has only one wallet in a tenant, whatever the context is
        return $this->fetch() ?? throw new LogicException('The owner has a wallet in this tenant for another context.');
    }

    protected function values(): array
    {
        if (!(int) $this->owner->id) {
            throw new LogicException('Only a saved record can own a wallet.');
        }

        return $this->tenantValues() + [
            'owner' => $this->owner->getManager()->getMorphName(),
            'owner_id' => (int) $this->owner->id,
        ];
    }
}
