<?php

declare(strict_types=1);

namespace Marktic\Loyalty\PointValues\Actions;

use Bytic\Actions\Action;
use LogicException;
use Marktic\Loyalty\AbstractBase\Actions\HasTenantAndContext;
use Marktic\Loyalty\AbstractBase\Actions\InsertsRows;
use Marktic\Loyalty\PointValues\Models\PointValue;
use Marktic\Loyalty\Utility\LoyaltyModels;
use Nip\Records\AbstractModels\Record;

/**
 * How many points a record is worth in a tenant.
 */
class ManagePointValue extends Action
{
    use HasTenantAndContext;
    use InsertsRows;

    final protected function __construct(protected Record $pointable)
    {
    }

    public static function for(Record $pointable): static
    {
        return new static($pointable);
    }

    public function fetch(): ?PointValue
    {
        return LoyaltyModels::pointValues()->findOneByParams(['where' => self::toWhere($this->values())]) ?: null;
    }

    /**
     * @return int|null null if no value was set
     */
    public function points(): ?int
    {
        $value = $this->fetch();

        return $value ? (int) $value->points : null;
    }

    /**
     * @param int|null $points null removes the value
     */
    public function save(?int $points): void
    {
        if ($points === null) {
            $this->fetch()?->delete();

            return;
        }

        self::insertRow(
            LoyaltyModels::pointValues(),
            $this->values() + ['points' => $points],
            '`points` = VALUES(`points`)'
        );
    }

    protected function values(): array
    {
        if (!(int) $this->pointable->id) {
            throw new LogicException('Only a saved record can have a point value.');
        }

        return $this->tenantValues() + [
            'pointable' => $this->pointable->getManager()->getMorphName(),
            'pointable_id' => (int) $this->pointable->id,
        ];
    }
}
