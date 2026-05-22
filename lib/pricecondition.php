<?php
namespace Bid\Booking;

use Bitrix\Main;
use Bitrix\Main\Entity;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

// Table with settings
class PriceConditionTable extends Entity\DataManager
{

    const TYPE_DATE = 0;
    const TYPE_DAY = 1;
    const TYPE_MONTH = 2;
    const TYPE_YEAR = 3;
    const TYPE_HOUR = 4;
    const TYPE_WEEKDAY = 5;

    const COMPARE_EQUAL = 0;
    const COMPARE_NOT_EQUAL = 1;
    const COMPARE_MORE_THAT = 2;
    const COMPARE_LESS_THAT = 3;
    const COMPARE_MORE_THAT_OR_EQUAL = 4;
    const COMPARE_LESS_THAT_OR_EQUAL = 5;


    public static function compareList()
    {
        return array(
            self::COMPARE_EQUAL => Loc::getMessage('PRICECONDITION_COMPARE_EQUAL'),
            self::COMPARE_NOT_EQUAL => Loc::getMessage('PRICECONDITION_COMPARE_NOT_EQUAL'),
            self::COMPARE_MORE_THAT => Loc::getMessage('PRICECONDITION_COMPARE_MORE_THAT'),
            self::COMPARE_LESS_THAT => Loc::getMessage('PRICECONDITION_COMPARE_LESS_THAT'),
            self::TYPE_HOUR => Loc::getMessage('PRICECONDITION_COMPARE_HOUR'),
            self::TYPE_WEEKDAY => Loc::getMessage('PRICECONDITION_COMPARE_WEEKDAY'),
        );
    }

    public static function typeList()
    {
        return array(
            self::TYPE_DATE => Loc::getMessage('PRICECONDITION_TYPE_DATE'),
            self::TYPE_DAY => Loc::getMessage('PRICECONDITION_TYPE_DAY'),
            self::TYPE_MONTH => Loc::getMessage('PRICECONDITION_TYPE_MONTH'),
            self::TYPE_YEAR => Loc::getMessage('PRICECONDITION_TYPE_YEAR'),
            self::TYPE_HOUR => Loc::getMessage('PRICECONDITION_TYPE_HOUR'),
            self::TYPE_WEEKDAY => Loc::getMessage('PRICECONDITION_TYPE_WEEKDAY'),
        );
    }
	
    public static function typeCompare() {
        $allCompare = array(
            self::COMPARE_EQUAL,
            self::COMPARE_NOT_EQUAL,
            self::COMPARE_MORE_THAT,
            self::COMPARE_LESS_THAT,
            self::COMPARE_MORE_THAT_OR_EQUAL,
            self::COMPARE_LESS_THAT_OR_EQUAL,
        );
        return array(
            self::TYPE_DATE => $allCompare,
            self::TYPE_DAY => $allCompare,
            self::TYPE_MONTH => $allCompare,
            self::TYPE_YEAR => $allCompare,
            self::TYPE_HOUR => $allCompare,
            self::TYPE_WEEKDAY => array(self::COMPARE_EQUAL, self::COMPARE_NOT_EQUAL),
        );
    }

    public static function getCompareOfType($type){
        $typeCompare = self::typeCompare();
        return isset($typeCompare[$type]) ? $typeCompare[$type] : array();
    }

    public static function getTableName() {
        return 'bxd_booking_price_condition';
    }

    public static function getMap() {
        $fieldsMap = array(
            'ID' => array(
                'data_type' => 'integer',
                'primary' => true,
                'autocomplete' => true,
            ),
            'GROUP_ID' => array(
                'data_type' => 'integer',
            ),
            'COMPARE' => array(
                'data_type' => 'string',
            ),
            'TYPE' => array(
                'data_type' => 'string',
            ),
            'VALUE' => array(
                'data_type' => 'string',
            ),
        );
        return $fieldsMap;
    }
}