<?php

namespace Bid\Booking\Calculate;
use Bid\Booking\PriceConditionTable;

class Compare {

    public static function check($type, $compare, $value1, $value2) {
        $check = false;
        foreach(self::compares() as $_compare) {
            if ($_compare[0] == $compare) {
//                custom_debug($_compare);
                $callBack = array(get_class(), $_compare[1]);
                $params = array($type, $compare, $value1, $value2);
                $check = call_user_func_array($callBack, $params);
                break;
            }
        }
        return $check;
    }

    public static function compares() {
        return array(
            array(PriceConditionTable::COMPARE_EQUAL, 'checkCompareEqual'),
            array(PriceConditionTable::COMPARE_NOT_EQUAL, 'checkCompareNotEqual'),
            array(PriceConditionTable::COMPARE_LESS_THAT, 'checkCompareLessThat'),
            array(PriceConditionTable::COMPARE_MORE_THAT, 'checkCompareMoreThat'),
            array(PriceConditionTable::COMPARE_LESS_THAT_OR_EQUAL, 'checkCompareLessThatOrEqual'),
            array(PriceConditionTable::COMPARE_MORE_THAT_OR_EQUAL, 'checkCompareMoreThatOrEqual'),
        );
    }
    public static function checkCompareEqual($type, $compare, $value1, $value2) {
        return ($value1 == $value2);
    }
    public static function checkCompareNotEqual($type, $compare, $value1, $value2) {
        return ($value1 != $value2);
    }
    public static function checkCompareLessThat($type, $compare, $value1, $value2) {
//        custom_debug($value1);
//        custom_debug($value2);
        return ($value1 < $value2);
    }
    public static function checkCompareMoreThat($type, $compare, $value1, $value2) {
//        custom_debug($value1);
//        custom_debug($value2);
        return ($value1 > $value2);
    }
    public static function checkCompareLessThatOrEqual($type, $compare, $value1, $value2) {
//        custom_debug($value1);
//        custom_debug($value2);
        return ($value1 <= $value2);
    }
    public static function checkCompareMoreThatOrEqual($type, $compare, $value1, $value2) {
//        custom_debug($value1);
//        custom_debug($value2);
        return ($value1 >= $value2);
    }
}
