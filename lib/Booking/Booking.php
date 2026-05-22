<?php
namespace Bid\Booking\Booking;

use CModule;
use CAgent;
use CIBlockElement;
use CEvent;

class Booking
{
    private static array $arPrices = [];
    private static $calculate;

    // -----------------------
    // Инициализация цен
    // -----------------------
    public static function setPrices(array $arPrices): void
    {
		//print_r($arPrices);
        self::$arPrices = [];
        self::addPrices($arPrices);
        self::$arPrices = array_reverse(self::$arPrices);
    }

    public static function addPrice(array $arPrice): void
    {
        if (self::checkArrayPrice($arPrice)) {
            if (!isset($arPrice["CORRECTION"]) || !is_bool($arPrice["CORRECTION"])) {
                $arPrice["CORRECTION"] = false;
            }
            self::$arPrices[] = $arPrice;
        }
    }

    public static function addPrices(array $arPrices): void
    {
        foreach ($arPrices as $price) {
            self::addPrice($price);
        }
    }

	public static function getClassByStatus($status) {
		switch($status){
			case "NA":  return "not-available";
			default : return $status;
		}
	}

    // -----------------------
    // Получение цены по timestamp
    // -----------------------
    public static function getPriceByTimestamp(int $timestamp, $weekDay = false, $hour = false, $sectionId=0)
    {
        if (!self::$calculate) {
            CModule::IncludeModule('bid.booking');
            self::$calculate = new \Bid\Booking\Admin\Calculate(SITE_ID);
        }
        return self::$calculate->getPriceByTimestamp($timestamp, $sectionId);

        // Альтернатива через $arPrices (если не используем Admin\Calculate)
        // if (!$weekDay) $weekDay = (int)date("N", $timestamp);
        // if (!$hour) $hour = (int)date("G", $timestamp);
        // $price = false;
        // foreach (self::$arPrices as $arPrices) { ... }
        // return $price;
    }

    // -----------------------
    // Агенты для проверки и удаления заказов
    // -----------------------
    public static function checkPaidNewOrder(int $orderId): void
    {
        CModule::IncludeModule('iblock');

        $arSelect = ["ID"];
        $arFilter = [
            "ID" => $orderId,
            "IBLOCK_ID" => BOOKING_IBLOCK_ID,
            "!PROPERTY_PAID" => 958,
            "ACTIVE" => "Y",
        ];

        $dbElement = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
        if ($arElement = $dbElement->GetNext()) {
            $element = new CIBlockElement;
            $element->Update($arElement["ID"], ["ACTIVE" => "N"]);
        }
    }

    public static function removeOverdueAgent(): string
    {
        CModule::IncludeModule('iblock');

        $arSelect = ["ID"];
        $arFilter = [
            "IBLOCK_ID" => 3,
            "PROPERTY_STATUS" => 1,
            "!PROPERTY_PAID_VALUE" => "P",
            "ACTIVE" => "Y",
            [
                "LOGIC" => "OR",
                "<=PROPERTY_BOOKING_TIME_LEFT" => time() + 86400 + 25200 + 1,
                "<=DATE_CREATE" => [false, ConvertTimeStamp((time() + 25200) - 86400, "FULL")]
            ],
        ];

        $dbElements = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
        while ($arElement = $dbElements->GetNext()) {
            $element = new CIBlockElement;
            $element->Update($arElement["ID"], ["ACTIVE" => "N"]);
        }

        return __CLASS__ . "::removeOverdueAgent();";
    }

    // -----------------------
    // Внутренние приватные методы проверки цен
    // -----------------------
    private static function checkSingleArrayPrice(array $arPrice): bool
    {
        return isset($arPrice["PRICE_LIST"], $arPrice["TYPE"]) &&
               ($arPrice["TYPE"] === "A" ||
                (($arPrice["TYPE"] === "P" || $arPrice["TYPE"] === "D") &&
                 !empty($arPrice["DATE"])));
    }

    private static function checkMultiplyArrayPrice(array $arPrice): bool
    {
        if (!isset($arPrice["PRICE_LIST"], $arPrice["CONDITIONS"])) return false;

        foreach ($arPrice["CONDITIONS"] as $cond) {
            if (!(isset($cond["TYPE"]) && strlen($cond["TYPE"]) > 0 &&
                  isset($cond["DATE"]) && !empty($cond["DATE"]))) {
                return false;
            }
        }

        return true;
    }

    private static function checkArrayPrice(array $arPrice): bool
    {
        return (!empty($arPrice["MULTIPLY"]) && $arPrice["MULTIPLY"])
            ? self::checkMultiplyArrayPrice($arPrice)
            : self::checkSingleArrayPrice($arPrice);
    }

    private static function checkEntryInTimeInterval(string $type, int $time, array $date): bool
    {
        switch ($type) {
            case "P":
                $tsFrom = strtotime($date["FROM"]);
                $tsTo = strtotime($date["TO"]);
                return $tsFrom <= $time && $time < $tsTo;
            case "D":
                $tsFrom = strtotime($date["FROM"]);
                $tsTo = strtotime($date["TO"]) + 86400;
                return $tsFrom <= $time && $time < $tsTo;
            case "A":
                return true;
            default:
                return false;
        }
    }

    private static function getPriceOfTime(array $arPriceList, int $weekDay, int $hour)
    {
        if (isset($arPriceList["REFERENCE"])) {
            $gid = $arPriceList["REFERENCE"][$weekDay] ?? 0;
            $arGroup = $arPriceList["GROUPS"][$gid] ?? [];
        } else {
            $arGroup = $arPriceList;
        }

        $price = false;
        foreach ($arGroup["TIMING"] as $timing) {
            if ($timing["DATE_FROM"] <= $hour && $hour < $timing["DATE_TO"]) {
                $price = $timing["PRICE"];
            }
        }

        return $price;
    }
}
