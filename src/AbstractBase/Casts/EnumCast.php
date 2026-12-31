<?php

declare(strict_types=1);

namespace Marktic\Loyalty\AbstractBase\Casts;

use BackedEnum;
use ByTIC\DataObjects\Casts\CastsAttributes;

/**
 * Casts a column to a string enum: `$this->addCast('status', EnumCast::class . ':' . TransactionStatus::class)`.
 */
class EnumCast implements CastsAttributes
{
    /**
     * @param class-string<BackedEnum> $enum
     */
    public function __construct(protected string $enum)
    {
    }

    public function get($model, $key, $value, $attributes): ?BackedEnum
    {
        return $value instanceof BackedEnum ? $value : $this->enum::tryFrom((string) $value);
    }

    public function set($model, $key, $value, $attributes): array
    {
        return [$key => $value instanceof BackedEnum ? $value->value : $value];
    }
}
