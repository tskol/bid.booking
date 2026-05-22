<?php
namespace Bid\Booking;

use Bitrix\Main;
use Bitrix\Main\Entity;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

// Table with settings
class PriceConditionGroupTable extends Entity\DataManager
{
    const LOGIC_AND = 0;
    const LOGIC_OR = 1;
    const LOGIC_NOT_AND = 2;
    const LOGIC_NOT_OR = 3;

    public static function add($fields) {
        $result = parent::add($fields);
        self::rebuildMarginTable();
        return $result;
    }

    public static function update($ID, $fields) {
        $result = parent::update($ID, $fields);
        self::rebuildMarginTable();
        return $result;
    }

    public static function Delete($ID) {
        $result = parent::Delete($ID);
        self::rebuildMarginTable();
        return $result;
    }

	public static function logicList()
    {
        return array(
            self::LOGIC_AND => Loc::getMessage('PRICECONDITIONGROUP_LOGIC_AND'),
            self::LOGIC_OR => Loc::getMessage('PRICECONDITIONGROUP_LOGIC_OR'),
            self::LOGIC_NOT_AND => Loc::getMessage('PRICECONDITIONGROUP_LOGIC_NOT_AND'),
            self::LOGIC_NOT_OR => Loc::getMessage('PRICECONDITIONGROUP_LOGIC_NOT_OR'),
        );
    }

    public static function getTableName() {
        return 'bxd_booking_price_condition_group';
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
            'LOGIC' => array(
                'data_type' => 'integer',
            ),
            'LEFT_MARGIN' => array(
                'data_type' => 'integer',
            ),
            'RIGHT_MARGIN' => array(
                'data_type' => 'integer',
            ),
            'DEPTH' => array(
                'data_type' => 'integer',
            ),
        );
        return $fieldsMap;
    }

    public static function rebuildMarginTable() {
        $list = self::getList();
        $groups = array();
        while($group = $list->fetch()) {
            $id = $group['ID'];
            $groups[$id] = $group;
        }
        $groups = Admin\PriceHelper::sortTree($groups, 'ID', 'GROUP_ID');
        foreach($groups as &$group) {
            $parentId = $group['GROUP_ID'];
            if ($parentId && isset($groups[$parentId])) {
                $group['DEPTH'] = $groups[$parentId]['DEPTH'] + 1;
            } else {
                $group['DEPTH'] = 0;
            }
        } unset($group);

        $index = 1;
        $groupIds = array();
        $prevDepth = -1;
        foreach($groups as $id => $group) {
            $depth = $group['DEPTH'];
            if($prevDepth >= $depth) {
                for($i = $prevDepth; $i >= $depth; $i--) {
                    $_id = $groupIds[$i];
                    $groups[$_id]['RIGHT_MARGIN'] = $index;
                    $index++;
                }
            }
            $groups[$id]['LEFT_MARGIN'] = $index;
            $groupIds[$depth] = $group['ID'];
            $prevDepth = $depth;
            $index++;
        }
        for($i = $prevDepth; $i >= 0; $i--) {
            $length[$i] = $index;
            $id = $groupIds[$i];
            $groups[$id]['RIGHT_MARGIN'] = $index;
            $index++;
        }
        foreach($groups as $id => $group) {
            unset($group['ID']);
            parent::update($id, $group);
        }
    }
}
