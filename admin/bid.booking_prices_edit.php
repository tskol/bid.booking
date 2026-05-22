<?
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php');
global $APPLICATION, $USER;
define('ADMIN_MODULE_NAME', 'bid.booking');

use Bitrix\Main;
use Bitrix\Main\Text\Converter;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Context;
use Bitrix\Main\Application;

use Bid\Booking\PriceTable;
use Bid\Booking\PriceConditionGroupPriceTable;
use Bid\Booking\PriceConditionGroupTable;
use Bid\Booking\PriceConditionTable;
use Bid\Booking\Admin\PriceHelper;

Loader::includeModule('iblock');

Loc::loadMessages(__DIR__ . '/bid.booking.php');
if (!$USER->CanDoOperation('bid.booking_tools')) {
    $APPLICATION->AuthForm(Loc::getMessage('ACCESS_DENIED'));
}
if (!Main\Loader::includeModule('bid.booking')) {
    require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');
    ShowError(Loc::getMessage('Bid.BOOKING_PRICE_ERROR_NO_MODULE'));
    require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');
}


$request = Context::getCurrent()->getRequest();

$ID = intval($request->get('ID'));
$SITE_ID = trim($request->get('site_id'));

$iblockIDs = unserialize(Option::get(ADMIN_MODULE_NAME, 'IBLOCKS', 'a:0:{}'));

// AJAX
if ($request->isAjaxRequest() && $request->get('action') === 'getSections') {
    $result = [];

    $iblockID = (int)$request->get('iblock_id');
    $savedIds = $request->get('section_ids');
    $savedIds = is_array($savedIds) ? array_map('intval', $savedIds) : [];

    $result[] = [
        'id' => 0,
        'sel' => '',
        'name' => Loc::getMessage("BXD.BOOKING_PRICE_ALL")
    ];

    $rsSections = CIBlockSection::GetList(
        ['LEFT_MARGIN' => 'ASC'],
        ['IBLOCK_ID' => $iblockID, 'ACTIVE' => 'Y'],
        false,
        ['ID', 'NAME', 'DEPTH_LEVEL']
    );

    while ($section = $rsSections->Fetch()) {
        $name =
            ($section['DEPTH_LEVEL'] > 1
                ? str_repeat('. ', $section['DEPTH_LEVEL'] - 1)
                : '')
            . $section['NAME'];

        $result[] = [
            'id'  => (int)$section['ID'],
            'sel' => in_array((int)$section['ID'], $savedIds) ? '1' : '',
            'name'=> $name
        ];
    }

    echo json_encode($result);
    die();
}




$iblockID = (int)$request->get('iblockSelect');
$SECTION_IDs = is_array($request->get('sectionSelect')) ? (array)$request->get('sectionSelect') : [];
$SECTION_IDs = array_map('intval', $SECTION_IDs);
$sectionIdsStr = implode(',', $SECTION_IDs);
$savedSectionIds = [];

if ($ID > 0) {
    $arPrice = PriceTable::getById($ID)->fetch();
	if (!is_array($arPrice)) {
		require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');
		ShowError(Loc::getMessage('Bid.BOOKING_ERROR_PRICES_NOT_FOUND'));
		require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');
	} else {
		if ($_REQUEST['action'] == 'delete' && check_bitrix_sessid()) {
            $result = PriceTable::delete($ID);
			LocalRedirect(BX_ROOT . '/admin/bid.booking_prices.php?lang=' . LANGUAGE_ID);
		}
		$SITE_ID = $arPrice['SITE_ID'];
	}
	if (!empty($arPrice['SECTION_ID'])) {
		$savedSectionIds = array_map('intval', explode(',', $arPrice['SECTION_ID']));
	}
}

if(strlen($SITE_ID) <= 0) {
	require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');
	ShowError(Loc::getMessage('Bid.BOOKING_ERROR_NO_SITE'));
	require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');
}
$aTabs = array(
	array(
        'DIV' => 'bxdBookingPrice',
        'TAB' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_SETTING'),
        'ICON' => 'main_settings',
        'TITLE' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_SETTING_TITLE')
    ),
    array(
        'DIV' => 'bxdBookingPriceCondition',
        'TAB' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_CONDITIONS'),
        'ICON' => 'main_settings',
        'TITLE' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_CONDITIONS')
    ),
);
$tabControl = new \CAdminTabControl('bxdPriceTabControl', $aTabs, true, true);
if ($_SERVER['REQUEST_METHOD'] == 'POST' && check_bitrix_sessid() && (strlen($_POST['save']) > 0 || strlen($_POST['apply']) > 0)) {
    $fields = array(
        'ACTIVE' => $_REQUEST['ACTIVE'] ? PriceTable::STATUS_ACTIVE : PriceTable::STATUS_INACTIVE,
        'SITE_ID' => $SITE_ID,
		'IBLOCK_ID'=> $iblockID,
		'SECTION_ID'=> $sectionIdsStr,
        'SORT' => intval($_REQUEST['SORT']),
        'PRICE' => intval($_REQUEST['PRICE']),
    );
	
    if ($ID > 0) {
        $result = PriceTable::update($ID, $fields);
    } else {
        $result = PriceTable::add($fields);
        $ID = $result->getId();
    }
    if ($result->isSuccess()) {
        $groups = (isset($_POST['groups'])) ? $_POST['groups'] : array();

        $deleteGroups = array();
        $deleteConditions = array();
        if ($groups) {
            $valid = true;
            $errors = array();
            if ($groups) {
                foreach($groups as $key => $group) {
                    if (!is_numeric($group['logic'])) {
                        $errors['groups'][$key][] = 'logic';
                        $valid = false;
                    }
                    foreach($group['conditions'] as $key1 => $condition) {
                        if (!is_numeric($condition['compare'])) {
                            $errors['conditions'][$key][$key1][] = 'compare';
                            $valid = false;
                        }
                        if (!is_numeric($condition['type'])) {
                            $errors['conditions'][$key][$key1][] = 'type';
                            $valid = false;
                        }
                        if ($condition['value'] === '') {
                            $errors['conditions'][$key][$key1][] = 'value';
                            $valid = false;
                        }
                    }
                }
            }
            if ($valid) {
                if ($ID) {
                    $bxGroups = PriceHelper::getGroupsByPriceId($ID);
                    foreach($bxGroups as $bxGroup) {
                        $gid = $bxGroup['ID'];
                        if (isset($groups[$gid])) {
                            foreach($bxGroup['CONDITIONS'] as $condition) {
                                $cid = $condition['ID'];
                                if (!isset($groups[$gid]['conditions'][$cid])) {
                                    $deleteConditions[] = $cid;
                                }
                            }
                        } else {
                            $deleteGroups[] = $gid;
                            foreach($bxGroup['CONDITIONS'] as $condition) {
                                $deleteConditions[] = $condition['ID'];
                            }
                        }
                    }
                }

                foreach($deleteGroups as $id) {
                    PriceConditionGroupTable::Delete($id);
                }
                foreach($deleteConditions as $id) {
                    PriceConditionTable::Delete($id);
                }
                $groups = PriceHelper::sortTree($groups, 'id', 'parent_id');
                foreach($groups as &$group) {
                    $parentKey = $group['parent_id'];
                    $parent = $groups[$parentKey];
                    $fields = array(
                        "LOGIC" => $group['logic'],
                        "GROUP_ID" => $parent['id'],

                    );
                    if ($group['is_new']) {
                        $result = PriceConditionGroupTable::add($fields);
                        $group['id'] = $result->getId();
                    } else {
                        $result = PriceConditionGroupTable::update($group['id'], $fields);
                    }
                    if ($result->isSuccess()) {
                        foreach($group['conditions'] as &$condition) {
							if ($condition['type']==0) { //date
//								print_r($condition);
								if (strlen($condition['value'])<12){
									$condition['value'] .=' 00:00:00';
								}						
							}
							
							
                            $fields = array(
                                'GROUP_ID' => $group['id'],
                                'COMPARE' => $condition['compare'],
                                'TYPE' => $condition['type'],
                                'VALUE' => $condition['value'],
                            );
                            if ($condition['is_new']) {
                                $result = PriceConditionTable::add($fields);
                                $condition['id'] = $result->getId();
                            } else {
                                $result = PriceConditionTable::update($condition['id'], $fields);
                            }
                            if (!$result->isSuccess()) {

                            }
                        }  unset($condition);
                    }
                } unset($group);
                $group = reset($groups);
                if ($group && $group['is_new']) {
                    $fields = array(
                        'PRICE_ID' => $ID,
                        'GROUP_ID' => $group['id'],
                    );
                    $result = PriceConditionGroupPriceTable::add($fields);
                    if (!$result->isSuccess()) {

                    }
                }
            }
        }
		
		// 1. Очистка кеша компонента по пути
		BXClearCache(true, '/bitrix/components/b-id/booking.add/');

		// 2. На всякий — очистка managed cache
		$cache = \Bitrix\Main\Application::getInstance()->getManagedCache();
		$cache->clean('bid_booking_price');

		// 3. Очистка кеша инфоблоков (если используется)
		BXClearCache(true, '/bitrix/cache/s1/iblock/');


        $urlRedirect = (!empty($_POST["save"]))
            ? BX_ROOT . '/admin/bid.booking_prices.php?lang='. LANGUAGE_ID
            : BX_ROOT . '/admin/bid.booking_prices_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $ID . '&' . $tabControl->ActiveTabParam();
        LocalRedirect($urlRedirect);
    } else 	{
        $errors = $result->getErrorMessages();
    }
}
if ($ID <= 0) {
	$arPrice = array(
        "ACTIVE" => PriceTable::STATUS_ACTIVE,
        "SORT" => 100,
        "PRICE" => 100,
		'IBLOCK_ID' =>0,
    );
	
	// restore iblock elements from prev element
	$prevPriceList = PriceTable::getList(array(
		'order'  => array('ID'=>'desc'),
		'filter' => array('SITE_ID'=>$SITE_ID),
	));
	$allPrices = $prevPriceList->fetchAll();
	
	if (isset($allPrices[0]['IBLOCK_ID'])) {
		$arPrice['IBLOCK_ID'] = $allPrices[0]['IBLOCK_ID'];
		if (isset($allPrices[0]['SECTION_ID'])) {
			$arPrice['SECTION_ID'] = $allPrices[0]['SECTION_ID'];
			$savedSectionIds = array_map('intval', explode(',', $allPrices[0]['SECTION_ID']));
		}
	}
	// ~~
}


$title = ($ID)
    ? Loc::getMessage('BXD.BOOKING_PRICE_EDIT_TITLE')
    : Loc::getMessage('BXD.BOOKING_PRICE_ADD_TITLE');
$APPLICATION->SetTitle($title);
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');
$aMenu = array();
$aMenu[] = array(
	'TEXT' => Loc::getMessage('BXD.BOOKING_PRICE_LIST'),
	'LINK' => '/bitrix/admin/bid.booking_prices.php?lang=' .LANGUAGE_ID,
	'ICON' => 'btn_list',
	'TITLE'	=> Loc::getMessage('BXD.BOOKING_PRICE_LIST_TITLE'),
);
if ($ID > 0) {
	$aMenu[] = array(
		'TEXT'	=> Loc::getMessage('BXD.BOOKING_PRICE_DELETE'),
		'LINK'	=> "javascript:if(confirm('" . Loc::getMessage('BXD.BOOKING_PRICE_DELETE_CONFIRM') . "')) window.location='/bitrix/admin/bid.booking_prices_edit.php?action=delete&ID=".$ID."&lang=".LANGUAGE_ID."&".bitrix_sessid_get()."';",
		'ICON'	=> 'btn_delete',
		'TITLE'	=> Loc::getMessage('BXD.BOOKING_PRICE_DELETE_TITLE'),
	);
}
$context = new CAdminContextMenu($aMenu);
$context->Show();
if (!empty($errors)) {
	CAdminMessage::ShowMessage(join("\n", $errors));
}
$logicList = PriceConditionGroupTable::logicList();
reset($logicList);
$defaultLogic = key($logicList);
$conditionTypes = PriceHelper::getConditionTypes();
$conditions = array();
$defaultGroups =  array(
    'g0' => array(
        'id' => 'g0',
        'is_new' => true,
        'logic' => $defaultLogic,
        'parent_id' => 0,
        'conditions' => array(),
    )
);
$groups = array();
if ($ID) {
    $groups = PriceHelper::getGroupsByPriceId($ID);
    foreach($groups as &$group) {
        $_group = array(
            'id' => $group['ID'],
            'is_new' => false,
            'logic' => $group['LOGIC'],
            'parent_id' => $group['GROUP_ID'],
            'conditions' => array(),
        );
        foreach($group['CONDITIONS'] as $id => $condition) {
            $_group['conditions'][$id] = array(
                'id' => $id,
                'is_new' => false,
                'value' => $condition['VALUE'],
                'type' => $condition['TYPE'],
                'compare' => $condition['COMPARE'],
            );
        }
        $group = $_group;
    } unset($group);
}
if (!$groups) {
    $groups = $defaultGroups;
}
$groups = PriceHelper::sortTree($groups, 'id', 'parent_id');
foreach($groups as $id => &$group) {
    $parentId = $group['parent_id'];
    if ($parentId && isset($groups[$parentId])) {
        $group['level'] = $groups[$parentId]['level'] + 1;
    } else {
        $group['level'] = 0;
    }
} unset($group);
CJSCore::Init(array('jquery'));
?>
<link href="/bitrix/modules/bid.booking/css/style.css" rel="stylesheet">
<script>
    BxdPriceConditionTypes = <?=json_encode($conditionTypes)?>;
    BxdPriceConditionGroupLogic = <?=json_encode($logicList)?>;
</script>
<script src="/bitrix/modules/bid.booking/js/script.js"></script>
<form method="POST" action="<?=POST_FORM_ACTION_URI?>" name="booking_price_form">
    <?=bitrix_sessid_post();?>
    <input type="hidden" name="ID" value="<?=$ID?>">
	<input type="hidden" name="SITE_ID" value="<?=$SITE_ID?>">
<? $tabControl->Begin(); ?>
<? $tabControl->BeginNextTab();?>
    <tr>
        <td width="40%"><?=Loc::getMessage("BXD.BOOKING_PRICE_ACTIVE")?>:</td>
        <td width="60%"><input type="checkbox" name="ACTIVE"<?=Converter::getHtmlConverter()->encode($arPrice['ACTIVE']) == PriceTable::STATUS_ACTIVE ? " checked" : ""?> /></td>
    </tr>
    <tr>
        <td width="40%"><?=Loc::getMessage("BXD.BOOKING_PRICE_ELEMENT")?>:</td>
        <td width="60%">
		
		
<? if (empty($iblockIDs)): ?>
    <p><?=Loc::getMessage('BXD.BOOKING_PRICE_NO_IBLOCKS_SELECTED')?></p>
<? else: ?>
    <select id="iblockSelect" name="iblockSelect" style="min-width:300px; ">
        <option value=""><?=Loc::getMessage("BXD.BOOKING_SELECT_IBLOCK")?></option>
        <?
        foreach ($iblockIDs as $iblockID) {
            $ib = CIBlock::GetByID($iblockID)->Fetch();
            if (!$ib) continue;

            $type = CIBlockType::GetByIDLang($ib['IBLOCK_TYPE_ID'], LANGUAGE_ID);
            $typeName = $type ? $type['NAME'] : $ib['IBLOCK_TYPE_ID'];

			$sel = ($arPrice['IBLOCK_ID']==$ib['ID']) ? 'selected' : '';
            echo '<option value="'.$ib['ID'].'" ' . $sel . '>'.htmlspecialcharsbx($typeName).' — '.htmlspecialcharsbx($ib['NAME']).'</option>';
        }
        ?>
    </select>

	<select id="sectionSelect" name="sectionSelect[]" multiple style="min-width:300px; height:150px;">
        <option value=""><?=Loc::getMessage("BXD.BOOKING_SELECT_IBLOCK_FIRST")?></option>
    </select>
<? endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const iblockSelect = document.getElementById('iblockSelect');
	const sectionSelect = document.getElementById('sectionSelect');
	const savedSections = <?=json_encode($savedSectionIds ?? []);?>;

	function loadSections(iblockId) {
		sectionSelect.innerHTML = '<option><?=Loc::getMessage("BXD.BOOKING_LOADING")?></option>';

		BX.ajax({
			url: window.location.href,
			data: {
				action: 'getSections',
				iblock_id: iblockId,
				section_ids: savedSections,
				sessid: BX.bitrix_sessid()
			},
			method: 'POST',
			dataType: 'json',
			onsuccess: function (data) {
				sectionSelect.innerHTML = '';

				data.forEach(function (item) {
					const opt = document.createElement('option');
					opt.value = item.id;
					opt.textContent = item.name;

					if (savedSections.includes(parseInt(item.id))) {
						opt.selected = true;
					}

					sectionSelect.appendChild(opt);
				});
			}
		});
	}

	iblockSelect.addEventListener('change', function () {
		loadSections(this.value);
	});

	if (iblockSelect.value) {
		loadSections(iblockSelect.value);
	}

});
</script>



		
		
		</td>
    </tr>
    <tr>
        <td width="40%"><?=Loc::getMessage("BXD.BOOKING_PRICE_SORT")?>:</td>
        <td width="60%"><input type="text" name="SORT" value="<?=Converter::getHtmlConverter()->encode($arPrice["SORT"])?>" ></td>
    </tr>
    <tr>
        <td width="40%"><?=Loc::getMessage("BXD.BOOKING_PRICE_PRICE")?>:</td>
        <td width="60%"><input type="text" name="PRICE" value="<?=Converter::getHtmlConverter()->encode($arPrice["PRICE"])?>" /></td>
    </tr>
<? $tabControl->BeginNextTab();?>
    <tr>
        <td width="100%" colspan="2">
            <div id="price-conditions">
<?
$prevGroup = array(
  'id' => '',
  'level' =>  -1,
);
$showLogic = false;
foreach($groups as $group):
    $classGroup = ($group['level'] == 0) ? 'top-group ' : '';
    $parentId = $group['parent_id'];
    $parent = $groups[$parentId];
    $parentLogic = $parent['logic'];
    $parentLogicName = $logicList[$parentLogic];
    $logic = $group['logic'];
    $logicName = $logicList[$logic];
    $firstGroup = ($parentId == $prevGroup['id']);
    for($i = $group['level']; $i <= $prevGroup['level']; $i++): ?>
                    </div>
                    <div class="add-rule">Добавить условие</div>
                    <div class="add-group">Добавить группу</div>
                    <div class="delete">✕</div>
                </div>
<?
    endfor;
        if (!$firstGroup || $parent['conditions']): ?>
                <div class="logic logic-<?=$parentLogic?>"><?=$parentLogicName?></div>
<?   endif; ?>
                <div class="<?=$classGroup?>condition-group">
                    <input class="field-group-id" type="hidden" name="groups[<?=$group['id']?>][id]" value="<?=$group['id']?>">
                    <input class="field-group-is-new" type="hidden" name="groups[<?=$group['id']?>][is_new]" value="<?=$group['is_new']?>">
                    <input class="field-group-logic" type="hidden" name="groups[<?=$group['id']?>][logic]" value="<?=$group['logic']?>">
                    <input class="field-group-parent-id" type="hidden" name="groups[<?=$group['id']?>][parent_id]" value="<?=$group['parent_id']?>">
                    <div class="condition-rules-list">
<?
        $showLogic = false;
        $cIndex = 0;
        foreach($group['conditions'] as $condition):
            $type = $condition['type'];
            $conditionType = $conditionTypes[$type];
            if ($cIndex++ > 0): ?>
                        <div class="logic logic-<?=$logic?>"><?=$logicName?></div>
			<? endif; ?>
                        <div class="rule">
                            <div class="rule-name"><?=$conditionType['name']?></div>
                            <input type="hidden" name="groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][id]" value="<?=$condition['id']?>">
                            <input type="hidden" name="groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][type]" value="<?=$condition['type']?>">
                            <select class="compare-list" name='groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][compare]'>
					<?       foreach($conditionType['compare'] as $compare => $name):
									$attr = ($condition['compare'] == $compare) ? ' selected' : ''; ?>
                                <option value="<?=$compare?>"<?=$attr?>><?=$name?></option>
					<?       endforeach; ?>
                            </select>
			<?if ($conditionType['widgetType'] == 'list'):?>
                            <select name="groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][value]">
				<?           foreach($conditionType['values'] as $value => $name):
									$selected = ($condition['value'] == $value) ? ' selected' : ''; ?>
                                <option value="<?=$value?>"<?=$selected?>><?=$name?></option>
				<?           endforeach?>
                            </select>
			<?else: ?>
                            <!--<input name="groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][value]" type="text" value="<?=$condition['value']?>">-->
							
							<?
							$displayDate = $condition['value'];
							if (!empty($condition['value']) && strlen($condition['value'])>6 && strpos($condition['value'], '-')>0) {
								$timestamp = strtotime($condition['value']);
								if ($timestamp) {
									$displayDate = date('d-m-Y', $timestamp); // для календаря
								}
							}
							?>
							<input 
								name="groups[<?=$group['id']?>][conditions][<?=$condition['id']?>][value]" 
								type="text" 
								id="date_<?=$group['id']?>_<?=$condition['id']?>_<?=$cIndex?>" 
								value="<?=htmlspecialcharsbx($displayDate)?>"
								<? if ($condition['type']==0) {?>readonly<?}?>
							>
							<? if ($condition['type']==0) {//date ?>
								<script>
								BX.ready(function() {
									var input = BX('date_<?=$group['id']?>_<?=$condition['id']?>_<?=$cIndex?>');

									BX.bind(input, 'click', function() {
										// Разбираем текущую строку в объект Date
										var parts = input.value.split(/[- :]/);
										var year = parseInt(parts[0], 10);
										var month = parseInt(parts[1], 10) - 1; // JS: 0-11
										var day = parseInt(parts[2], 10);
										var hour = parseInt(parts[3] || 0, 10);
										var minute = parseInt(parts[4] || 0, 10);
										var second = parseInt(parts[5] || 0, 10);
										var currentDate = new Date(year, month, day, hour, minute, second);

										BX.calendar({
											node: input,
											field: input,
											bTime: true,
											currentTime: currentDate.getTime() / 1000, // календарь ожидает Unix timestamp
											callback: function(date) {
												// date приходит как объект Date
												if(date instanceof Date) {
													var y = date.getFullYear();
													var m = String(date.getMonth() + 1).padStart(2, '0');
													var d = String(date.getDate()).padStart(2, '0');
													var h = String(date.getHours()).padStart(2, '0');
													var min = String(date.getMinutes()).padStart(2, '0');
													var s = String(date.getSeconds()).padStart(2, '0');

													input.value = y + '-' + m + '-' + d + ' ' + h + ':' + min + ':' + s;
												}
											}
										});
									});
								});
								</script>
							<?}?>

			<?endif; ?>
                            <div class="delete">✕</div>
                        </div>
<?   endforeach;
    $prevGroup = $group;
    endforeach;
    for($i = 0; $i < $prevGroup['level']; $i++): ?>
                    </div>
                    <div class="add-rule">Добавить условие</div>
                    <div class="add-group">Добавить группу</div>
                    <div class="delete">✕</div>
                </div>
<?endfor;?>
                    </div>
                    <div class="add-rule">Добавить условие</div>
                    <div class="add-group">Добавить группу</div>
                </div>
            </div>
        </td>
    </tr>
<?$tabControl->EndTab();?>
    <?$tabControl->Buttons(array());?>
<?$tabControl->End();?>
</form>
<?require_once ($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');