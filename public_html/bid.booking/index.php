<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("description", "Модуль бронирования от Битриксоид");
$APPLICATION->SetPageProperty("keywords", "Модуль бронирования от Битриксоид");
$APPLICATION->SetPageProperty("title", "Модуль бронирования");
$APPLICATION->SetTitle("Модуль бронирования");

?>
<?$APPLICATION->IncludeComponent(
	"b-id:booking.add",
	"",
	Array(
		"IBLOCK_TYPE" => "bxd_type",
		"IBLOCK_ID" => "#IBLOCK_ID#",
		"UPPER_LIMIT" => "23",
		"LOWER_LIMIT" => "7",
		"TIME_QUOTA" => "32", 
		"COUNT_DAY" => "10",  
		"CACHE_TYPE" => "A",
		"CACHE_TIME" => "3600",
		"CACHE_GROUPS" => "N"
	)
);?>

<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>