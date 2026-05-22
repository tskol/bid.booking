<?php
namespace Bid\Booking\Event;

use Bid\Booking\Booking\OrderAgent;
use CIBlockElement;
use CEvent;
use BXClearCache;

class IBlockEventHandler
{
    public static function onAfterIBlockElementAddHandler(array &$arFields): void
    {

        if (($arFields["ID"] ?? 0) > 0 &&
            ($arFields["IBLOCK_ID"] ?? 0) == BOOKING_IBLOCK_ID 
        ) {
            OrderAgent::addCheckPaidAgent($arFields["ID"]);
        }
    }

    public static function onAfterIBlockElementUpdateHandler(array &$arFields): void
    {
        if (($arFields["RESULT"] ?? false) &&
            CIBlockElement::GetIBlockByID($arFields["ID"] ?? 0) == BOOKING_IBLOCK_ID
        ) {
            BXClearCache(true, SITE_ID . "/Bid/booking.add/");
            BXClearCache(true, SITE_ID . "/Bid/booking.edit/");
            BXClearCache(true, SITE_ID . "/Bid/booking/");
        }
    }

    public static function registerEvents(): void
    {
        AddEventHandler("iblock", "OnAfterIBlockElementAdd", [self::class, "onAfterIBlockElementAddHandler"]);
        AddEventHandler("iblock", "OnAfterIBlockElementUpdate", [self::class, "onAfterIBlockElementUpdateHandler"]);
    }

    public static function unregisterEvents(): void
    {
        RemoveEventHandler("iblock", "OnAfterIBlockElementAdd", [self::class, "onAfterIBlockElementAddHandler"]);
        RemoveEventHandler("iblock", "OnAfterIBlockElementUpdate", [self::class, "onAfterIBlockElementUpdateHandler"]);
    }
}
