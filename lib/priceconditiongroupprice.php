<?php
namespace Bid\Booking;

use Bitrix\Main;
use Bitrix\Main\Entity;
use Bitrix\Main\Localization\Loc;

// Table with settings
class PriceConditionGroupPriceTable extends Entity\DataManager
{
    public static function getTableName() {
        return 'bxd_booking_price_condition_group_price';
    }

    public static function getMap() {
        $fieldsMap = array(
            'ID' => array(
                'data_type' => 'integer',
                'primary' => true,
                'autocomplete' => true,
            ),
            'PRICE_ID' => array(
                'data_type' => 'integer',
            ),
            'GROUP_ID' => array(
                'data_type' => 'integer',
            ),
        );
        return $fieldsMap;
    }
}
