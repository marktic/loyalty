<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Tests\PointTransactions\Actions;

use Marktic\Loyalty\PointTransactions\Actions\SyncReferencePoints;
use Marktic\Loyalty\PointTransactions\Enums\TransactionStatus;
use Marktic\Loyalty\PointValues\Actions\ManagePointValue;
use Marktic\Loyalty\Tests\DatabaseTestCase;
use Marktic\Loyalty\Tests\Fixtures\Models\Events;
use Marktic\Loyalty\Tests\Fixtures\Models\People;
use Marktic\Loyalty\Tests\Fixtures\Models\Shifts;
use Marktic\Loyalty\Tests\Fixtures\Models\Slots;
use Marktic\Loyalty\Utility\LoyaltyModels;
use Marktic\Loyalty\Wallets\Actions\FindOrCreateWallet;

class SyncReferencePointsTest extends DatabaseTestCase
{
    public function test_adds_the_points_once_and_corrects_them_with_the_difference(): void
    {
        self::assertTrue($this->sync(10));
        self::assertFalse($this->sync(10));
        self::assertSame([10], $this->transactions());
        self::assertSame(10, $this->balance(5));

        $this->sync(15);
        $this->sync(0);
        self::assertFalse($this->sync(0));
        self::assertSame([10, 5, -15], $this->transactions());
        self::assertSame(0, $this->balance(5));

        $this->sync(15);
        self::assertSame(15, $this->balance(5));
    }

    public function test_moves_the_points_to_another_owner(): void
    {
        $this->sync(10);
        $this->sync(10, 6);

        self::assertSame(0, $this->balance(5));
        self::assertSame(10, $this->balance(6));
    }

    public function test_the_references_of_an_owner_share_the_wallet_of_the_tenant(): void
    {
        $this->sync(10);
        $this->sync(3, 5, 22);
        $this->sync(7, 5, 23, 2);

        self::assertSame(13, $this->balance(5));
        self::assertSame(7, $this->balance(5, 2));
    }

    public function test_takes_back_the_points_of_a_deleted_reference(): void
    {
        $this->sync(10);
        self::assertTrue(SyncReferencePoints::forKey('shifts', 21)->withContext('team')->handle(0));
        self::assertSame(0, $this->balance(5));
    }

    public function test_one_reference_gives_points_in_more_tenants(): void
    {
        $this->sync(10);
        $this->sync(4, 6, 21, 2);
        self::assertFalse($this->sync(10));
        self::assertSame(10, $this->balance(5));
        self::assertSame(4, $this->balance(6, 2));

        $this->sync(0);
        self::assertSame(0, $this->balance(5));
        self::assertSame(4, $this->balance(6, 2));

        $this->sync(10);
        SyncReferencePoints::forKey('shifts', 21)->withContext('team')->handle(0);
        self::assertSame(0, $this->balance(5));
        self::assertSame(0, $this->balance(6, 2));
    }

    public function test_nothing_is_created_without_points(): void
    {
        self::assertFalse($this->sync(0));
        self::assertNull($this->wallet(5));
    }

    public function test_reads_the_transaction_from_the_database(): void
    {
        $this->sync(10);
        $transaction = LoyaltyModels::pointTransactions()->findOneByParams([]);

        self::assertSame(TransactionStatus::Approved, $transaction->status);
        self::assertSame('Shift 21', $transaction->description);
        self::assertEquals($this->wallet(5)->id, $transaction->wallet_id);
    }

    public function test_texts_are_escaped(): void
    {
        SyncReferencePoints::for($this->item(Shifts::class, 21))
            ->toOwner($this->item(People::class, 5))
            ->inTenant($this->item(Events::class, 1))
            ->withDescription("It's 100% \\ \"ok\"?")
            ->handle(1);

        $transaction = LoyaltyModels::pointTransactions()->findOneByParams([]);
        self::assertSame("It's 100% \\ \"ok\"?", $transaction->description);
        self::assertNotSame('0000-00-00 00:00:00', (string) $transaction->getPropertyRaw('created_at'));
    }

    public function test_a_wallet_of_another_context_is_not_used(): void
    {
        $this->sync(10);
        $this->expectException(\LogicException::class);
        FindOrCreateWallet::for($this->item(People::class, 5))->inTenant($this->item(Events::class, 1))->withContext('main')->fetchOrCreate();
    }

    public function test_a_point_value_is_set_changed_and_removed(): void
    {
        $value = fn (int $tenant = 1, string $context = 'team') => ManagePointValue::for($this->item(Slots::class, 8))
            ->inTenant($this->item(Events::class, $tenant))
            ->withContext($context);

        self::assertNull($value()->points());
        $value()->save(10);
        $value()->save(12);
        self::assertSame(12, $value()->points());
        self::assertNull($value(2)->points());
        self::assertNull($value(1, 'main')->points());

        $value()->save(0);
        self::assertSame(0, $value()->points());
        $value()->save(null);
        self::assertNull($value()->points());
    }

    protected function sync(int $points, int $owner = 5, int $reference = 21, int $tenant = 1): bool
    {
        return SyncReferencePoints::for($this->item(Shifts::class, $reference))
            ->toOwner($this->item(People::class, $owner))
            ->inTenant($this->item(Events::class, $tenant))
            ->withContext('team')
            ->withDescription('Shift ' . $reference)
            ->handle($points);
    }

    protected function wallet(int $owner, int $tenant = 1)
    {
        return FindOrCreateWallet::for($this->item(People::class, $owner))
            ->inTenant($this->item(Events::class, $tenant))
            ->withContext('team')
            ->fetch();
    }

    protected function balance(int $owner, int $tenant = 1): int
    {
        return (int) $this->wallet($owner, $tenant)->points;
    }

    protected function transactions(): array
    {
        $points = [];
        foreach (LoyaltyModels::pointTransactions()->findByParams(['order' => [['id', 'asc']]]) as $transaction) {
            $points[] = (int) $transaction->points;
        }

        return $points;
    }
}
