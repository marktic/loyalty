<?php

declare(strict_types=1);

namespace Marktic\Loyalty\PointTransactions\Actions;

use Bytic\Actions\Action;
use LogicException;
use Marktic\Loyalty\AbstractBase\Actions\HasTenantAndContext;
use Marktic\Loyalty\AbstractBase\Actions\InsertsRows;
use Marktic\Loyalty\PointTransactions\Enums\TransactionStatus;
use Marktic\Loyalty\Utility\LoyaltyModels;
use Marktic\Loyalty\Wallets\Actions\FindOrCreateWallet;
use Marktic\Loyalty\Wallets\Models\Wallet;
use Nip\Records\AbstractModels\Record;
use Throwable;

/**
 * Makes the approved transactions of a reference add up to a number of points, in the wallet of one owner.
 *
 * Transactions are never changed or deleted. If the total is different, a transaction with the difference is added, so
 * the action can run any number of times. The points that the reference gave to other owners are taken back, so it can
 * also move to another owner.
 *
 * With a tenant, only the points in that tenant are counted and corrected, so one reference can give points in more
 * tenants, with one call for each. Without a tenant, handle(0) takes back the points from all of them.
 *
 * It counts all the approved transactions of the reference in the context. Use another context for a separate bonus.
 * It opens its own transaction on the loyalty connection, so do not call it inside another one on that connection.
 */
class SyncReferencePoints extends Action
{
    use HasTenantAndContext;
    use InsertsRows;

    protected ?Record $owner = null;

    protected string $description = '';

    final protected function __construct(protected string $reference, protected int $referenceId)
    {
        if ($reference === '' || $referenceId < 1) {
            throw new LogicException('Only a saved record can be the reference of a transaction.');
        }
    }

    public static function for(Record $reference): static
    {
        return new static($reference->getManager()->getMorphName(), (int) $reference->id);
    }

    /**
     * For a record that was deleted
     */
    public static function forKey(string $reference, int $referenceId): static
    {
        return new static($reference, $referenceId);
    }

    public function toOwner(Record $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function withDescription(string $description): static
    {
        $this->description = mb_substr($description, 0, 255);

        return $this;
    }

    /**
     * @param int $points 0 takes back the points, and needs no owner
     * @return bool if something changed
     */
    public function handle(int $points): bool
    {
        $target = $points !== 0 ? $this->wallet() : null;
        $wallets = array_keys($this->totals());
        if ($target) {
            $wallets[] = (int) $target->id;
        }
        if (!$wallets) {
            return false;
        }

        $changed = false;
        $connection = LoyaltyModels::wallets()->getDB();
        $connection->execute('START TRANSACTION');
        try {
            // The totals are read after the lock, so two requests can not add the same difference
            $connection->execute(sprintf(
                'SELECT `id` FROM `%s` WHERE `id` IN (%s) ORDER BY `id` FOR UPDATE',
                LoyaltyModels::wallets()->getTable(),
                implode(',', array_unique($wallets))
            ));
            $totals = $this->totals() + ($target ? [(int) $target->id => 0] : []);
            foreach ($totals as $walletId => $total) {
                $expected = $target && $walletId === (int) $target->id ? $points : 0;
                if ($expected !== $total) {
                    $this->add($walletId, $expected - $total);
                    $changed = true;
                }
            }
            $connection->execute('COMMIT');
        } catch (Throwable $exception) {
            $connection->execute('ROLLBACK');
            throw $exception;
        }

        return $changed;
    }

    protected function wallet(): Wallet
    {
        if (!$this->owner) {
            throw new LogicException('Points need an owner. Call toOwner() first.');
        }

        return FindOrCreateWallet::for($this->owner)
            ->inTenant($this->tenant ?? throw new LogicException('Points need a tenant. Call inTenant() first.'))
            ->withContext($this->context)
            ->fetchOrCreate();
    }

    /**
     * @return array<int, int> the approved points of the reference, by the id of the wallet
     */
    protected function totals(): array
    {
        $query = LoyaltyModels::pointTransactions()->newQuery();
        $query->setCols('wallet_id', 'points');
        $values = ($this->tenant ? $this->tenantValues() : []) + $this->referenceValues();
        foreach (self::toWhere($values + ['status' => TransactionStatus::Approved->value]) as $where) {
            $query->where(...$where);
        }

        $totals = [];
        foreach ($query->execute()->fetchResults() as $row) {
            $totals[(int) $row['wallet_id']] = ($totals[(int) $row['wallet_id']] ?? 0) + (int) $row['points'];
        }

        return $totals;
    }

    protected function add(int $walletId, int $points): void
    {
        $wallets = LoyaltyModels::wallets();
        $wallet = $wallets->findOneByParams(['where' => [['`id` = ?', $walletId]]]);

        self::insertRow(LoyaltyModels::pointTransactions(), $this->referenceValues() + [
            'tenant' => (string) $wallet->tenant,
            'tenant_id' => (int) $wallet->tenant_id,
            'wallet_id' => $walletId,
            'points' => $points,
            'description' => $this->description,
            'status' => TransactionStatus::Approved->value,
        ]);

        $wallets->getDB()->execute(sprintf(
            'UPDATE `%s` SET `points` = COALESCE(`points`, 0) + (%d) WHERE `id` = %d',
            $wallets->getTable(),
            $points,
            $walletId
        ));
    }

    protected function referenceValues(): array
    {
        return [
            'reference' => $this->reference,
            'reference_id' => $this->referenceId,
            'context' => $this->context,
        ];
    }
}
