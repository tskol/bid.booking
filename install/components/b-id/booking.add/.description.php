<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

$arComponentDescription = array(
	"NAME" => GetMessage("BXD_BOOKING_TITLE"),
	"DESCRIPTION" => GetMessage("BXD_BOOKING_DESCRIPTION"),
	//"ICON" => "/images/cat_all.gif",
	"CACHE_PATH" => "Y",
	"SORT" => 1000,
	"PATH" => array(
		"ID" => "content",
		"CHILD" => array(
			"ID" => "booking",
			"NAME" => GetMessage("BXD_BOOKING_TITLE"),
			"SORT" => 30,
		)
	),
);

?>