<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

$APPLICATION->IncludeComponent(
	"b-id:booking.add",
	"",
	Array(
		"AJAX_MODE" => "Y",
		"IBLOCK_TYPE" => "bxd_type",
		"IBLOCK_ID" => "#IBLOCK_ID#",
		"UPPER_LIMIT" => "23",
		"LOWER_LIMIT" => "7",
		"TIME_QUOTA" => "32", 
		"COUNT_DAY" => "10",  
		"CACHE_TYPE" => "N",
		"CACHE_TIME" => "3600",
		"CACHE_GROUPS" => "N"
	)
);