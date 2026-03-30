<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Modules\Core\Providers\CoreServiceProvider::class,
    App\Modules\Partner\Providers\PartnerServiceProvider::class,
    App\Modules\MasterData\Providers\MasterDataServiceProvider::class,
    App\Modules\Inventory\Providers\InventoryServiceProvider::class,
    App\Modules\Sales\Providers\SalesServiceProvider::class,
];
