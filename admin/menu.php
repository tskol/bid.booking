<?php
if($APPLICATION->GetGroupRight("bid.booking") > "D") {
    if(\Bitrix\Main\ModuleManager::isModuleInstalled('bid.booking'))
    {
        IncludeModuleLangFile(__FILE__);

        $aMenu = array(
            "parent_menu" => "global_menu_services",
            "section" => "bid.booking",
            "sort" => 80,
            "text" => GetMessage("Bid.BOOKING_MENU_MAIN"),
            "title" => GetMessage("Bid.BOOKING_MENU_MAIN_TITLE"),
            "icon" => "bid.booking_menu_icon",
            "page_icon" => "bid.booking_page_icon",
            "module_id" => "bid.booking",
            "items_id" => "menu_bid.booking",
            "items" => array(),
        );

        $aMenu['items'][] = array(
            "url" => "bid.booking_prices.php?lang=".LANGUAGE_ID,
            "more_url" => array("bid.booking_prices_edit.php?lang=".LANGUAGE_ID),
            "text" => GetMessage("Bid.BOOKING_PRICE_ALT"),
            "title" => GetMessage("Bid.BOOKING_PRICE_ALT"),
        );

        return $aMenu;
    }
}
return false;

