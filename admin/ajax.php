<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

use Bid\Booking\PriceTable;
use Bid\Booking\PriceConditionGroupPriceTable;
use Bid\Booking\PriceConditionGroupTable;
use Bid\Booking\PriceConditionTable;
use Bid\Booking\Admin\PriceHelper;

if (CModule::IncludeModule("bid.booking") && CModule::IncludeModule("iblock")) {

    $timeBlocks = array();
    for ($i = 0; $i < $countBlock; $i++) {
        $time = $i * $limitTime;
        $hour = intval($time / 60);
        $minutes = $time - ($hour * 60);
        if ($minutes < 10) {
            $minutes = '0' . $minutes;
        }
        $timeBlocks[] =  $hour . ':' . $minutes;
    }
}

$hours = array();
for($i = 0; $i <= 24; $i += 3) {
    $hours[] = $i . ':00';
}
$limitTime = 60;
$countBlock = intval((24 * 60) / $limitTime);

$ruler = array();
$hourCount = count($hours) - 1;
foreach($hours as $key => $hour) {
    $attr = '';
    $class = '';
    if ($key == 0) {
        $class = 'first';
    } elseif ($key == $hourCount) {
        $class = 'last';
    } else {
        $class = 'help-left';
        $attr = ' style="width: 14.28%;"';
    }
    $ruler[] = array(
        'attr' => $attr,
        'class' => $class,
        'text' => $hour,
    );
}

$conditionList = array();
$conditionList['day'] = array(
    'groups' => array(),
);

$weekdays = array('Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');
foreach($weekdays as &$weekday) {
    $weekday = array(
        'label' => $weekday,
        'groups' => array(),
    );
} unset($weekday);

$conditionList['weekdays'] = $weekdays;

$conditionList['calender'] = array(
    'groups' => array(),
);

$dbList = PriceTable::getList(array(
    'filter' => array(
        'ENTITY' => 'IBLOCK_4_ELEMENT',
        'ENTITY_ID' => intval($_REQUEST['id']),
    ),
));

$list = array();
while($item = $dbList->fetch()) {
    $list[$item['ID']] = $item;
    $list[$item['ID']]['GROUPS'] = PriceHelper::getGroupsByPriceId($item['ID']);
}

foreach($list as $item) {

    foreach($item['GROUPS'] as $group) {

        $type = 'default_day';
        $timeFrom = '';
        $weekday = '';
        $date = '';

        foreach($group['CONDITIONS'] as $condition) {

            if ($condition['TYPE'] == PriceConditionTable::TYPE_WEEKDAY) {
                $type = 'default_weekday';
                $weekday = $condition['VALUE'];
            } elseif ($condition['TYPE'] == PriceConditionTable::TYPE_DATE) {
                $type = 'date';
                $date = explode('-', $condition['VALUE']);
                $date = array_reverse($date);
                $date = implode('.', $date);
            } elseif ($condition['TYPE'] == PriceConditionTable::TYPE_TIME
                && $condition['COMPARE'] == PriceConditionTable::COMPARE_MORE_THAT_OR_EQUAL
            ) {
                $timeFrom = $condition['VALUE'];
            }
        }

        $arr = explode(':', $timeFrom);
        $hours = $arr[0];
        $minutes = $arr[1];
        $left = intval(($hours + $minutes / 60) * ($countBlock * 50) / 24);

        if ($type == 'default_day') {
            $conditionList['day']['groups'][] = array(
                'left' => $left,
                'price' => $item['PRICE'],
                'time' => $timeFrom,
            );
        } elseif ($type == 'default_weekday') {
            $conditionList['weekdays'][$weekday]['groups'][] = array(
                'left' => $left,
                'price' => $item['PRICE'],
                'time' => $timeFrom,
            );
        } elseif ($type == 'date') {
            $conditionList['calender'][$date]['groups'][] = array(
                'left' => $left,
                'price' => $item['PRICE'],
                'time' => $timeFrom,
            );
        }
    }
}
?>

<form class="bxd-quest-schedule" action="/ajax/save.php">
    <input name="id" value="<?=intval($_REQUEST['id']);?>" type="hidden">
    <div class="two-column">
        <div class="column-left help-left">
            <div class="condition-tabs">
                <div class="condition-tab condition-day btn active">День</div>
                <div class="condition-tab condition-weekdays">
                    <div class="title btn">Дни недели</div>
                    <div class="body">
                        <ul style="display: block; margin: 0; padding: 0;">
                            <li class="help-left">Пн</li>
                            <li class="help-left">Вт</li>
                            <li class="help-left">Ср</li>
                            <li class="help-left">Чт</li>
                            <li class="help-left">Пт</li>
                            <li class="help-left">Сб</li>
                            <li class="help-left">Вс</li>
                        </ul>
                        <div class="clear-fix"></div>
                    </div>
                </div>
                <div class="condition-tab condition-calender">
                    <div class="title btn">Календарь</div>
                    <div class="body">
                        <div id="bxd-condition-datepicker"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="column-right help-right noselect condition-tab-boxes">
            <div class="condition-tab-box active ruler-time-date condition-day-box">
                <div class="ruler-hour">
                    <?php foreach($ruler as $item): ?>
                    <div class="<?=$item['class'];?>"<?=$item['attr'];?>><?=$item['text'];?></div>
                    <?php endforeach; ?>
                    <div class="clear-fix"></div>
                </div>
                <div class="row" style="position: relative;">
                    <?php foreach($conditionList['day']['groups'] as $item): ?>
                        <div class="item active" style="left: <?=$item['left']?>px;">
                            <div class="time"><?=$item['time'];?></div>
                            <div class="price"><?=$item['price'];?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="condition-tab-box condition-weekdays-box">
                <?php foreach($conditionList['weekdays'] as $weekday): ?>
                <div class="condition-weekday-box">
                    <div class="label"><?=$weekday['label']; ?></div>
                    <div class="ruler-time-date">
                        <div class="ruler-hour">
                            <?php foreach($ruler as $item): ?>
                                <div class="<?=$item['class'];?>"<?=$item['attr'];?>><?=$item['text'];?></div>
                            <?php endforeach; ?>
                            <div class="clear-fix"></div>
                        </div>
                        <div class="row" style="position: relative;">
                            <?php foreach($weekday['groups'] as $item): ?>
                                <div class="item active" style="left: <?=$item['left']?>px;">
                                    <div class="time"><?=$item['time'];?></div>
                                    <div class="price"><?=$item['price'];?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="condition-tab-box condition-calenders-box condition-tab-calender">
                <?php foreach($conditionList['calender'] as $key => $date): ?>
                <div id='condition-calender-box-<?=str_replace('.', '-', $key);?>' class="condition-calender-box">
                    <div class="label"><?=$key; ?></div>
                    <div class="ruler-time-date">
                        <div class="ruler-hour">
                            <?php foreach($ruler as $item): ?>
                                <div class="<?=$item['class'];?>"<?=$item['attr'];?>><?=$item['text'];?></div>
                            <?php endforeach; ?>
                            <div class="clear-fix"></div>
                        </div>
                        <div class="row" style="position: relative;">
                            <?php foreach($date['groups'] as $item): ?>
                                <div class="item active" style="left: <?=$item['left']?>px;">
                                    <div class="time"><?=$item['time'];?></div>
                                    <div class="price"><?=$item['price'];?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="clear-fix"></div>
</form>
