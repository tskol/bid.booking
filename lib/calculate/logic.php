<?php

namespace Bid\Booking\Calculate;
use Bid\Booking\PriceConditionGroupTable;

class Logic {

    public static function calc($logic, $value1, $value2) {
        $check = false;
        foreach(self::logic() as $_logic) {
            if ($_logic[0] == $logic) {
                $callBack = array(get_class(), $_logic[1]);
                $params = array($value1, $value2);
                $check = call_user_func_array($callBack, $params);
                break;
            }
        }
        return $check;
    }

    public static function logic() {
        return array(
            array(PriceConditionGroupTable::LOGIC_AND, 'logicAnd'),
            array(PriceConditionGroupTable::LOGIC_OR, 'logicOr'),
            array(PriceConditionGroupTable::LOGIC_NOT_AND, 'logicNotAnd'),
            array(PriceConditionGroupTable::LOGIC_NOT_OR, 'logicNotOr'),
        );
    }
    public static function logicAnd($value1, $value2) {
        return ($value1 && $value2);
    }
    public static function logicOr($value1, $value2) {
        return ($value1 || $value2);
    }
    public static function logicNotAnd($value1, $value2) {
        return ($value1 && !$value2);
    }
    public static function logicNotOr($value1, $value2) {
        return ($value1 || !$value2);
    }
}
