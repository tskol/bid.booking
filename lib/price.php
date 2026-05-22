<?php
namespace Bid\Booking;

use Bitrix\Main;
use Bitrix\Main\Entity;
use Bitrix\Main\Localization\Loc;
use Bid\Booking\Admin\PriceHelper;
use \Bid\Booking\PriceConditionTable;
use \Bid\Booking\PriceConditionGroupTable;
use \Bid\Booking\PriceConditionGroupPriceTable;

// Table with settings
class PriceTable extends Entity\DataManager
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;

	public static function getTableName() {
		return 'bxd_booking_price';
	}

	public static function getMap() {
     	$fieldsMap = array(
			'ID' => array(
				'data_type' => 'integer',
				'primary' => true,
				'autocomplete' => true,
			),
			'SITE_ID' => array(
				'data_type' => 'string',
			),
            'ACTIVE' => array(
				'data_type' => 'boolean',
				'values' => array(self::STATUS_INACTIVE, self::STATUS_ACTIVE)
			),
			'IBLOCK_ID' => array(
                'data_type' => 'integer',
            ),
            'SECTION_ID' => array(
                'data_type' => 'integer',
            ),
            'SORT' => array(
                'data_type' => 'integer',
            ),
            'PRICE' => array(
                'data_type' => 'string',
            ),
		);
		return $fieldsMap;
	}

    public static function delete($id) {
        $groups = PriceHelper::getGroupsByPriceId($id);
        foreach($groups as $group) {
            foreach($group['CONDITIONS'] as $condition){
                PriceConditionTable::delete($condition['ID']);
            }
            PriceConditionTable::delete($group['ID']);
        }
        $priceConditionGroupPriceList = PriceConditionGroupPriceTable::getList(array(
            'select' => array('ID'),
            'filter' => array('PRICE_ID' => $id),
        ));
        while($priceConditionGroupPrice = $priceConditionGroupPriceList->fetch()) {
            PriceConditionGroupTable::delete($priceConditionGroupPrice['ID']);
        }
        return parent::delete($id);
    }
}
