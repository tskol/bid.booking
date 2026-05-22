<?php

namespace Bid\Booking\Calculate;
use Bitrix\Main\Entity\Query;
use Bid\Booking\PriceTable;
use Bid\Booking\PriceConditionTable;
use Bid\Booking\PriceConditionGroupTable;
use Bid\Booking\PriceConditionGroupPriceTable;

class Price {

    private $siteId;
    private $prices = array();
    private $groups = array();
    private $conditions = array();

    public function __construct($siteId) {
        $prices = self::getPriceList($siteId);
        $priceIds = array_keys($prices);
        $rootGroups = self::getPriceRootGroupList($priceIds);
        $groups = self::getPriceGroupList($rootGroups);
        $groupIds = array_keys($groups);
        $conditions = self::getPriceGroupConditionList($groupIds);
        foreach($conditions as $id => $condition) {
            $gid = $condition['GROUP_ID'];
            $groups[$gid]['CONDITIONS'][$id] = $condition;
        }
        foreach($rootGroups as $rootGroup) {
            $pid = $rootGroup['PRICE_ID'];
            foreach($groups as $id => $group){
                if ($rootGroup['LEFT_MARGIN'] <= $group['LEFT_MARGIN']
                    && $rootGroup['RIGHT_MARGIN'] >= $group['RIGHT_MARGIN']
                ) {
                    $prices[$pid]['GROUPS'][$id] = $group;
                }
            }
        }
        $this->prices = $prices;
    }

    static function getPriceList($siteId) {
        $priceList = PriceTable::getList(array(
            'order' => array('SORT' => 'DESC'),
            'filter' => array('SITE_ID' => $siteId)
        ));
        $prices = array();
        while ($price = $priceList->fetch()) {
            $id = $price['ID'];
            $price['GROUPS'] = array();
            $prices[$id] = $price;
        }
        return $prices;
    }

    static function getPriceRootGroupList($prices) {
        $entity = PriceConditionGroupTable::getEntity();
        $query = new Query($entity);
        $result = $query
            ->registerRuntimeField("PRICE_GROUP", array(
                    "data_type" => '\Bid\Booking\PriceConditionGroupPriceTable',
                    'reference' => array('=this.ID' => 'ref.GROUP_ID'),
                    'join_type' => "LEFT",
                )
            )
            ->setSelect(array('ID', 'LEFT_MARGIN', 'RIGHT_MARGIN', 'PRICE_ID' => 'PRICE_GROUP.PRICE_ID'))
            ->setFilter(array('PRICE_GROUP.PRICE_ID' => $prices))
            ->exec();
        $groups = array();
        while ($group = $result->fetch()) {
            $id = $group['ID'];
            $group['CONDITIONS'] = array();
            $groups[$id] = $group;
        }
        return $groups;
    }

    static function getPriceGroupList($rootGroups) {
        $logic = array('LOGIC' => 'OR');
        foreach($rootGroups as $group){
            $logic[] = array(
                '>=LEFT_MARGIN' => $group['LEFT_MARGIN'],
                '<=RIGHT_MARGIN' => $group['RIGHT_MARGIN'],
            );
        }
        $groupList = PriceConditionGroupTable::getList(array(
            'order' => array('DEPTH' => 'DESC'),
            'filter' => array($logic),
        ));
        $groups = array();
        while ($group = $groupList->fetch()) {
            $id = $group['ID'];
            $groups[$id] = $group;
        }
        return $groups;
    }

    static function getPriceGroupConditionList($groups) {
        $conditionList = PriceConditionTable::getList(array(
            'filter' => array('GROUP_ID' => $groups),
        ));
        $conditions = array();
        while ($condition = $conditionList->fetch()) {
            $id = $condition['ID'];
            $conditions[$id] = $condition;
        }
        return $conditions;
    }

    function getPriceByTimestamp($time) {
        foreach($this->prices as $price) {
            $check = self::checkPrice($time, $price);
            if ($check && $price['PRICE'] > 0) {
                return $price['PRICE'];
            }
        }
        return false;
    }

    static function checkPrice($time, $price) {
        $check = true;
        if (!empty($price['GROUPS'])) {
            $check = self::checkGroups($time, $price['GROUPS']);
        }
        return $check;
    }

    static function checkGroups($time, $groups) {
        foreach($groups as &$group) {
            $logic = $group['LOGIC'];
            $group['check'] = ($logic == PriceConditionGroupTable::LOGIC_AND || $logic == PriceConditionGroupTable::LOGIC_NOT_AND);
        } unset($group);
        foreach($groups as $group) {
            if ($group['CONDITIONS']) {
                $check = self::checkGroupConditions($time, $group['CONDITIONS'], $group['LOGIC']);
                $group['check'] = Logic::calc($group['LOGIC'], $group['check'], $check);
            }
            $parentId = $group['GROUP_ID'];
            if (isset($groups[$parentId])) {
                $groups[$parentId]['check'] = Logic::calc($group['LOGIC'], $groups[$parentId]['check'], $group['check']);
            }
        }
        $rootGroup = end($groups);
        return $rootGroup['check'];
    }

    static function checkGroupConditions($time, $conditions, $logic) {
        $check = ($logic == PriceConditionGroupTable::LOGIC_AND || $logic == PriceConditionGroupTable::LOGIC_NOT_AND);
        $a1 = PriceConditionGroupTable::logicList();
        $a2 = PriceConditionTable::compareList();
        $a3 = PriceConditionTable::typeList();
        $first = reset($conditions);
//        custom_debug('--------------------------  --------------------------');
//        custom_debug('group ' . $first['GROUP_ID'] .   ' -  logic  ' . $a1[$logic]);
        foreach($conditions as &$condition) {
            $condition['COMPARE_LABEL'] = isset($a2[$condition['COMPARE']]) ? $a2[$condition['COMPARE']] : '';
            $condition['TYPE_LABEL'] = isset($a3[$condition['TYPE']]) ? $a3[$condition['TYPE']] : '';
            $result = Condition::check($condition, $time);
//            custom_debug('condition ' . $condition['ID'] . ' result: ' . ($result ? 'true' : 'false'));
            $check = Logic::calc($logic, $check, $result);
//            if (($logic == PriceConditionGroupTable::LOGIC_AND && !$result)
//                || ($logic == PriceConditionGroupTable::LOGIC_NOT_AND && $result)
//            ) {
//                $check = false;
//                break;
//            }
//            if (($logic == PriceConditionGroupTable::LOGIC_OR && $result)
//                || ($logic == PriceConditionGroupTable::LOGIC_NOT_OR && !$result)
//            ) {
//                $check = true;
//                break;
//            }

        }  unset($condition);
//        custom_debug('result: ' . ($check ? 'true' : 'false'));
//        custom_debug($conditions);
//        custom_debug('--------------------------  --------------------------');
        return $check;
    }
}