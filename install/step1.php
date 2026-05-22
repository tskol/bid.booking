<?php
/**
 * @global CMain $APPLICATION
 */
if(!check_bitrix_sessid()) {
    return;
}
IncludeModuleLangFile(__FILE__);
$error = '';
if($ex = $APPLICATION->GetException()) {
    $error = CAdminMessage::ShowMessage(array(
		"TYPE" => "ERROR",
		"MESSAGE" => GetMessage("MOD_INST_ERR"),
		"DETAILS" => $ex->GetString(),
		"HTML" => true,
	));
} else {
    $error = CAdminMessage::ShowNote(GetMessage("MOD_INST_OK"));
}
?>
<?=$error?>
<form action="<?=$APPLICATION->GetCurPage()?>">
	<input type="hidden" name="lang" value="<?=LANG?>">
	<input type="submit" name="" value="<?=GetMessage("MOD_BACK")?>">
<form>
