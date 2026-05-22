<?
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;

define('ADMIN_MODULE_NAME', 'bid.booking');

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");

Loc::loadMessages(__FILE__);
IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"].BX_ROOT."/modules/main/admin/task_description.php");

if (!$USER->CanDoOperation('bid.booking_settings') && !$USER->IsAdmin()) {
	$APPLICATION->AuthForm(GetMessage("ACCESS_DENIED"));
}


CModule::IncludeModule(ADMIN_MODULE_NAME);


$module_id = ADMIN_MODULE_NAME;
Loader::includeModule('iblock');

$request = \Bitrix\Main\Context::getCurrent()->getRequest();

// --- Обработка сохранения ---
if ($request->isPost() && check_bitrix_sessid()) {
    $selectedIblocks = (array)$request->getPost('IBLOCKS');
    Option::set($module_id, 'IBLOCKS', serialize($selectedIblocks));
	
	$groups = (array)$request->getPost('EDIT_BOOKING_GROUPS');
    Option::set($module_id,        'EDIT_BOOKING_GROUPS',        serialize(array_map('intval', (array)$groups))    );
	
	$emailsRaw = trim($request->getPost('NOTIFY_EMAILS'));
	$emails = preg_split('/\r\n|\r|\n/', $emailsRaw);
	$emails = array_map('trim', $emails);
	$emails = array_filter($emails, function($email){
		return check_email($email);
	});
	$emails = array_unique($emails);

	Option::set($module_id,		'NOTIFY_EMAILS',		implode("\n", $emails)	);
	
	Option::set($module_id,    'USE_SYSTEM_NOTIF',    $request->getPost('USE_SYSTEM_NOTIF') === 'Y' ? 'Y' : 'N');
}


// --- Получаем текущие сохранённые настройки ---
$savedIblocks = unserialize(Option::get($module_id, 'IBLOCKS', 'a:0:{}'));

$selectedGroups = unserialize(Option::get($module_id, 'EDIT_BOOKING_GROUPS', 'a:0:{}'),    ['allowed_classes' => false]	);
if (!is_array($selectedGroups)) {
    $selectedGroups = [];
}
// Всегда добавляем группу администраторов (ID = 1)
if (!in_array(1, $selectedGroups, true)) {
    $selectedGroups[] = 1;
}

// --- Получаем типы инфоблоков ---
$iblockTypes = [];
$rsTypes = CIBlockType::GetList();
while ($arType = $rsTypes->Fetch()) {
    if ($arIBType = CIBlockType::GetByIDLang($arType["ID"], LANGUAGE_ID))
        $iblockTypes[] = $arIBType;
}

// get emails
$notifyEmails = Option::get($module_id, 'NOTIFY_EMAILS', '');

// get system notifyEmails
$useSystemNotif = Option::get($module_id, 'USE_SYSTEM_NOTIF', 'N');



$aTabs = array();
$tabControl = new CAdminTabControl("tabControl", $aTabs);
$tabControl->Begin();
?>

<form method="post" action="<?=$APPLICATION->GetCurPage()?>?mid=<?=htmlspecialcharsbx($module_id)?>&lang=<?=LANGUAGE_ID?>">
    <?=bitrix_sessid_post()?>

    <table class="adm-list-table" style="width:100%">
          <tbody>
			<tr class="adm-list-table-row">
				<td class="adm-list-table-cell"><b>
					<?= Loc::getMessage('BXD_BOOKING_EDIT_GROUPS') ?>
				</td>
				<td class="adm-list-table-cell">
					<?
					$rsGroups = CGroup::GetList('c_sort', 'asc', ["ACTIVE" => "Y"]);
					$groups = [];

					while ($group = $rsGroups->Fetch()) {
						$groups[$group['ID']] = $group['NAME'];
					}
					?>
					<?php foreach ($groups as $groupId => $groupName): ?>
								<label style="display:block; margin-bottom:2px;">
									<input type="checkbox" name="EDIT_BOOKING_GROUPS[]" value="<?= $groupId ?>"
										<?= in_array($groupId, $selectedGroups) ? 'checked' : '' ?>
									>
									[<?= $groupId ?>] <?= htmlspecialchars($groupName) ?>
								</label>
					<?php endforeach; ?>
					
				</td>
			</tr>
			<tr class="adm-list-table-row">
				<td class="adm-list-table-cell">
					<b><?= Loc::getMessage('BXD_BOOKING_NOTIFY_EMAILS') ?></b>
					<div style="color:#888; font-size:12px;">
						<?= Loc::getMessage('BXD_BOOKING_NOTIFY_EMAILS_DESC') ?>
					</div>
				</td>
				<td class="adm-list-table-cell">
					<textarea name="NOTIFY_EMAILS" rows="6" cols="50" style="width:350px;" placeholder="admin@site.ru&#10;manager@site.ru"><?= htmlspecialcharsbx($notifyEmails) ?></textarea>
				</td>
			</tr>
			<tr class="adm-list-table-row">
				<td class="adm-list-table-cell">
					<b><?= Loc::getMessage('BXD_BOOKING_USE_SYSTEM_NOTIF') ?></b>
					<div style="color:#888; font-size:12px;">
						<?= Loc::getMessage('BXD_BOOKING_USE_SYSTEM_NOTIF_DESC') ?>
					</div>
				</td>
				<td class="adm-list-table-cell">
					<input 
						type="checkbox" 
						name="USE_SYSTEM_NOTIF" 
						value="Y" 
						<?= $useSystemNotif === 'Y' ? 'checked' : '' ?>
					>
				</td>
			</tr>			
            <tr class="heading">
                <td style="text-align:left !important;padding:20px !important"><b><?=Loc::getMessage("BID_BOOKING_TEXT")?></b><br><?=Loc::getMessage("BID_BOOKING_IBLOCK_TYPE")?><br></td>
                <td style="text-align:left !important;padding:20px !important"><b><?=Loc::getMessage("BID_BOOKING_IBLOCKS")?></b></td>
            </tr>
    
		<? foreach ($iblockTypes as $type): 
            $iblocks = [];
            $rsIblocks = CIBlock::GetList([], ['TYPE' => $type['ID'], 'ACTIVE' => 'Y']);
            while ($ib = $rsIblocks->Fetch()) {
                $iblocks[] = $ib;
            }
			if (sizeof($iblocks)>0) {
            ?>
            <tr class="adm-list-table-row">
                <td class="adm-list-table-cell" width="40%"><?=htmlspecialcharsbx($type['NAME'])?>:</td>
                <td class="adm-list-table-cell">
                    <?php if (empty($iblocks)): ?>
                        <i><?=Loc::getMessage("BID_BOOKING_NO_IBLOCKS")?></i>
                    <?php else: ?>
                        <?php foreach ($iblocks as $ib): 
                            $checked = in_array($ib['ID'], (array)$savedIblocks) ? 'checked' : '';
                        ?>
                            <label style="display:block">
                                <input type="checkbox" name="IBLOCKS[]" value="<?=$ib['ID']?>" <?=$checked?>>
                                [<?=$ib['ID']?>] <?=htmlspecialcharsbx($ib['NAME'])?>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
            </tr>
			<?}?>
        <?php endforeach; ?>
		
			<tr class="adm-list-table-row">
				<td class="adm-list-table-cell">
				</td>
				<td class="adm-list-table-cell">
					<input type="submit" name="save" value="<?=Loc::getMessage("BID_BOOKING_SAVE_BTN")?>" class="adm-btn-save">
				</td>
			</tr>	
        </tbody>
    </table>

</form>

<?$tabControl->End();?>
