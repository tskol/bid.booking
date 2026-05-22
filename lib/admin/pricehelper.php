<?php
/**
 * Created by PhpStorm.
 * User: Varion
 * Date: 23.09.15
 * Time: 11:41
 */

namespace Bid\Booking\Admin;
use Bitrix\Main\Entity\Query;
use Bid\Booking\PriceTable;
use Bid\Booking\PriceConditionTable;
use Bid\Booking\PriceConditionGroupTable;
use Bid\Booking\PriceConditionGroupPriceTable;

class PriceHelper {

    static function getConditionTypes(){
        $days = array();
        for($i = 1; $i <= 31; $i++) {
            $days[] = $i;
        }
        $months = array(
            1 => 'Январь',
            2 => 'Февраль',
            3 => 'Март',
            4 => 'Апрель',
            5 => 'Май',
            6 => 'Июнь',
            7 => 'Июль',
            8 => 'Август',
            9 => 'Сентябрь',
            10 => 'Октябрь',
            11 => 'Ноябрь',
            12 => 'Декабрь',
        );
        $weekdays = array(
            1 => 'Понедельник',
            2 => 'Вторник',
            3 => 'Среда',
            4 => 'Четверг',
            5 => 'Пятница',
            6 => 'Суббота',
            7 => 'Воскресение',
        );
        $compareList = PriceConditionTable::compareList();
        $conditionTypes = array();
        foreach(PriceConditionTable::typeList() as $type => $name) {
            $conditionType = array(
                'name' => $name,
                'type' => $type,
                'compare' => array(),
            );
            $compares = PriceConditionTable::getCompareOfType($type);
            foreach($compares as $compare) {
                $conditionType['compare'][$compare] = $compareList[$compare];
            }
            switch($type){
                case PriceConditionTable::TYPE_DAY:
                    $conditionType['widgetType'] = 'list';
                    $conditionType['values'] = $days;
                    break;
                case PriceConditionTable::TYPE_MONTH:
                    $conditionType['widgetType'] = 'list';
                    $conditionType['values'] = $months;
                    break;
                case PriceConditionTable::TYPE_WEEKDAY:
                    $conditionType['widgetType'] = 'list';
                    $conditionType['values'] = $weekdays;
                    break;
                default:
                    $conditionType['widgetType'] = 'text';
            }
            $conditionTypes[$type] = $conditionType;
        }
        return $conditionTypes;
    }

    static function getRootGroupByPriceId($priceId) {
        $entity = PriceConditionGroupTable::getEntity();
        $query = new Query($entity);
        $result = $query
            ->registerRuntimeField("REF", array(
                    "data_type" => '\Bid\Booking\PriceConditionGroupPriceTable',
                    'reference' => array('=this.ID' => 'ref.GROUP_ID'),
                    'join_type' => "LEFT"
                )
            )
            ->setSelect(array('ID', 'LEFT_MARGIN', 'RIGHT_MARGIN'))
            ->setFilter(array('REF.PRICE_ID' => $priceId))
            ->setLimit(1)
            ->exec();
        return $result->fetch();
    }

    static function getGroupsByPriceId($priceId) {
        $groups = array();
        $rootGroup = self::getRootGroupByPriceId($priceId);
        if ($rootGroup) {
            $groupList = PriceConditionGroupTable::getList(array(
                'filter' => array(
                    '>=LEFT_MARGIN' => $rootGroup['LEFT_MARGIN'],
                    '<=RIGHT_MARGIN' => $rootGroup['RIGHT_MARGIN'],
                ),
            ));
            while ($group = $groupList->fetch()) {
                $id = $group['ID'];
                $group['CONDITIONS'] = array();
                $groups[$id] = $group;
            }
            $groupIds = array_keys($groups);
            if ($groupIds) {
                $conditionsList = PriceConditionTable::getList(array(
                    'filter' => array('GROUP_ID' => $groupIds),
                ));
                while ($condition = $conditionsList->fetch()) {
                    $id = $condition['ID'];
                    $groupId = $condition['GROUP_ID'];
                    $groups[$groupId]['CONDITIONS'][$id] = $condition;
                }
            }
        }
        return $groups;
    }

    static function sortTreeFlatter($node) {
        $array_element = array(
            'id' => $node['id'],
            'parent' => $node['parent']
        );
        $result = array($array_element);
        foreach($node['children'] as $child) {
            $result = array_merge($result, self::sortTreeFlatter($child));
        }
        return $result;
    }

    static function sortTreeNote($id, $parent) {
        return array('id' => $id, 'parent' => $parent, 'children' => array());
    }

    static function sortTree($array, $keyId, $keyParentId) {
        $tree = self::sortTreeNote(0, null);
        $map = array(0 => &$tree);
        asort($array);
        foreach($array as $cur) {
            $id = ($cur[$keyId]) ?: 0;
            $parentId = ($cur[$keyParentId]) ?: 0;
            $map[$id] =& $map[$parentId]['children'][];
            $map[$id] = self::sortTreeNote($id, $parentId);
        }
        $notes = self::sortTreeFlatter($tree);
        array_shift($notes);
        $tmp = array();
        foreach($notes as $note) {
            $id = $note['id'];
            $tmp[$id] = $array[$id];
        }
        return $tmp;
    }


}