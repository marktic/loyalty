<?php

declare(strict_types=1);

namespace Marktic\Loyalty\AbstractBase\Actions;

use LogicException;
use Nip\Records\AbstractModels\Record;

/**
 * The tenant and the context that every loyalty row has. The context separates the parts of an application that use the
 * same tenant.
 */
trait HasTenantAndContext
{
    protected ?Record $tenant = null;

    protected string $context = 'default';

    public function inTenant(Record $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function withContext(string $context): static
    {
        $this->context = $context;

        return $this;
    }

    /**
     * @return array{tenant: string, tenant_id: int, context: string}
     */
    protected function tenantValues(): array
    {
        if (!$this->tenant || !(int) $this->tenant->id) {
            throw new LogicException(static::class . ' needs a saved tenant. Call inTenant() first.');
        }

        return [
            'tenant' => $this->tenant->getManager()->getMorphName(),
            'tenant_id' => (int) $this->tenant->id,
            'context' => $this->context,
        ];
    }

    /**
     * @param array<string, int|string> $values
     */
    protected static function toWhere(array $values): array
    {
        $where = [];
        foreach ($values as $column => $value) {
            $where[] = ["`$column` = ?", $value];
        }

        return $where;
    }
}
