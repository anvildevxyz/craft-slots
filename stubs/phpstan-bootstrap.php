<?php

namespace anvildev\slots\elements;

if (!interface_exists(_ReservationPurchasable::class, false)) {
    interface _ReservationPurchasable
    {
    }
}

// Craft 6 registers the legacy craft\* class names at app boot. PHPStan never
// boots the app, so register them here.
if (class_exists(\CraftCms\Yii2Adapter\ClassAliases::class)) {
    (new \CraftCms\Yii2Adapter\ClassAliases())->register();
}
