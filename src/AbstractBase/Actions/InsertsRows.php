<?php

declare(strict_types=1);

namespace Marktic\Loyalty\AbstractBase\Actions;

use Nip\Records\RecordManager;

/**
 * The save of the ORM writes 0 as NULL and fills the created_at column with an empty date, so the rows with points are
 * written with only the columns that have a value.
 */
trait InsertsRows
{
    /**
     * @param array<string, int|string> $values
     * @param string $onDuplicate the assignments made if the row exists
     */
    protected static function insertRow(RecordManager $manager, array $values, string $onDuplicate = ''): void
    {
        $adapter = $manager->getDB()->getAdapter();
        $manager->getDB()->execute(sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)%s',
            $manager->getTable(),
            implode('`, `', array_keys($values)),
            implode(', ', array_map(
                static fn ($value) => is_int($value) ? (string) $value : "'" . $adapter->cleanData($value) . "'",
                $values
            )),
            $onDuplicate === '' ? '' : ' ON DUPLICATE KEY UPDATE ' . $onDuplicate
        ));
    }
}
