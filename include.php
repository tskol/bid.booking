<?php
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;

IncludeModuleLangFile(__FILE__);

$moduleId = 'bid.booking';


// consts of module
if (!defined('BOOKING_IBLOCK_ID')) define('BOOKING_IBLOCK_ID', 99);

$iblocks = unserialize(    Option::get('bid.booking', 'IBLOCKS', 'a:0:{}'),    ['allowed_classes' => false]	);
if (!is_array($iblocks)) $iblocks = [];

if (!defined('BOOKING_IBLOCK_ID')) {
    define('BOOKING_IBLOCK_ID', !empty($iblocks) ? intval($iblocks[0]) : 0);
}


$editGroups = unserialize(    Option::get($moduleId, 'EDIT_BOOKING_GROUPS', 'a:0:{}'),    ['allowed_classes' => false]	);
if (!is_array($editGroups)) $editGroups = [];

// add admin (ID = 1)
if (!in_array(1, $editGroups)) {
    $editGroups[] = 1;
}

if (!defined('TENNIS_OPERATOR_USER_GROUP_IDS')) {
    define('TENNIS_OPERATOR_USER_GROUP_IDS', $editGroups); // массив ID групп
}



// autoloads
Loader::registerAutoLoadClasses(
    $moduleId,
    [
        // events
        "Bid\\Booking\\Event\\IBlockEventHandler" => "lib/Event/IBlockEventHandler.php",

        // main
        "Bid\\Booking\\Booking\\Booking"   => "lib/Booking/Booking.php",

        // agents Booking
        "Bid\\Booking\\Booking\\OrderAgent"       => "lib/Booking/OrderAgent.php",

        // orders
        "Bid\\Booking\\Sale\\Order"               => "lib/Sale/Order.php",

        // personal type
        "Bid\\Booking\\UserType\\IBlockTimestampDate" => "lib/UserType/IBlockTimestampDate.php",
    ]
);
