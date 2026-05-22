<?php
global $MESS;
IncludeModuleLangFile(__DIR__ . "/install.php");
if (class_exists("bid.booking")) {
    return;
}

use Bitrix\Main\Config\Option;
use Bitrix\Main\Application;
use Bitrix\Iblock\FullIndex\FullText;


/**
 * Class bid_booking
 * */
Class bid_booking extends CModule
{
	public $MODULE_ID = "bid.booking";
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $MODULE_GROUP_RIGHTS = "Y";
    public $PARTNER_NAME;
    public $PARTNER_URI;
	public $iblockID;
	public $sites_list;
	public $sites_data;
	
	public function __construct() {
		$arModuleVersion = array();
        include(__DIR__ . '/version.php');
        $this->MODULE_VERSION = isset($arModuleVersion['VERSION']) ? $arModuleVersion['VERSION'] : '';
        $this->MODULE_VERSION_DATE = isset($arModuleVersion['VERSION_DATE']) ? $arModuleVersion['VERSION_DATE'] : '';
		$this->MODULE_NAME = GetMessage("BXD.BOOKING_MODULE_NAME");
		$this->MODULE_DESCRIPTION = GetMessage("BXD.BOOKING_MODULE_DESCRIPTION");
        $this->PARTNER_NAME = GetMessage('Bid_PARTNER');
        $this->PARTNER_URI = GetMessage('Bid_PARTNER_URI');
		
		$this->sites_list = array();
		$this->sites_data = array();
		$sites_arr = CSite::GetList($by="def", $order="desc", array("ACTIVE"=>"Y"));
		while ($site = $sites_arr->Fetch()) {
			$this->sites_list[] = $site["LID"];
			$this->sites_data[] = $site;
		}
	}
    public function DoInstall() {
		if (!\Bitrix\Main\Loader::includeModule('iblock')) {
			echo '1C-Bitrix MODULE "iblock" is not installed in your website bitrix system. <a href="/bitrix/admin/module_admin.php">Please install it first in admin area</a>.';
			throw new \Bitrix\Main\SystemException('ERROR');
		}		
        $this->InstallDB();
        $this->InstallFiles();
        $this->InstallEvents();
		$this->installMails();
        $GLOBALS['APPLICATION']->IncludeAdminFile(GetMessage('BXD.SALE_INSTALL_TITLE'),  __DIR__ . '/step1.php' );
	}

    public function InstallDB() {
        global $DB, $APPLICATION;
        $errors = array();

		
		if($DB->Query("SELECT 'x' FROM bxd_booking_price", true)) {
			$noDBPrices = 0;
		} else {
			// if no prices db table 
			$noDBPrices = 1;
            $errors = $DB->RunSQLBatch(__DIR__ . '/db/' . strtolower($DB->type) . '/install.sql');
        } 
		
        if(!empty($errors)) {
            $APPLICATION->ThrowException(implode('', $errors));
			//echo '<pre>'; print_r($res); echo '</pre>';
            return false;
        }
		
        $this->InstallTasks();
		$this->installPartners($noDBPrices);
        RegisterModule($this->MODULE_ID);
        return true;
	}

    public function InstallFiles() {
        CopyDirFiles($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/{$this->MODULE_ID}/install/admin/", $_SERVER["DOCUMENT_ROOT"]. '/bitrix/admin', true, true);
		
		bid_booking::CopyDirFilesWithReplace(
			$_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/{$this->MODULE_ID}/install/components/",
			$_SERVER["DOCUMENT_ROOT"]."/bitrix/components",
			['#IBLOCK_ID#' => $this->iblockID]
		);

		bid_booking::CopyDirFilesWithReplace(
			$_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/{$this->MODULE_ID}/public_html/",
			$_SERVER["DOCUMENT_ROOT"],
			['#IBLOCK_ID#' => $this->iblockID]
		);
    }
	
    public function InstallEvents()
	{
		// События инфоблоков
		RegisterModuleDependences(
			"iblock",
			"OnAfterIBlockElementAdd",
			$this->MODULE_ID,
			"Bid\\Booking\\Event\\IBlockEventHandler",
			"onAfterAdd"
		);

		RegisterModuleDependences(
			"iblock",
			"OnAfterIBlockElementUpdate",
			$this->MODULE_ID,
			"Bid\\Booking\\Event\\IBlockEventHandler",
			"onAfterUpdate"
		);

		// Пользовательский тип свойства
		RegisterModuleDependences(
			"iblock",
			"OnIBlockPropertyBuildList",
			$this->MODULE_ID,
			"Bid\\Booking\\UserType\\IBlockTimestampDate",
			"GetIBlockPropertyDescription"
		);
	}
	
	public function installMails() {
		global $APPLICATION;
		$eventMessage = new CEventMessage();		

		foreach ($this->sites_data as $site) {
			$lid = $site['LID'];
			$lang =  $site['LANGUAGE_ID'];
			
			if (!CEventType::GetList(["TYPE_ID"=>"BITRIXOID__BOOKING_NEW", 'LID' => $lang])->Fetch()) {
				CEventType::Add([
					"LID" => $lang,
					"EVENT_NAME" => "BITRIXOID__BOOKING_NEW",
					"NAME" => GetMessage("BITRIXOID_BOOKING_EVENT_NAME"),
					"DESCRIPTION" => GetMessage("BITRIXOID_BOOKING_EVENT_DESC")
				]);
				CEventType::Add([
					"LID" => $lang,
					"EVENT_NAME" => "BITRIXOID__BOOKING_NEW_ADMIN",
					"NAME" => GetMessage("BITRIXOID_BOOKING_EVENT_NAME") . "  (for operators)",
					"DESCRIPTION" => GetMessage("BITRIXOID_BOOKING_EVENT_DESC")
				]);
			}
		}
		
		$rs = CEventMessage::GetList($by="site_id", $order="desc", ["TYPE_ID"=>"BITRIXOID__BOOKING_NEW"]);
		if (!$rs->Fetch()) {
			$eventMessage->Add([
				"EVENT_NAME" => "BITRIXOID__BOOKING_NEW",
				"LID" => $this->sites_list,
				"ACTIVE" => "Y",
				"EMAIL_FROM" => "#DEFAULT_EMAIL_FROM#",
				"EMAIL_TO" => "#EMAIL#",
				"SUBJECT" => GetMessage("BITRIXOID_BOOKING_SUBJECT"),
				"BODY_TYPE" => "text",
				"MESSAGE" => GetMessage("BITRIXOID_BOOKING_MESSAGE"),
			]);
			
			$eventMessage->Add([
				"EVENT_NAME" => "BITRIXOID__BOOKING_NEW_ADMIN",
				"LID" => $this->sites_list,
				"ACTIVE" => "Y",
				"EMAIL_FROM" => "#DEFAULT_EMAIL_FROM#",
				"EMAIL_TO" => "#EMAIL#",
				"SUBJECT" => GetMessage("BITRIXOID_BOOKING_SUBJECT_ADMIN"),
				"BODY_TYPE" => "text",
				"MESSAGE" => GetMessage("BITRIXOID_BOOKING_MESSAGE_ADMIN"),
			]);
		}
		
	}

    public function DoUninstall() {
		global $APPLICATION, $step;
		$step = intval($step);
		if ($step < 2) {
			$APPLICATION->IncludeAdminFile(GetMessage("Bid.BOOKING_UNINSTALL_TITLE"), __DIR__ . '/unstep1.php');
		} elseif($step == 2) {
			$this->UnInstallDB(array("savedata" => $_REQUEST["savedata"]));
			$this->UnInstallFiles();
			$APPLICATION->IncludeAdminFile(GetMessage("Bid.BOOKING_UNINSTALL_TITLE"), __DIR__ . '/unstep2.php');
		}
	}
    public function UnInstallDB($params = array()) {
        global $APPLICATION, $DB, $errors;
        if(!isset($params['savedata']) || $params['savedata'] != 'Y') {
            $errors = $DB->RunSQLBatch(__DIR__ . '/db/' . strtolower($DB->type) . '/uninstall.sql');
            if (!empty($errors)) {
                $APPLICATION->ThrowException(implode('', $errors));
                return false;
            }
            $this->UnInstallTasks();
            \COption::RemoveOption($this->MODULE_ID);
        }
        UnRegisterModule($this->MODULE_ID);
        return true;
	}
    public function UnInstallFiles($params = array()) {		
        DeleteDirFiles(__DIR__ . '/admin', $_SERVER["DOCUMENT_ROOT"] . '/bitrix/admin');
		DeleteDirFiles(__DIR__ . '/components/b-id/booking', $_SERVER["DOCUMENT_ROOT"] . '/bitrix/components/b-id/booking');
		DeleteDirFiles(__DIR__ . '/components/b-id/booking.add', $_SERVER["DOCUMENT_ROOT"] . '/bitrix/components/b-id/booking.add');
    }
    
	public function UnInstallEvents()
	{
		UnRegisterModuleDependences(
			"iblock",
			"OnAfterIBlockElementAdd",
			$this->MODULE_ID,
			"Bid\\Booking\\Event\\IBlockEventHandler",
			"onAfterAdd"
		);

		UnRegisterModuleDependences(
			"iblock",
			"OnAfterIBlockElementUpdate",
			$this->MODULE_ID,
			"Bid\\Booking\\Event\\IBlockEventHandler",
			"onAfterUpdate"
		);

		UnRegisterModuleDependences(
			"iblock",
			"OnIBlockPropertyBuildList",
			$this->MODULE_ID,
			"Bid\\Booking\\UserType\\IBlockTimestampDate",
			"GetIBlockPropertyDescription"
		);
	}


    public function GetModuleRightList() {}
    public function GetModuleTasks() {
        $_tasks = array(
            'denied' => array(
                "LETTER" => "D",
                "BINDING" => "module",
                "OPERATIONS" => array(),
            ),
            'edit' => array(
                "LETTER" => "R",
                "BINDING" => "module",
                "OPERATIONS" => array(),
            ),
            'full_access' => array(
                "LETTER" => "W",
                "BINDING" => "module",
                "OPERATIONS" => array(),
            ),
        );
        $pref = $this->MODULE_ID . '_';
        $tasks = array();
        foreach($_tasks as $_code => $task){
            foreach($task['OPERATIONS'] as &$operation){
                $operation = $pref . $operation;
            } unset($operation);
            $code = $pref . $_code;
            $tasks[$code] = $task;
        }
        return $tasks;
    }

	function GetPath($notRoot = false) {
		if($notRoot) return str_replace($_SERVER["DOCUMENT_ROOT"], '', dirname(__DIR__));
		return dirname(__DIR__);
	}
	
	function installPartners($noDBPrices) {
		global $DB, $APPLICATION;
		require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/classes/general/wizard.php");
		require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/install/wizard_sol/utils.php");

		$iblockType = "bid_type";
		$iblockCodes = ["bid_booking_demo"];
		$iblockXMLFiles = [ 
						"bid_booking_demo" => "demo.xml"
					]; 

		//check iblock type
		$dbIblockType = CIBlockType::GetList(array("SORT"=>"ASC"), array("=ID"=>$iblockType));
		if(!$arIblockType = $dbIblockType->Fetch()){
		  $arFields = Array(
			  "ID"=>$iblockType,
			  "SECTIONS"=>"Y",
			  "IN_RSS"=>"N",
			  "SORT"=>10,
			  "LANG"=>Array(
				  "ru"=>Array("NAME" => GetMessage("BXD.IBLOCKTYPE_NAME"))
				  )
			  );

		  $obBlocktype = new CIBlockType;
		  $DB->StartTransaction();
		  $res = $obBlocktype->Add($arFields);

		  if(!$res){
			 $DB->Rollback();
			 echo 'Error: '.$obBlocktype->LAST_ERROR.'<br>';
		  } else {
			 $DB->Commit();
		  }
		}
      
		$connection = Application::getConnection();
		$iblock = new CIBlock;

		foreach($iblockCodes as $iblockCode) {
			$rsIBlock = CIBlock::GetList([], ["CODE" => $iblockCode, "TYPE" => $iblockType]);
			$iblockID = false;

			if ($arIBlock = $rsIBlock->Fetch())
			{
				if (!CIBlock::Delete( $arIBlock["ID"] )) {
					echo "error CIBlock::Delete: " . $APPLICATION->GetException();
				}
				$iblockID = false;
			}

			if($iblockID === false)
			{
				$permissions = Array(
						"1" => "X",
						"2" => "R"
					);
				$dbGroup = CGroup::GetList($by = "", $order = "", Array("STRING_ID" => "content_editor"));
				if($arGroup = $dbGroup -> Fetch())
				{
					$permissions[$arGroup["ID"]] = 'W';
				};
				$iblockID = WizardServices::ImportIBlockFromXML(
					$this->GetPath()."/lang/".LANGUAGE_ID."/install/" . $iblockXMLFiles[$iblockCode],
					$iblockCode,
					$iblockType,
					SITE_ID,
					$permissions
				);

				if ($iblockID < 1)
					continue;
				
				$this->iblockID = $iblockID;
				
				Option::set(
						$this->MODULE_ID,
						'IBLOCKS',              
						serialize([$iblockID])  
				);

				//IBlock fields
				$arFields = Array(
					"ACTIVE" => "Y",
					"FIELDS" => array ( 
							'IBLOCK_SECTION' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'ACTIVE' => array ( 'IS_REQUIRED' => 'Y', 'DEFAULT_VALUE' => 'Y', ), 
							'ACTIVE_FROM' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'ACTIVE_TO' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'SORT' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'NAME' => array ( 'IS_REQUIRED' => 'Y', 'DEFAULT_VALUE' => '', ), 
							'PREVIEW_PICTURE' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => array ( 'FROM_DETAIL' => 'N', 'SCALE' => 'N', 'WIDTH' => '', 'HEIGHT' => '', 'IGNORE_ERRORS' => 'N', ), ), 
							'PREVIEW_TEXT_TYPE' => array ( 'IS_REQUIRED' => 'Y', 'DEFAULT_VALUE' => 'text', ), 
							'PREVIEW_TEXT' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'DETAIL_PICTURE' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => array ( 'SCALE' => 'N', 'WIDTH' => '', 'HEIGHT' => '', 'IGNORE_ERRORS' => 'N', ), ), 
							'DETAIL_TEXT_TYPE' => array ( 'IS_REQUIRED' => 'Y', 'DEFAULT_VALUE' => 'text', ), 
							'DETAIL_TEXT' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'XML_ID' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'CODE' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
							'TAGS' => array ( 'IS_REQUIRED' => 'N', 'DEFAULT_VALUE' => '', ), 
					), 
					"CODE" => $iblockCode, 
					"XML_ID" => $iblockCode,
					"LID" => $this->sites_list,
					"NAME" => $iblock->GetArrayByID($iblockID, "NAME"),
				);
				
				$iblock->Update($iblockID, $arFields);
			}	
			
			// - prices
			if ($noDBPrices) {
				$prices_sql = file_get_contents($this->GetPath()."/install/db/mysql/prices.sql");
				$pricesSite_sql = str_replace(
					['#SITE_ID#', '#IBLOCK_ID#'],
					[$connection->getSqlHelper()->forSql($this->sites_list[0]), $iblockID],
					$prices_sql
				);
				// 
				$pricesqueries = array_filter(array_map('trim', explode(';', $pricesSite_sql)));
				foreach ($pricesqueries as $pricesquery) {
					$connection->queryExecute($pricesquery);
				}
			}		

		}
		
	}	
	
	/**
	 * Копирует папку с заменой шаблонов в PHP-файлах
	 *
	 * @param string $srcPath Исходная папка
	 * @param string $dstPath Папка назначения
	 * @param array $replacements Массив замен ['#PLACEHOLDER#' => 'value']
	 */
	public static function CopyDirFilesWithReplace($srcPath, $dstPath, $replacements = [])
	{		
		if (!is_dir($srcPath)) return false;

		$dir = opendir($srcPath);
		if (!is_dir($dstPath)) mkdir($dstPath, BX_DIR_PERMISSIONS, true);

		while (($file = readdir($dir)) !== false)
		{
			if ($file === '.' || $file === '..') continue;

			$srcFile = $srcPath . '/' . $file;
			$dstFile = $dstPath . '/' . $file;

			if (is_dir($srcFile)) {
				// рекурсивно копируем папку
				bid_booking::CopyDirFilesWithReplace($srcFile, $dstFile, $replacements);
			} else {
				// читаем файл
				$content = file_get_contents($srcFile);

				// заменяем шаблоны
				foreach ($replacements as $search => $replace) {
					$content = str_replace($search, $replace, $content);
				}

				// сохраняем в папку назначения
				file_put_contents($dstFile, $content);
			}
		}

		closedir($dir);
		return true;
	}


}
