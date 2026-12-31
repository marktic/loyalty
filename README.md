# loyalty
loyalty repo

#### Usage
Every row has a tenant (a record of the application) and a context (a text, such as the section of the application).

```php
// How many points a record is worth. null removes the value
ManagePointValue::for($shift)->inTenant($event)->withContext('team')->save(10);
$points = ManagePointValue::for($shift)->inTenant($event)->withContext('team')->points();

// The wallet of an owner. There is one for each owner in a tenant
$wallet = FindOrCreateWallet::for($person)->inTenant($event)->withContext('team')->fetchOrCreate();

// The reference is worth 10 points for the owner. It can run any number of times: it only adds the difference
SyncReferencePoints::for($volunteerShift)->toOwner($person)->inTenant($event)->withContext('team')
    ->withDescription('Start area, 30 May')->handle(10);

// Takes the points back, with a negative transaction. With inTenant(), only the ones in that tenant
SyncReferencePoints::for($volunteerShift)->withContext('team')->handle(0);
```

One reference can give points in more tenants: call `SyncReferencePoints` for each of them.

`mkt_loyalty_wallets.points` is the total of the approved transactions. Use the actions and not `insert()`, because the
save of the ORM writes 0 as NULL.

#### Tests
The tests of the actions need a MySQL database with the loyalty tables, only for them:
`LOYALTY_TEST_MYSQL_DATABASE=loyalty_test vendor/bin/phpunit`. They are skipped without it.

#### Inspiration
* https://github.com/miracuthbert/laravel-royalty
* https://github.com/Trexology/laravel-pointable 
* https://gitlab.com/prakashrestha/multi-loyalty
* https://github.com/qcod/laravel-gamify
* 