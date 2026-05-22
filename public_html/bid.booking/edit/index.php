<?

if(array_key_exists("ajax", $_REQUEST) && $_REQUEST["action"] == "get_table") {
    if (isset($_SESSION["LAST_TIME"]) && $_SESSION["LAST_TIME"] + 300 < time()) {
        $_SESSION["LAST_TIME"] = time();
    } else {
        die();
    }
}

if (isset($_REQUEST["ajax"]) && isset($_REQUEST["action"])){
    require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");
} elseif(!isset($_REQUEST["ajax"])) {
    require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
    $APPLICATION->SetTitle("Управление бронированием");
	$APPLICATION->SetPageProperty("title", "Управление бронированием");

}
?>

<?if ($USER->IsAuthorized()):?>
    <?
		$APPLICATION->IncludeComponent(
			"b-id:booking.add",
			"",
			Array(
				"IBLOCK_TYPE" => "bxd_type",
				"IBLOCK_ID" => "#IBLOCK_ID#",
				"UPPER_LIMIT" => "23",
				"LOWER_LIMIT" => "7",
				"TIME_QUOTA" => "32",
				"COUNT_DAY" => "10",  
				"CACHE_TYPE" => "N",
				"CACHE_TIME" => "3600",
				"CACHE_GROUPS" => "N",
				"MODE"         => "EDIT",
			)
		);	
    ?>

<?else:?>
    <?$APPLICATION->AuthForm("Пожалуйста, авторизуйтесь под оператором или администратором.",
    true,
    true,
    "Y"
    )?>

    <?$APPLICATION->IncludeComponent("bitrix:system.auth.form", "", array(
            "REGISTER_URL" => "/auth/",
            "FORGOT_PASSWORD_URL" => "/auth/",
            "PROFILE_URL" => "/personal/",
            "SHOW_ERRORS" => "Y"
        ),
        false
    );?>
<?endif?>

<? if (!isset($_REQUEST["ajax"])){
    require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
}?>