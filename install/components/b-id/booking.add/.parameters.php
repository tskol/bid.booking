<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

if(!CModule::IncludeModule("iblock"))
    return;

$arIBlockType = CIBlockParameters::GetIBlockTypes();

$arIBlock = array();
$rsIBlock = CIBlock::GetList(Array("sort" => "asc"), Array("TYPE" => $arCurrentValues["IBLOCK_TYPE"], "ACTIVE"=>"Y"));
while($arr=$rsIBlock->Fetch())
    $arIBlock[$arr["ID"]] = "[".$arr["ID"]."] ".$arr["NAME"];

$arProperty = array();
$arProperty_N = array();
$arProperty_X = array();
if (0 < intval($arCurrentValues["IBLOCK_ID"]))
{
    $rsProp = CIBlockProperty::GetList(Array("sort"=>"asc", "name"=>"asc"), Array("IBLOCK_ID"=>$arCurrentValues["IBLOCK_ID"], "ACTIVE"=>"Y"));
    while ($arr=$rsProp->Fetch())
    {
        $code = $arr["CODE"];
        $label = "[".$arr["CODE"]."] ".$arr["NAME"];

        if($arr["PROPERTY_TYPE"] != "F")
            $arProperty[$code] = $label;

        if($arr["PROPERTY_TYPE"]=="N")
            $arProperty_N[$code] = $label;

        if($arr["PROPERTY_TYPE"]!="F")
        {
            if($arr["MULTIPLE"] == "Y")
                $arProperty_X[$code] = $label;
            elseif($arr["PROPERTY_TYPE"] == "L")
                $arProperty_X[$code] = $label;
            elseif($arr["PROPERTY_TYPE"] == "E" && $arr["LINK_IBLOCK_ID"] > 0)
                $arProperty_X[$code] = $label;
        }
    }
}

$arComponentParameters = array(
    "GROUPS" => array(
        "PRICES" => array(
            "NAME" => GetMessage("BXD_BOOKING_PRICES"),
        ),
    ),
    "PARAMETERS" => array(
        "IBLOCK_TYPE" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("IBLOCK_TYPE"),
            "TYPE" => "LIST",
            "VALUES" => $arIBlockType,
            "REFRESH" => "Y",
        ),
        "IBLOCK_ID" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("IBLOCK_IBLOCK"),
            "TYPE" => "LIST",
            "ADDITIONAL_VALUES" => "Y",
            "VALUES" => $arIBlock,
            "REFRESH" => "N",
        ),
        "UPPER_LIMIT" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("BXD_BOOKING_UPPER_LIMIT"),
            "TYPE" => "STRING",
            "ADDITIONAL_VALUES" => "N",
            "DEFAULT" => 32,
        ),
        "LOWER_LIMIT" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("BXD_BOOKING_LOWER_LIMIT"),
            "TYPE" => "STRING",
            "ADDITIONAL_VALUES" => "N",
            "DEFAULT" => 7,
        ),
        "TIME_QUOTA" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("BXD_BOOKING_TIME_QUOTA"),
            "TYPE" => "STRING",
            "DEFAULT" => 32,
        ),
        "COUNT_DAY" => array(
            "PARENT" => "BASE",
            "NAME" => GetMessage("BXD_BOOKING_COUNT_DAY"),
            "TYPE" => "STRING",
            "DEFAULT" => 10,
        ),
        "CACHE_TIME"  =>  array("DEFAULT"=>36000000),
        "CACHE_GROUPS" => array(
            "PARENT" => "CACHE_SETTINGS",
            "NAME" => GetMessage("CP_BCT_CACHE_GROUPS"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ),
    ),
);
?>