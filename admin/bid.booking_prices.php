<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php');

/**
 * @var $by
 * @var $order
 * @global CMain $APPLICATION
 * @global CUser $USER
 */

define('ADMIN_MODULE_NAME', 'bid.booking');

use Bitrix\Main;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\Converter;
use Bitrix\Main\Localization\Loc;
use Bid\Booking\PriceTable;

global $APPLICATION, $USER, $by, $order;

Loc::loadMessages(__DIR__ . '/bid.booking.php');

if (!$USER->CanDoOperation('bid.booking_tools')) {
    $APPLICATION->AuthForm(Loc::getMessage("ACCESS_DENIED"));
}

if (!Loader::includeModule('bid.booking')) {
    require($_SERVER['DOCUMENT_ROOT']. '/bitrix/modules/main/include/prolog_admin_after.php');
    ShowError(Loc::getMessage('Bid.BOOKING_ERROR_NO_MODULE'));
    require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');
}

$tableId = 'tbl_' . PriceTable::getTableName();

$adminSorting = new CAdminSorting($tableId, "ID", "DESC");
$adminList = new CAdminList($tableId, $adminSorting);

/**
 * Безопасная сортировка
 */
$allowedSort = [
    'ID',
    'SITE_ID',
    'SORT',
    'ACTIVE',
    'IBLOCK_ID',
];

if (!in_array($by, $allowedSort, true)) {
    $by = 'ID';
}

$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

$sort = [
    $by => $order
];

/**
 * Group actions
 */
if ($ids = $adminList->GroupAction()) {

    $actionTarget = $_REQUEST['action_target'] ?? false;
    $action = $_REQUEST['action'] ?? false;

    if ($actionTarget === 'selected') {

        $priceListAll = PriceTable::getList([
            "select" => ["ID"],
        ]);

        $ids = [];

        while ($arPrice = $priceListAll->fetch()) {
            $ids[] = $arPrice['ID'];
        }
    }

    foreach ($ids as $id) {

        $id = (int)$id;

        if ($id > 0) {

            switch ($action) {

                case "delete":
                    PriceTable::delete($id);
                    break;
            }
        }
    }
}

/**
 * Sites
 */
$dbSites = \Bitrix\Main\SiteTable::getList([
    'order' => [
        'DEF' => 'DESC',
        'NAME' => 'ASC'
    ],
    'filter' => [
        'ACTIVE' => 'Y'
    ],
    'select' => [
        'NAME',
        'LID'
    ]
]);

$sites = [];

while ($site = $dbSites->fetch(Converter::getHtmlConverter())) {

    $id = $site['LID'];
    $sites[$id] = $site;
}

/**
 * Fields
 */
$fields = PriceTable::getMap();
$fields = array_keys($fields);

/**
 * Data
 */
$priceList = PriceTable::getList([
    'order'  => $sort,
    'select' => $fields,
]);

$data = new CAdminResult($priceList, $tableId);
$data->NavStart();

/**
 * Headers
 */
$defaultHeaders = ['ID', 'SITE_ID', 'SORT'];

$headers = [];

foreach ($fields as $field) {

    $header = [
        'id' => $field,
        'content' => Loc::getMessage('BXD.BOOKING_PRICE_' . $field),
        'default' => in_array($field, $defaultHeaders, true),
    ];

    /**
     * Только разрешённые sortable-поля
     */
    if (in_array($field, $allowedSort, true)) {
        $header['sort'] = $field;
    }

    $headers[] = $header;
}

$adminList->AddHeaders($headers);
$adminList->NavText($data->GetNavPrint(Loc::getMessage("PAGES")));

/**
 * Cache iblocks
 */
$iblockCache = [];

/**
 * Rows
 */
while ($price = $data->NavNext()) {

    $id = (int)$price['ID'];

    $row = &$adminList->AddRow(
        $price['ID'],
        $price,
        'bid.booking_prices_edit.php?ID=' . $price['ID'] . '&lang=' . LANGUAGE_ID,
        Loc::getMessage('SITEMAP_EDIT_TITLE')
    );

    /**
     * ID
     */
    $row->AddViewField(
        'ID',
        '<a href="bid.booking_prices_edit.php?ID=' . $price['ID'] . '&lang=' . LANGUAGE_ID . '">' . $price['ID'] . '</a>'
    );

    /**
     * Site
     */
    $siteName = $sites[$price['SITE_ID']]['NAME'] ?? '';

    $row->AddViewField(
        'SITE_ID',
        '<a href="bid.booking_prices_edit.php?ID=' . $price['ID'] . '&lang=' . LANGUAGE_ID . '">[' . $price['SITE_ID'] . '] ' . htmlspecialcharsbx($siteName) . '</a>'
    );

    /**
     * Active
     */
    $row->AddViewField(
        'ACTIVE',
        $price['ACTIVE'] == PriceTable::STATUS_ACTIVE ? 'Активно' : 'Неактивно'
    );

    /**
     * Iblock cache
     */
    $iblockId = (int)$price['IBLOCK_ID'];

    if (!isset($iblockCache[$iblockId])) {

        $iblockCache[$iblockId] = null;

        if (Loader::includeModule('iblock')) {

            $resIblock = \Bitrix\Iblock\IblockTable::getById($iblockId);

            $iblockCache[$iblockId] = $resIblock->fetch();
        }
    }

    $iblock = $iblockCache[$iblockId];

    /**
     * Iblock field
     */
    $iblockName = $iblock
        ? '[' . $iblockId . '] ' . $iblock['NAME']
        : '[' . $iblockId . ']';

    $iblockEditLink = '';

    if ($iblock) {

        $iblockEditLink =
            '/bitrix/admin/iblock_element_admin.php'
            . '?lang=' . LANGUAGE_ID
            . '&type=' . urlencode($iblock['IBLOCK_TYPE_ID'])
            . '&find_el_y=Y'
            . '&clear_filter=Y'
            . '&apply_filter=N'
            . '&IBLOCK_ID=' . $iblockId;
    }

    if ($iblockEditLink) {

        $row->AddViewField(
            'IBLOCK_ID',
            '<a target="_blank" href="' . $iblockEditLink . '">' . htmlspecialcharsbx($iblockName) . '</a>'
        );

    } else {

        $row->AddViewField(
            'IBLOCK_ID',
            htmlspecialcharsbx($iblockName)
        );
    }

    /**
     * Elements
     */
    $elementIds = array_filter(
        array_map('intval', explode(',', $price['ELEMENT_ID']))
    );

    $elementLinks = [];

    if (Loader::includeModule('iblock') && !empty($elementIds)) {

        $res = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'ID' => $elementIds
            ],
            false,
            false,
            ['ID', 'NAME']
        );

        $iblockType = '';

        if ($iblockData = \CIBlock::GetByID($iblockId)->Fetch()) {
            $iblockType = $iblockData['IBLOCK_TYPE_ID'];
        }

        while ($element = $res->Fetch()) {

            $elementEditLink =
                '/bitrix/admin/iblock_element_edit.php'
                . '?IBLOCK_ID=' . $iblockId
                . '&type=' . urlencode($iblockType)
                . '&ID=' . $element['ID']
                . '&lang=' . LANGUAGE_ID;

            $elementLinks[] =
                '<a target="_blank" href="' . $elementEditLink . '">'
                . '[' . $element['ID'] . '] '
                . htmlspecialcharsbx($element['NAME'])
                . '</a>';
        }
    }

    if (!empty($elementLinks)) {

        $maxVisible = 5;

        $visibleLinks = array_slice($elementLinks, 0, $maxVisible);
        $hiddenLinks = array_slice($elementLinks, $maxVisible);

        $html = implode('<br>', $visibleLinks);

        if (count($hiddenLinks) > 0) {

            $hiddenHtml = implode('<br>', $hiddenLinks);

            $html .=
                '<br><a href="javascript:void(0);" '
                . 'onclick="this.nextElementSibling.style.display=\'block\';this.style.display=\'none\';">'
                . '… (ещё ' . count($hiddenLinks) . ')</a>';

            $html .=
                '<div style="display:none;margin-top:5px;">'
                . $hiddenHtml
                . '</div>';
        }

        $row->AddViewField('ELEMENT_ID', $html);

    } else {

        $row->AddViewField('ELEMENT_ID', '');
    }

    /**
     * Actions
     */
    $row->AddActions([
        [
            'ICON' => 'delete',
            'TEXT' => Loc::getMessage('BXD.BOOKING_PRICE_DELETE'),
            'ACTION' =>
                "if(confirm('"
                . \CUtil::JSEscape(Loc::getMessage('BXD.BOOKING_PRICE_DELETE_CONFIRM'))
                . "')) "
                . $adminList->ActionDoGroup($id, "delete")
        ],
    ]);
}

/**
 * Context menu
 */
$dropDownMenu = [];

$dropDownMenu[] = [
    'TEXT' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_CHOOSE_SITE'),
    'ACTION' => false
];

foreach ($sites as $site) {

    $dropDownMenu[] = [
        "TEXT" => '[' . $site["LID"] . '] ' . $site["NAME"],
        "LINK" => 'bid.booking_prices_edit.php?lang=' . LANGUAGE_ID . '&site_id=' . $site['LID'],
    ];
}

$context = [];

$context[] = [
    'TEXT' => Loc::getMessage('BXD.BOOKING_PRICE_ADD'),
    'TITLE' => Loc::getMessage('BXD.BOOKING_PRICE_ADD_TITLE'),
    'ICON' => 'btn_new',
    'MENU' => $dropDownMenu
];

$adminList->AddAdminContextMenu($context);

$adminList->AddGroupActionTable([
    'delete' => GetMessage('MAIN_ADMIN_LIST_DELETE')
]);

$adminList->CheckListMode();

$APPLICATION->SetTitle(
    Loc::getMessage('BXD.BOOKING_PRICES_TITLE')
);

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');

$adminList->DisplayList();

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');