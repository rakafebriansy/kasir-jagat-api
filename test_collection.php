<?php
require 'vendor/autoload.php';

use Illuminate\Support\Collection;

$stocks = new Collection([
    (object)['item_id' => 'a1cf7201-142b-4e77-a59d-83b349c1d0bb', 'quantity' => 50],
    (object)['item_id' => 'a1cf716f-faac-4d1f-afc9-79b8942e4740', 'quantity' => 100],
]);

$grouped = $stocks->groupBy(function($s) {
    return $s->item_id;
});

var_dump($grouped->has('a1cf7201-142b-4e77-a59d-83b349c1d0bb'));
