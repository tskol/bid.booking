<?
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();
/** @var CBitrixComponent $this */
/** @var array $arParams */
/** @var array $arResult */
/** @var string $componentPath */
/** @var string $componentName */
/** @var string $componentTemplate */
/** @global CDatabase $DB */

use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use Bid\Booking\Booking\Booking;

global $DB;
global $USER;
global $APPLICATION;
global $CACHE_MANAGER;



class CBxdBookingAddComponent extends CBitrixComponent {
	
	private const MODULE_ID = 'bid.booking';
	
    public function onPrepareComponentParams($arParams) {
		
		if (!Loader::includeModule(self::MODULE_ID)) {
			ShowError("Module " . self::MODULE_ID . " is not installed");
			return;
		}

		if ($arParams['MODE']=='EDIT' && !CSite::InGroup(TENNIS_OPERATOR_USER_GROUP_IDS)) { 
			die ("Wrong user!");
			return false;
		}
		
		\Bitrix\Main\Loader::includeModule('iblock');
		
        if(!isset($arParams["CACHE_TIME"]))
            $arParams["CACHE_TIME"] = 3600;

        $arParams["IBLOCK_TYPE"];
        $arParams["IBLOCK_ID"] = intval($arParams["IBLOCK_ID"]);

        if (empty($arParams["ELEMENT_SORT_FIELD"]))
            $arParams["ELEMENT_SORT_FIELD"] = "sort";
        if (!preg_match('/^(asc|desc|nulls)(,asc|,desc|,nulls){0,1}$/i', $arParams["ELEMENT_SORT_ORDER"]))
            $arParams["ELEMENT_SORT_ORDER"] = "asc";
        if (empty($arParams["ELEMENT_SORT_FIELD2"]))
            $arParams["ELEMENT_SORT_FIELD2"] = "id";
        if (!preg_match('/^(asc|desc|nulls)(,asc|,desc|,nulls){0,1}$/i', $arParams["ELEMENT_SORT_ORDER2"]))
            $arParams["ELEMENT_SORT_ORDER2"] = "desc";

        $arParams["SECTION_URL"]=trim($arParams["SECTION_URL"]);
        $arParams["DETAIL_URL"]=trim($arParams["DETAIL_URL"]);

        $hasFilter = false;
        if(strlen($arParams["FILTER_NAME"])>0) {
            global ${$arParams["FILTER_NAME"]};
            $hasFilter = is_array(${$arParams["FILTER_NAME"]}) && !empty(${$arParams["FILTER_NAME"]});
        }

        $arParams["CACHE_FILTER"] = $arParams["CACHE_FILTER"]=="Y";
        if(!$arParams["CACHE_FILTER"] && $hasFilter)
            $arParams["CACHE_TIME"] = 0;

        $arParams['CACHE_GROUPS'] = trim($arParams['CACHE_GROUPS']);
        if ('N' != $arParams['CACHE_GROUPS'])
            $arParams['CACHE_GROUPS'] = 'Y';

        if (empty($arParams["TIME_QUOTA"])) {
            $arParams["TIME_QUOTA"] = 0;
        }

        if (empty($arParams["UNIT_OF_TIME"])) {
            $arParams["UNIT_OF_TIME"] = 1;
        }

        if (empty($arParams["COUNT_DAY"])) {
            $arParams["COUNT_DAY"] = 7;
        }

        return $arParams;
    }

    private function getAddFields(){

        $arFields = array(
            array("name" => "id",     "required" => false),
            array("name" => "full_name", "required" => true),
            array("name" => "timestamp", "required" => true),
            array("name" => "phone",     "required" => true),
            array("name" => "section",   "required" => true),
            array("name" => "payment",   "required" => false),
            array("name" => "more_info", "required" => false),
            array("name" => "email",     "required" => false),
            array("name" => "color",     "required" => false),
            array("name" => "paid",     "required" => false),
        );

        $arResult = array();

        foreach($arFields as $arField){

            $name = $arField["name"];
            $value = (isset($_REQUEST[$name])) ? $_REQUEST[$name] : false;

            if ($arField["required"]){

                if ($value !== false ) {
                    $arResult[$name] = $value;
                } else {
                    return false;
                }

            } else {
                $arResult[$name] = ($value !== false) ? $value : "";
            }
        }

        return $arResult;
    }

    private function add(){
		global $USER;
		
        $fields = $this->getAddFields();

        if ($fields !== false) {
			if ($this->arParams['AJAX_MODE']=='Y' && ((int)$fields["id"]>0)) {
				$arBooking = false;
			} else {
				$arSelect = array("ID");
				$arFilter = array(
					"IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
					"ACTIVE"    => "Y",
					array(
						"LOGIC" => "OR",
						array(
							"<=PROPERTY_BOOKING_TIME_LEFT"  => $fields['timestamp'],
							">=PROPERTY_BOOKING_TIME_RIGHT" => $fields['timestamp'] + 3600,
						),
						array(
							">PROPERTY_BOOKING_TIME_LEFT"  => $fields['timestamp'] ,
							"<PROPERTY_BOOKING_TIME_RIGHT" => $fields['timestamp'] + 3600,
						),
						array(
							">PROPERTY_BOOKING_TIME_LEFT"  => $fields['timestamp'],
							"<PROPERTY_BOOKING_TIME_LEFT"  => $fields['timestamp']+3600,
						),
						array(
							">PROPERTY_BOOKING_TIME_RIGHT"  => $fields['timestamp'],
							"<PROPERTY_BOOKING_TIME_RIGHT"  => $fields['timestamp'] + 3600,
						),
					),
					"SECTION_ID" => $fields['section'],
				);

				$arBooking = CIBlockElement::GetList(Array(), $arFilter, false, false, $arSelect)->Fetch();
			}

            if ($arBooking === false) {
                $element = new CIBlockElement;
                $price = Booking::GetPriceByTimestamp($fields['timestamp']);

                $regUser = false;
                $email = trim($fields["email"]);
				$phone = trim($fields["phone"]);

                if ($USER->IsAuthorized()){

                    $userId = $USER->GetID();
					$email = $USER->GetEmail();

                } else {

                    $userId = false;

                    if (!empty($email)){
                        $arFilter = array("EMAIL" => $email, array("FIELDS" => array("ID")));
                        $arUsers = CUser::GetList(($by="id"), ($order="asc"), $arFilter)->Fetch();
                        if (is_array($arUsers)) {
                            $userId = $arUsers["ID"];
                        }
                    }
					
                    if ($userId === false) {

                        $chars="qazxswedcvfrtgbnhyujmkiolp1234567890QAZXSWEDCVFRTGBNHYUJMKIOLP";
                        $max=10;
                        $size=StrLen($chars)-1;
                        $password="";
                        while($max--) {
                            $password.=$chars[rand(0,$size)];
                        }

                        $user = new CUser;
                        $arFields = Array(
                            "NAME"              => $fields['full_name'],
                            "LAST_NAME"         => "",
                            "EMAIL"             => $email ? $email : $phone,
                            "LOGIN"             => $email ? $email : $phone,
                            "LID"               => SITE_ID,
                            "ACTIVE"            => "Y",
                            "PASSWORD"          => $password,
                            "CONFIRM_PASSWORD"  => $password,
                            "PERSONAL_PHONE"    => $phone,
                        );

                        $userId = $user->Add($arFields);
                        if ($userId) {
                            $regUser = true;
							$USER->Authorize($userId);
						} else {
							//echo "Error reg: " . $user->LAST_ERROR; 
						}
                    }
                }

				$paidId = 0;
				if ($fields["paid"] == "y") {
					$enumRes = CIBlockProperty::GetPropertyEnum("PAID", array(), array("IBLOCK_ID" => $this->arParams["IBLOCK_ID"]));
					while($enum = $enumRes->GetNext())
					{
						if($enum["VALUE"] == "Y") {
							$paidId = $enum["ID"];
							break;
						}
					}
				}

                $props = array(
                    "FULL_NAME"          =>  $fields["full_name"],
                    "PHONE"              =>  $phone,
                    "BOOKING_TIME_LEFT"  =>  $fields["timestamp"],
                    "BOOKING_TIME_RIGHT" =>  $fields["timestamp"] + 3600,
                    "PRICE"              =>  $price,
                    "MORE_INFO"          =>  $fields["more_info"],
                    "USER_ID"            =>  $userId,
                    "COLOR"              =>  $fields["color"],
                    "PAID"               =>  $paidId,					
                );
				
                $arLoadProductArray = Array(
                    "IBLOCK_SECTION_ID" => $fields["section"],
                    "IBLOCK_ID"         => $this->arParams["IBLOCK_ID"],
                    "PROPERTY_VALUES"   => $props,
                    "NAME"              => GetMessage("BXD_BOOKING_BRON") . " - " . $fields["full_name"],
                    "ACTIVE"            => "Y",
                );

				//print_r($arLoadProductArray);
				//exit();

				if ($this->arParams['MODE']=='EDIT' && $fields["id"]>0) {
					$element->Update($fields["id"], $arLoadProductArray);
					$order_id = $fields["id"];
				} else {
					$order_id = $element->Add($arLoadProductArray);
				}

                if ($order_id){

                    $status = "success";

					date_default_timezone_set('UTC');

					$timeFrom = date("G:i d.m.Y", $fields["timestamp"]);
					$timeTo   = date("G:i d.m.Y", ($fields["timestamp"] + 3600));

					$arSelect = array("ID", "NAME");
					$arFilter = Array("ID" => $fields["section"], 'IBLOCK_ID'=> $this->arParams["IBLOCK_ID"], 'ACTIVE'=>'Y');
					$arSection = CIBlockSection::GetList(array("id"=>"asc"), $arFilter, false, $arSelect )->Fetch();

					if (is_array($arSection)){
						$sectionName = $arSection["NAME"];
					} else {
						$sectionName = "---";
					}

					$arEventFields = array(
						"BOOKING_ID"          => $order_id,
						"BOOKING_TIME_FROM"   => $timeFrom,
						"BOOKING_TIME_TO"     => $timeTo,
						"BOOKING_DATE"        => date("d.m.Y"),
						"EMAIL"               => $email,
						"CLIENT_EMAIL"        => $email,
						"FULL_NAME"           => $fields["full_name"],
						"PRICE"               => $price,
						"MORE_INFO"           => $fields["more_info"],
						"SECTION"             => $sectionName,
					);

                    if ($email !== false) {
                        if ($regUser){
                            $arEventFields["PASSWORD"] = $password;
                        }
						// to client on EMAIL
                        CEvent::Send("BITRIXOID__BOOKING_NEW", SITE_ID, $arEventFields);
					}
					
					// mails to operators
					$notifyEmails = Option::get(self::MODULE_ID, 'NOTIFY_EMAILS', '');
					$arEmails = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $notifyEmails)));
					if (!empty($arEmails)) {
						$arEventFields['EMAIL'] = implode(',', $arEmails); // all emails in one event
						CEvent::Send("BITRIXOID__BOOKING_NEW_ADMIN", SITE_ID, $arEventFields);
					}
					
					//to admin panel
					$this->notifyAdmins($arEventFields);

                    if (CModule::IncludeModule("Bid.sale")) {

                        ob_start();
                        CBirtixoidSalePaySystem::LoadPayment(1,
                            array(
                                "ID" => $order_id,
                                "PRICE" => $price,
                                "DATE_CREATE" => "",
                            ));

                        $paymentHtml = ob_get_clean();
                    } else {
                        $paymentHtml = "";
                    }

                    $data = array(
                        "order_id" => $order_id,
                        "payment_html" => $paymentHtml,
                        "reg" => $regUser,
                    );

                } else {
                    $status = "error";
					$data = (string)$element->LAST_ERROR;
                }
            } else {
                $status = "busy";
				$data   = GetMessage("BXD_BOOKING_BUSY"); 
            }
        } else {
            $status = "error";
            $data   = GetMessage("BXD_BOOKING_WRONGFIELDS"); 
        }

        return array(
          "status" => $status,
          "data"   => $data,
        );
    }

	public function notifyAdmins($arEventFields) {
		if ($arParams['MODE']=='EDIT' || CSite::InGroup(TENNIS_OPERATOR_USER_GROUP_IDS)) { 
			return;
		}
		if (Option::get(self::MODULE_ID, 'USE_SYSTEM_NOTIF', 'N') != 'Y') {
			return;
		}		
		
		$message = GetMessage("BXD_BOOKING_NEW_ADMIN_NOTIFY", [
			"#BOOKING_ID#" => $arEventFields['BOOKING_ID'],
			"#TIME_FROM#" => $arEventFields['BOOKING_TIME_FROM'],
			"#TIME_TO#" => $arEventFields['BOOKING_TIME_TO'],
		]);

		$list = CAdminNotify::GetList(			['ID' => 'DESC'],			['MODULE_ID' => self::MODULE_ID]		);

		// Check how many notifications exist
		if ($list->SelectedRowsCount() < 5) {
			CAdminNotify::Add([
				"MESSAGE"      => $message,
				"TAG"          => self::MODULE_ID . "_" . $arEventFields['BOOKING_ID'],
				"MODULE_ID"    => self::MODULE_ID,
				"ENABLE_CLOSE" => "Y",
			]);
		}
		
	}
	
	private function remove(){
		global $USER;

		if ($this->arParams['MODE']!='EDIT' || ((int)$_REQUEST["id"]<=0)  || ((int)$_REQUEST["action"]!='delete') ) {

			$id = (int)$_REQUEST["id"];

			$arLoadProductArray = Array(
				"ACTIVE" => "N",
			);
			
			$element = new CIBlockElement;

			if ($element->Update($id, $arLoadProductArray)){
				$status = "success";
				$data = array("id" => $id);
			} else {
				$status = "error";
				$data = $element->LAST_ERROR;
			}
        } else {
            $status = "error";
            $data   = GetMessage("BXD_BOOKING_WRONGFIELDS"); 
        }

        return array(
          "status" => $status,
          "data"   => $data,
        );
    }

    private function checkedAjaxAction() {
        global $APPLICATION;
        if(isset($_REQUEST["ajax"], $_REQUEST["action"])) {

            $arResult = array("status" => "none");

			if (($_REQUEST["action"] == "get_payment") && array_key_exists("order_id",$_REQUEST)) {

				if (CModule::IncludeModule("bitrixoid.sale")) {

					ob_start();
					CBirtixoidSalePaySystem::LoadPayment(3, array("ID" => $_REQUEST["order_id"]));

					$data = ob_get_clean();

					$arResult = array(
						"status" => "ok",
						"data"   => $data,
					);
				}
			}

			if ($_REQUEST["action"] == "add"){
				$arResult = $this->add();
			} else if ($_REQUEST["action"] == "delete"){
				$arResult = $this->remove();
			}


			$APPLICATION->RestartBuffer();

			while (ob_get_level()) {
				ob_end_clean();
			}

			header('Content-Type: application/json; charset=utf-8');

			echo \Bitrix\Main\Web\Json::encode($arResult);

			\CMain::FinalActions();
			die();
        }
    }

    public function executeComponent() {
        global $APPLICATION, $USER, $CACHE_MANAGER;
		
		\CJSCore::Init(['jquery']);

		$template = $this->GetTemplateName();
		if ($template === '') {
			$template = '.default';
		}

		$templatePath = $this->GetPath() . '/templates/' . $template;

		$asset = \Bitrix\Main\Page\Asset::getInstance();
	
		$asset->addString('<script src="' . $templatePath . '/js/jquery.cookie.js"></script>');
		//$asset->addString('<link href="' . $templatePath . '/style.js" type="text/css" rel="stylesheet" data-template-style="true" />');

        date_default_timezone_set('UTC');

        $this->checkedAjaxAction();

        $currentTime = mktime(0, 0, 0, date("m"), date("d"), date("Y"));

        if (array_key_exists("start_time", $_REQUEST) && is_numeric($_REQUEST["start_time"])){
            $startTime = (int)$_REQUEST["start_time"];
        } else {
            $startTime = $currentTime;
        }

        $this->arResult["PREV_INTERVAL"] = $startTime - $this->arParams["COUNT_DAY"] * 86400;
        $this->arResult["LINK_PREV_INTERVAL"] = $APPLICATION->GetCurPageParam("start_time=" . $this->arResult["PREV_INTERVAL"], array("start_time", "ORDER_ID"));
 
        $month = (date("d") < $this->arParams["TIME_QUOTA"]) ? date("m") + 1: date("m") + 2;
		
		// added bxd
		$yyyyAdd = 0;
		if ($month>12) {
			$yyyyAdd = 1 ;
			$month = 2;
		}
        $dateLimit = mktime(0, 0, 0, $month, 1, date("Y")+$yyyyAdd) - $this->arParams["COUNT_DAY"] * 86400;
		
        $this->arResult["NEXT_INTERVAL"] = $startTime + $this->arParams["COUNT_DAY"] * 86400;
        $this->arResult["LINK_NEXT_INTERVAL"] = $APPLICATION->GetCurPageParam("start_time=" . $this->arResult["NEXT_INTERVAL"], array("start_time", "ORDER_ID"));


        $arrFilter=array();
        if(strlen($this->arParams["FILTER_NAME"])>0)
        {
            global ${$this->arParams["FILTER_NAME"]};
            if (is_array(${$this->arParams["FILTER_NAME"]}))
                $arrFilter = ${$this->arParams["FILTER_NAME"]};
        }


		$cacheKeys = [
			'IBLOCK_ID' => (int)$this->arParams['IBLOCK_ID'],
			'SECTION_ID' => (int)($_REQUEST['SECTION_ID'] ?? $this->arParams['SECTION_ID'] ?? 0),
			'START_TIME' => $startTime,
			'USER_ID' => (int)$USER->GetID(),
		];

		if (($this->arParams["CACHE_GROUPS"] ?? "Y") !== "N") {
			$cacheKeys['USER_GROUPS'] = $USER->GetUserGroupArray();
		}
		

		if ($this->StartResultCache(false, $cacheKeys)) {
        
            if (!\Bitrix\Main\Loader::includeModule('iblock')) {
                $this->AbortResultCache();
                ShowError(GetMessage("IBLOCK_MODULE_NOT_INSTALLED"));
                return;
            }
			
            /************************************  SELECT */
            $arSelect = array(
                "ID",
                "IBLOCK_ID",
                "CODE",
                "XML_ID",
                "NAME",
                "ACTIVE",
                "DATE_ACTIVE_FROM",
                "DATE_ACTIVE_TO",
                "SORT",
                "SORT",
                "PREVIEW_TEXT",
                "PREVIEW_TEXT_TYPE",
                "DETAIL_TEXT",
                "DETAIL_TEXT_TYPE",
                "DATE_CREATE",
                "CREATED_BY",
                "TIMESTAMP_X",
                "MODIFIED_BY",
                "TAGS",
                "IBLOCK_SECTION_ID",
                "DETAIL_PAGE_URL",
                "DETAIL_PICTURE",
                "PREVIEW_PICTURE",
                "PROPERTY_*",
            );

            // ************** Sections ************* //
            $arFilter = Array('IBLOCK_ID' => $this->arParams["IBLOCK_ID"], 'ACTIVE'=>'Y');
            $dbSections = CIBlockSection::GetList(Array("sort","desc"), $arFilter, false);
            $arSections = array();

            while($arSection = $dbSections->GetNext()){
                $sid = $arSection["ID"];
                $arSections[$sid] = $arSection;
            }

            if (array_key_exists("SECTION_ID", $_REQUEST) && is_numeric($_REQUEST["SECTION_ID"])) {
                $sid = $_REQUEST["SECTION_ID"];
                $arSections[$sid]["SELECTED"] = true;

            } else {
                $sid = key($arSections);
                $arSections[$sid]["SELECTED"] = true;
            }
			
            //WHERE
            $arrFilter["ACTIVE"] = "Y";
            if($this->arParams["IBLOCK_ID"] > 0)
                $arrFilter["IBLOCK_ID"] = $this->arParams["IBLOCK_ID"];
            $arrFilter["IBLOCK_LID"] = SITE_ID;
            $arrFilter["IBLOCK_ACTIVE"] = "Y";
            $arrFilter["CHECK_PERMISSIONS"] = "Y";
            $arrFilter["SECTION_ID"] = $sid;

            $arrFilter[">=PROPERTY_BOOKING_TIME_LEFT"] = $startTime;
            $arrFilter["<=PROPERTY_BOOKING_TIME_RIGHT"] = $startTime + ($this->arParams["COUNT_DAY"] + 1) * 86400;

//            echo "<!--" . var_export($arrFilter, true) . "-->";

            $this->arResult["SECTIONS"] = $arSections;
            $this->arResult["CURRENT_SECTION"] = $sid;
            $this->arResult["ITEMS"] = array();

            $rsElements = CIBlockElement::GetList(array(), $arrFilter, false, false, $arSelect);
            $rsElements->SetUrlTemplates($this->arParams["DETAIL_URL"]);

            $timeMap = array();

            while($obElement = $rsElements->GetNextElement())
            {
                $arItem = $obElement->GetFields();

                $ipropValues = new \Bitrix\Iblock\InheritedProperty\ElementValues($arItem["IBLOCK_ID"], $arItem["ID"]);
                $arItem["IPROPERTY_VALUES"] = $ipropValues->getValues();

                $arItem["PROPERTIES"] = $obElement->GetProperties();

                $this->arResult["ITEMS"][$arItem["ID"]] = $arItem;
                $this->arResult["ELEMENTS"][] = $arItem["ID"];

                $date = $arItem["PROPERTIES"]["BOOKING_TIME_LEFT"]["VALUE"];
                $timeMap[$date] = $arItem["ID"];
            }
			//print_r($this->arResult["ITEMS"]);

            $countHour = $this->arParams["UPPER_LIMIT"] - $this->arParams["LOWER_LIMIT"];

            $currentTime = time() + 25200; // (+ 7:00)
            $rows = array();

            $weekDay = date("N",$startTime);

            $thresholdDay = 20;
			
			// in december we can move the day to 10th.
			//if (date("m") == 12 && date("j",$currentTime) < $thresholdDay) {
			//	$thresholdDay = 10;
			//}

            if (date("j",$currentTime) < $thresholdDay) {
                $limit = mktime(0, 0, 0, date("n",$currentTime)+1, 1, date("Y",$currentTime));
            } else {
                $limit = mktime(0, 0, 0, date("n",$currentTime)+2, 1, date("Y",$currentTime));
            }

            $timeQuota = $this->arParams["TIME_QUOTA"] * 3600;

            for($i = 0; $i < $this->arParams["COUNT_DAY"]; $i++) {

                $columns = array();

                $day = ($i * 24 * 3600) + $startTime;

                for($j = 0; $j < $countHour; $j++) {

                    $hourNow = $this->arParams["LOWER_LIMIT"] + $j;
                    $timeNow = ($hourNow * 3600 ) + $day;

                    $price = Booking::GetPriceByTimestamp($timeNow, $weekDay, $hourNow, $sid);
					//print_r($sid . '-'. $price . '<br>');
                    $arItem = array();

					$status = "empty";
					$isEdit = "N";
					
					if ($this->arParams['MODE']=='EDIT') {
											
						$isEdit = ($currentTime > $timeNow) ? "N" : "Y";
						
						$status = "free";
						if (array_key_exists($timeNow,$timeMap)) {

							$itemId = $timeMap[$timeNow];
							$arItem = $this->arResult["ITEMS"][$itemId];
							$status = "busy";

						} else if($currentTime > $timeNow ) {
							$status = "NA";

						} elseif(($currentTime + $timeQuota > $timeNow) || ($timeNow > $limit)){
							
						} elseif($price !== false) {
							
						}
						
					} else {
						
						if(($currentTime > $timeNow || ($timeNow > $limit))) {
							$status = "NA";
						} elseif (array_key_exists($timeNow,$timeMap)) {

							$itemId = $timeMap[$timeNow];
							$arItem = $this->arResult["ITEMS"][$itemId];

							if ($USER->IsAuthorized() && $arItem["PROPERTIES"]["USER_ID"]["VALUE"] == $USER->GetID()) {
								$status = "mine";
							} else {
								$status = "busy";
							}

						} elseif(($currentTime + $timeQuota> $timeNow) || ($timeNow > $limit)){
							$status = "can_not_booked";
						} elseif($price !== false) {
							$status = "free";
						}
					}
					
                    $columns[] = array(
                        "TIMESTAMP" => $timeNow,
                        "STATUS"    => $status,
						"EDITABLE"	=> $isEdit,
                        "PRICE"     => $price,
						"HTMLCLASS" => Booking::getClassByStatus($status),
                        "ITEM"      => $arItem,
                        "WEEK_DAY"  => $weekDay,
                    );
                }
				//print_r($columns);

                $rows[] = array(
                    "DATE" => date("d.m.Y",$day),
                    "WEEK_DAY" => $weekDay,
                    "COLUMNS" => $columns
                );

                $weekDay = ($weekDay % 7 != 0) ? $weekDay + 1 : 1;
            }

            //$arResult["ROWS"] = $rows;

            $rows2 = array();

            for($i = 0; $i < $countHour; $i++) {

                $columns = array();

                for($j = 0; $j < $this->arParams["COUNT_DAY"]; $j++) {
                    $columns[] = $rows[$j]["COLUMNS"][$i];
                }

                $rows2[] = array(
                    "HOUR" => $this->arParams["LOWER_LIMIT"] + $i,
                    "UNIT_OF_TIME" => $this->arParams["UNIT_OF_TIME"],
                    "COLUMNS" => $columns
                );
            }

            $header = array();

            foreach($rows as $row){
                $header[] = array(
                    "DATE"     => $row["DATE"],
                    "WEEK_DAY" => $row["WEEK_DAY"],
                );
            }

            $this->arResult["ROWS"] = $rows2;
            $this->arResult["HEADER"] = $header;

            $arResult["BUYER"] = array(
                "FULL_NAME" => "",
                "PHONE"     => "",
            );

			if ($USER->IsAuthorized()){

				$arFilter = array("ID" => $USER->GetID());
				$arUser = CUser::GetList(($by="id"), ($order="asc"), $arFilter, array("FIELDS" => array("ID"), "SELECT" => array("UF_FULL_NAME_BUYER", "UF_PHONE_BUYER")))->Fetch();

				if ($arUser["UF_FULL_NAME_BUYER"]) {
					$this->arResult["BUYER"]["FULL_NAME"] = $arUser["UF_FULL_NAME_BUYER"];
				} else {
					$this->arResult["BUYER"]["FULL_NAME"] = $USER->GetFullName();
				}

				$this->arResult["BUYER"]["PHONE"] = $arUser["UF_PHONE_BUYER"];
			}

			// 🔥 TAG CACHE
			if (defined('BX_COMP_MANAGED_CACHE')) {
				  $CACHE_MANAGER->StartTagCache($this->GetCachePath());
				  $CACHE_MANAGER->RegisterTag('bid_booking_price'); 
				  $CACHE_MANAGER->RegisterTag('iblock_id_' . (int)$this->arParams['IBLOCK_ID']); 
				  $CACHE_MANAGER->RegisterTag('iblock_section_' . (int)$sid); 
				  $CACHE_MANAGER->EndTagCache();
			}

			$this->IncludeComponentTemplate();

        } //cache
		
    }
}