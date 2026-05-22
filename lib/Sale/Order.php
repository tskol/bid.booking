<?php
namespace Bid\Booking\Sale;

use Bid\Booking\Booking\Booking;
use CIBlockElement;
use CEvent;
use CModule;
use CUser;

class Order
{
    /**
     * Отмечает заказ как оплаченный
     * @param int $id
     */
    public static function payOrder(int $id): void
    {
        if (!CModule::IncludeModule('iblock')) {
            return;
        }
		$paidId = 0;
		$enumRes = CIBlockProperty::GetPropertyEnum("PAID", array(), array("IBLOCK_ID" => BOOKING_IBLOCK_ID));
		while($enum = $enumRes->GetNext())
		{
			if($enum["VALUE"] == "Y") {
				$paidId = $enum["ID"];
				break;
			}
		}
		if ($paidId<=0){
			return;
		}
		
        // Устанавливаем свойства заказа
        CIBlockElement::SetPropertyValuesEx($id, false, [
            "PAID" => $paidId, // значение "Y"
        ]);

        // Получаем email пользователя
        $dbProp = CIBlockElement::GetProperty(BOOKING_IBLOCK_ID, $id, "sort", "asc", ["CODE" => "USER_ID"]);
        $email = false;

        if ($arProp = $dbProp->GetNext()) {
            global $USER;
            if ($arProp['VALUE'] == $USER->GetID()) {
                $email = $USER->GetEmail();
            } elseif (!empty($arProp['VALUE'])) {
                $arFilter = ["ID" => $arProp['VALUE'], ["FIELDS" => ["EMAIL"]]];
                $arUsers = CUser::GetList(($by = "id"), ($order = "asc"), $arFilter)->Fetch();
                $email = $arUsers["EMAIL"] ?? false;
            }
        }

        // if ($email) {
            // $arEventFields = [
                // "BOOKING_ID" => $id,
                // "BOOKING_DATE" => date("d.m.Y"),
                // "EMAIL" => $email,
            // ];

            // CEvent::Send("Bid__BOOKING_PAID", SITE_ID, $arEventFields);
        // }
    }

    /**
     * Проверяет, оплачен ли заказ
     * @param int $id
     * @return bool
     */
    public static function isPaid(int $id): bool
    {
        if (!CModule::IncludeModule('iblock')) {
            return false;
        }

        $arProp = CIBlockElement::GetProperty(BOOKING_IBLOCK_ID, $id, "sort", "asc", ["CODE" => "PAID"])->Fetch();
        return is_array($arProp) && ($arProp["VALUE_ENUM"] ?? '') === "Y";
    }
}
