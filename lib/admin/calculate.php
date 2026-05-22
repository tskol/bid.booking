<?php
/**
 * Created by PhpStorm.
 * User: Varion
 * Date: 25.09.15
 * Time: 6:32
 */

namespace Bid\Booking\Admin;
use Bitrix\Main\Entity\Query;
use Bid\Booking\PriceTable;
use Bid\Booking\PriceConditionTable;
use Bid\Booking\PriceConditionGroupTable;
use Bid\Booking\PriceConditionGroupPriceTable;


class Calculate {

    private $siteId;
    private $priceList = array();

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

    function getPriceByTimestamp($time, $sectionId=0) {
        foreach($this->prices as $price) {
            if(self::checkPrice($time, $price, $sectionId)) {
                if ($price['PRICE'] < 0){
                    return false;
                }
                return $price['PRICE'];
            }
        }
        return false;
    }

    static function checkPrice($time, $price, $sectionId=0) {
        $check = true;		
        if (!empty($price['GROUPS'])) {
            $check = self::checkGroups($time, $price['GROUPS']);
        }
		if ($sectionId>0 && !empty($price['SECTION_ID'])) {
			if (strpos($price['SECTION_ID'], $sectionId)===false) {
				$check = false;
			}
		}
		//if ($check) {
		// echo "<!--";	
			// print_r($sectionId);
			// print_r($price);
		// echo "-->";
		//}
        return $check;
    }

    static function checkGroups($time, $groups) {
        foreach($groups as &$group) {
            $logic = $group['LOGIC'];
            $group['check'] = ($logic == PriceConditionGroupTable::LOGIC_AND || $logic == PriceConditionGroupTable::LOGIC_NOT_AND);
        } unset($group);
        foreach($groups as &$group) {
            if ($group['CONDITIONS']) {
                $check = self::checkConditions($time, $group['CONDITIONS'], $group['LOGIC']);
                switch($group['LOGIC']) {
                    case PriceConditionGroupTable::LOGIC_AND:
                        $group['check'] = $group['check'] && $check;
                        break;
                    case PriceConditionGroupTable::LOGIC_OR:
                        $group['check'] = $group['check'] || $check;
                        break;
                    case PriceConditionGroupTable::LOGIC_NOT_AND:
                        $group['check'] = $group['check'] && !$check;
                        break;
                    case PriceConditionGroupTable::LOGIC_NOT_OR:
                        $group['check'] = $group['check'] || !$check;
                        break;
                }
            }
            $pid = $group['GROUP_ID'];
            if (isset($groups[$pid])) {
                switch($groups[$pid]['LOGIC']) {
                    case PriceConditionGroupTable::LOGIC_AND:
                        $groups[$pid]['check'] &= $groups[$pid]['check'] && $group['check'];
                        break;
                    case PriceConditionGroupTable::LOGIC_OR:
                        $groups[$pid]['check'] = $groups[$pid]['check'] || $group['check'];
                        break;
                    case PriceConditionGroupTable::LOGIC_NOT_AND:
                        $groups[$pid]['check'] = $groups[$pid]['check'] && !$group['check'];
                        break;
                    case PriceConditionGroupTable::LOGIC_NOT_OR:
                        $groups[$pid]['check'] = $groups[$pid]['check'] || !$group['check'];
                        break;
                }
            }
        }
        $rootGroup = end($groups);
        return $rootGroup['check'];
    }

    static  function checkConditions($time, $conditions, $logic) {
        $check = ($logic == PriceConditionGroupTable::LOGIC_AND || $logic == PriceConditionGroupTable::LOGIC_NOT_AND);
        foreach($conditions as $condition) {
            $result = self::checkCondition($condition, $time);
            if (($logic == PriceConditionGroupTable::LOGIC_AND && !$result)
                || ($logic == PriceConditionGroupTable::LOGIC_NOT_AND && $result)
            ) {
                $check = false;
                break;
            }
            if (($logic == PriceConditionGroupTable::LOGIC_OR && $result)
                || ($logic == PriceConditionGroupTable::LOGIC_NOT_OR && !$result)
            ) {
                $check = true;
                break;
            }

        }
        return $check;
    }

    public static function checkConditionCompare($type, $compare, $value1, $value2) {
        $check = false;
        switch($compare) {
            case PriceConditionTable::COMPARE_EQUAL:
                $check = ($value1 == $value2);
                break;
            case PriceConditionTable::COMPARE_NOT_EQUAL:
                $check = ($value1 != $value2);
                break;
            case PriceConditionTable::COMPARE_LESS_THAT:
                $check = ($value1 < $value2);
                break;
            case PriceConditionTable::COMPARE_MORE_THAT:
                $check = ($value1 > $value2);
                break;
            case PriceConditionTable::COMPARE_LESS_THAT_OR_EQUAL:
                $check = ($value1 <= $value2);
                break;
            case PriceConditionTable::COMPARE_MORE_THAT_OR_EQUAL:
                $check = ($value1 >= $value2);
                break;
        }
        return $check;
    }

    static function checkCondition($condition, $time) {
        $check = false;
        $value = $condition['VALUE'];
        $type = $condition['TYPE'];
        $compare = $condition['COMPARE'];
        switch($type) {
            case PriceConditionTable::TYPE_DATE:
				//echo $value;
				if (strlen($value)<12)
					$value .= ' 00:00:00';
                $date = \DateTime::createFromFormat('d.m.Y H:i:s', $value);
                $value = $date->getTimestamp();
                $check = self::checkConditionCompare($type, $compare, $time, $value);
                break;
            case PriceConditionTable::TYPE_YEAR:
                $year = date('Y', $time);
                $check = self::checkConditionCompare($type, $compare, $year, $value);
                break;
            case PriceConditionTable::TYPE_MONTH:
                $month =  date('n', $time);
                $check = self::checkConditionCompare($type, $compare, $month, $value);
                break;
            case PriceConditionTable::TYPE_WEEKDAY:
                $weekday =  date('N', $time);
                $check = self::checkConditionCompare($type, $compare, $weekday, $value);
                break;
            case PriceConditionTable::TYPE_DAY:
                $day =  date('j', $time);
                $check = self::checkConditionCompare($type, $compare, $day, $value);
                break;
            case PriceConditionTable::TYPE_HOUR:
                $hour = date('G', $time);
                $check = self::checkConditionCompare($type, $compare, $hour, $value);
                break;
        }
        return $check;
    }

}