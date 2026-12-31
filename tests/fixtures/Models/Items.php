<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Tests\Fixtures\Models;

use Nip\Records\RecordManager;

/**
 * Stands for the records of an application, which have no table in the tests
 */
abstract class Items extends RecordManager
{
    public const TABLE = '';

    public function getModel()
    {
        return Item::class;
    }

    public function getTable()
    {
        return static::TABLE;
    }

    public function getPrimaryKey()
    {
        return 'id';
    }

    public function getNew($data = [])
    {
        $record = new Item();
        $record->setManager($this);

        return $record;
    }
}
