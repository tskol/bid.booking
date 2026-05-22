<?php

namespace Bid\Booking\Calculate;
use Bid\Booking\PriceConditionTable;

class Condition {

    public static function checkList($conditions, $time, $logic) {
        $check = false;
        foreach($conditions as $condition) {
            $check &= self::check($condition, $time);
        }
        return $check;
    }

    public static function check($condition, $time) {
        $check = false;
        foreach(self::conditions() as $_condition) {
            if ($_condition[0] == $condition['TYPE']) {
//                custom_debug($_condition);
                $callBack = array(get_class(), $_condition[1]);
                $params = array($condition, $time);
                $check = call_user_func_array($callBack, $params);
                break;
            }
        }
        return $check;
    }

    public static function conditions() {
        return array(
            array(PriceConditionTable::TYPE_DATE, 'checkConditionDate'),
            array(PriceConditionTable::TYPE_YEAR, 'checkConditionYear'),
            array(PriceConditionTable::TYPE_MONTH, 'checkConditionMonth'),
            array(PriceConditionTable::TYPE_WEEKDAY, 'checkConditionWeekday'),
            array(PriceConditionTable::TYPE_DAY, 'checkConditionDay'),
            array(PriceConditionTable::TYPE_HOUR, 'checkConditionHour'),
        );
    }
    public static function checkConditionDate($condition, $timestamp) {
        $date = \DateTime::createFromFormat('Y-m-d H:i:s', $condition['VALUE']);
        $time = $date->getTimestamp();
        unset($date);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $timestamp, $time);
    }
    public static function checkConditionYear($condition, $timestamp) {
        $year = date('Y', $timestamp);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $year, $condition['VALUE']);
    }
    public static function checkConditionMonth($condition, $timestamp) {
        $month = date('n', $timestamp);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $month, $condition['VALUE']);
    }
    public static function checkConditionWeekday($condition, $timestamp) {
        $weekday =  date('N', $timestamp);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $weekday, $condition['VALUE']);
    }
    public static function checkConditionDay($condition, $timestamp) {
        $day =  date('j', $timestamp);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $day, $condition['VALUE']);
    }
    public static function checkConditionHour($condition, $timestamp) {
        $hour = date('G', $timestamp);
//        custom_debug($hour);
        return Compare::check($condition['TYPE'], $condition['COMPARE'], $hour, $condition['VALUE']);
    }
}
