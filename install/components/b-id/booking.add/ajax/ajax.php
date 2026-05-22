<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

use Bid\Booking\Booking\Booking;
use Bitrix\Main\Loader;


if (!Loader::includeModule('bid.booking')) {
    ShowError("Module bid.booking is not installed");
    return;
}

if (CSite::InGroup(TENNIS_OPERATOR_USER_GROUP_IDS)) {

$arParams = array("IBLOCK_ID" => 4);

if (array_key_exists("ajax",$_REQUEST)) {

    if (array_key_exists("action",$_REQUEST)) {

        $action = $_REQUEST["action"];

        if (($action == "del") && array_key_exists("order_id",$_REQUEST)){

                if (CModule::IncludeModule('iblock')) {

                $id = $_REQUEST["order_id"];


                $arLoadProductArray = Array(
                    "ACTIVE" => "N",
                );

                $element = new CIBlockElement;
                $status = ($element->Update($id, $arLoadProductArray)) ? "success" : $element->LAST_ERROR;

                /*
                if (CIBlockElement::Delete($id)) {
                    $status = "success";
                }*/
            }
        }

        if ($action == "edit"){

            $data = $_REQUEST;

            if (array_key_exists("full_name", $_REQUEST) && array_key_exists("phone", $_REQUEST) &&
                array_key_exists("timestamp", $_REQUEST) && array_key_exists("section", $_REQUEST) &&
                array_key_exists("order_id", $_REQUEST)
            ) {

                $fullName  = $_REQUEST["full_name"];
                $timestamp = $_REQUEST["timestamp"];
                $phone     = $_REQUEST["phone"];
                $section   = $_REQUEST["section"];
                $orderID   = $_REQUEST["order_id"];
                $booked    = $_REQUEST["booked"];
                $payment   = $_REQUEST["payment"];
                $moreInfo  = $_REQUEST["more_info"];
                $paid      = $_REQUEST["paid"];
                $color      = $_REQUEST["color"];

                if (CModule::IncludeModule('iblock')) {

                    $props = array(
                        "FULL_NAME"          =>  $fullName,
                        "PHONE"              =>  $phone,
                        "STATUS"             =>  $booked == "y" ? 3 : 2,
                        "MORE_INFO"          =>  $moreInfo,
                        "PAID"               =>  $paid == "y" ?   4 : false,
                        "COLOR"              =>  $color,
                    );

                    CIBlockElement::SetPropertyValuesEx($orderID, $arParams["IBLOCK_ID"], $props);

                    $arLoadProductArray = Array(
                        "NAME" => "Бронь - " . $fullName,
                    );

                    $element = new CIBlockElement;
                    $status = ($element->Update($orderID, $arLoadProductArray)) ? "success" : $element->LAST_ERROR;

                }
            }
        }

        if ($_REQUEST["action"] == "info"){

            if (array_key_exists("order_id", $_REQUEST)) {

                if (CModule::IncludeModule('iblock')) {

                    $orderID = $_REQUEST["order_id"];

                    $arSelect = Array("ID", "NAME", "PROPERTY_FULL_NAME","PROPERTY_PHONE","PROPERTY_COLOR","PROPERTY_BOOKING_TIME_LEFT","PROPERTY_BOOKING_TIME_RIGHT","PROPERTY_PAID");
                    $arFilter = Array("IBLOCK_ID" => $arParams["IBLOCK_ID"], "ID" => $orderID, "ACTIVE"=>"Y");

                    if ($arProperty = CIBlockElement::GetList(Array(), $arFilter, false, false, $arSelect)->GetNext()) {

                        $status = "success";
                        $data = array(
                            "date_from"  => $arProperty["PROPERTY_BOOKING_TIME_LEFT_VALUE"],
                            "date_to"    => $arProperty["PROPERTY_BOOKING_TIME_RIGHT_VALUE"],
                            "price"      => $arProperty["PROPERTY_PRICE_VALUE"],
                            "color"      => $arProperty["PROPERTY_COLOR_VALUE"],
                            "full_name"  => $arProperty["PROPERTY_FULL_NAME_VALUE"],
                            "phone"      => $arProperty["PROPERTY_PHONE_VALUE"],
                            "access"     => ($USER->IsAdmin()) ? "full" : "truncated",
                        );
                    } else {
                        $status = "none";
                    }
                }
            }
        }

		// not used
        if ($action == "get_booking_for_handling"){

            if (CModule::IncludeModule('iblock')) {

                global $USER;

                $id = $_REQUEST["booking_id"];
                $arSelect = Array("MODIFIED_BY","ID", "NAME", "PROPERTY_FULL_NAME","PROPERTY_PHONE","PROPERTY_MORE_INFO","PROPERTY_PRICE","PROPERTY_PAYMENT_METHOD","PROPERTY_STATUS","PROPERTY_COLOR","PROPERTY_BOOKING_TIME_LEFT","PROPERTY_BOOKING_TIME_RIGHT","PROPERTY_PAID");

                $arFilter = Array(
                    "IBLOCK_ID" => $arParams["IBLOCK_ID"],
                    "ID" => $id,
                    "ACTIVE"=>"Y",
                    array(
                        "LOGIC" => "OR",
                        array("MODIFIED_BY" => $USER->GetID(), "PROPERTY_STATUS_VALUE" => "H"),
                        array("PROPERTY_STATUS_VALUE" => "N"),
                        array("PROPERTY_STATUS_VALUE" => "PAID_NOW"),
                    ),
                );

                if ($arElement = CIBlockElement::GetList(Array(), $arFilter, false, false, $arSelect)->GetNext()) {

                    if ($arElement["PROPERTY_STATUS_VALUE"] == "N" ||
                        $arElement["PROPERTY_STATUS_VALUE"] == "PAID_NOW" ||
                        ($arElement["PROPERTY_STATUS_VALUE"] == "H" &&
                            $arElement["MODIFIED_BY"] == $USER->GetID())
                    ) {

                        $status = "success";
                        $data = array(
                            "date_from"    => $arElement["PROPERTY_BOOKING_TIME_LEFT_VALUE"],
                            "date_to"  => $arElement["PROPERTY_BOOKING_TIME_RIGHT_VALUE"],
                            "price"      => $arElement["PROPERTY_PRICE_VALUE"],
                            "color"      => $arElement["PROPERTY_COLOR_VALUE"],
                            "booked"     => $arElement["PROPERTY_STATUS_VALUE"] == "P",
                            "full_name"  => $arElement["PROPERTY_FULL_NAME_VALUE"],
                            "phone"      => $arElement["PROPERTY_PHONE_VALUE"],
                            "more_info"  => $arElement["PROPERTY_MORE_INFO_VALUE"],
                            "paid"       => $arElement["PROPERTY_PAID_ENUM_ID"] == 958 ? "y" : "n" ,
                        );

                        if ($arElement["PROPERTY_STATUS_VALUE"] == "N" ||
                            $arElement["PROPERTY_STATUS_VALUE"] == "PAID_NOW"
                        ){

                            $arProps = array(
                                "STATUS" => "2",
                            );

                            CIBlockElement::SetPropertyValuesEx($id, $arParams["IBLOCK_ID"], $arProps);

                            $element = new CIBlockElement;

                            $arFields = Array(
                                "MODIFIED_BY"    => $USER->GetID(),
                            );

                            $res = $element->Update($id, $arFields);
                        }

                    } else{
                        $status = "busy";
                    }

                } else {
                    $status = "none";
                }
            }

        }

		// not used
        if ($action == "get_booking_list_for_handling"){

            CModule::IncludeModule("iblock");
            global $USER;

            $sections = $_REQUEST["sections"];

            $arSections = array();

            if (!empty($sections)){

                $arFilter = Array('IBLOCK_ID'=>4, 'GLOBAL_ACTIVE'=>'Y', "ID" => $sections);
                $db_list = CIBlockSection::GetList(Array($by=>$order), $arFilter, false);

                while($ar_result = $db_list->GetNext()) {

                    $arSections[$ar_result["ID"]] = array(
                        "id"    => $ar_result["ID"],
                        "name"  => $ar_result["NAME"],
                        "items" => array(),
                    );
                }

                $arOrder = array(array("STATUS","desc"),"name");
                $arSelect = Array("ID", "NAME", "PROPERTY_FULL_NAME","PROPERTY_PHONE","IBLOCK_SECTION_ID","MODIFIED_BY","PROPERTY_STATUS");
                $arFilter = Array(
                    "IBLOCK_ID" => 4,
                    "ACTIVE"=> "Y",
                    "SECTION_ID" => $sections,
                     array(
                         "LOGIC" => "OR",
                         array("MODIFIED_BY" => $USER->GetID(), "PROPERTY_STATUS_VALUE" => "H"),
                         array("PROPERTY_STATUS_VALUE" => "N"),
                         array("PROPERTY_STATUS_VALUE" => "PAID_NOW"),
                     ),
                );

                $db_list  = CIBlockElement::GetList(Array("id"), $arFilter, false, false, $arSelect);

                while($ar_result = $db_list->GetNext()) {

                    $arSections[$ar_result["IBLOCK_SECTION_ID"]]["items"][$ar_result["ID"]] = array(

                        "id"     => $ar_result["ID"],
                        "name"   => $ar_result["NAME"],
                        "status" => $ar_result["PROPERTY_STATUS_VALUE"],
                    );

                }
            }

            $status = "success";
            $data = $arSections;

        }

        echo json_encode(array("status" => $status, "data" => $data));
    }

}
}