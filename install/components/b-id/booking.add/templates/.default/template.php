<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

global $USER;

Loc::loadMessages(__FILE__);


$arSection = $arResult["SECTIONS"][$arResult["CURRENT_SECTION"]];

$months = array(
    1 => Loc::getMessage('BOOKING_MONDAY'),
    2 => Loc::getMessage('BOOKING_TUESDAY'),
    3 => Loc::getMessage('BOOKING_WEDNESDAY'),
    4 => Loc::getMessage('BOOKING_THURSDAY'),
    5 => Loc::getMessage('BOOKING_FRIDAY'),
    6 => Loc::getMessage('BOOKING_SATURDAY'),
    7 => Loc::getMessage('BOOKING_SUNDAY'),
);

$date = (isset($_REQUEST["start_time"])) ?  date("d.m.Y",$_REQUEST["start_time"]) : date("d.m.Y");

$arResult["COLORS"] = array(
    "#92FF77",
    "#0969A2",
    "#00AF64",
    "#ED002F",
    "#8C04A8",
    "#FFE200",
);


?>
<a name="page-title"></a>
<div class="booking-wrapper">
    <ul id="tabs">
        <?foreach($arResult["SECTIONS"] as $section):?>
            <li class="g-left">
                <a href="?SECTION_ID=<?=$section["ID"]?>#page-title" class="<?=($section["SELECTED"])?"selected":""?>">
                    <?=htmlspecialcharsbx($section["NAME"])?>
                </a>
            </li>
			<?if($section["SELECTED"]){?>
				<input type="hidden" id="section_id" value="<?=$section["ID"]?>" />
			<?}?>
        <?endforeach?>
        <li class="g-clr"></li>
    </ul>
    <div class="description">
		<? if ($arParams['MODE']!='EDIT') { ?>
        <div class="g-left">
            <?
            $imgSrc = '';
            if (!empty($arSection['PICTURE'])) {
                $file = \CFile::GetFileArray($arSection['PICTURE']);
                if ($file) {
                    $imgSrc = $file['SRC'];
                }
            }
            ?>
            <?php if ($imgSrc): ?>
                <img src="<?=htmlspecialcharsbx($imgSrc)?>" title="<?=htmlspecialcharsbx($arSection['NAME'])?>" />
            <?php endif; ?>
        </div>

        <div class="g-right">
            <h2><?=htmlspecialcharsbx($arSection["NAME"])?></h2>
            <span><?=$arSection["DESCRIPTION"]?></span>
        </div>

        <div class="g-clr"></div>
		<? } ?>

        <div class="datepicker-wrapper">
            <span><?=Loc::getMessage('BOOKING_SELECT_DATE')?></span>
            <input type="text" id="datepicker" value="<?=htmlspecialchars($date)?>" class="button">
        </div>
    </div>
	<div class="g-clr"></div>
	<? 
	if ($arParams['MODE']=='EDIT' && !CSite::InGroup(TENNIS_OPERATOR_USER_GROUP_IDS)) { 
		echo "Wrong user!";
		return;
	} 
	?>


    <div class="booking-wrap">
        <div class="column-time g-left">
            <div class="button-wrap">
                <?if ($arResult["LINK_PREV_INTERVAL"]):?>
                    <a class="button-left" href="<?=$arResult["LINK_PREV_INTERVAL"]?>#page-title"></a>
                <?endif;?>
            </div>
            <div class="s-time-box">
                <table>
                    <?foreach($arResult["ROWS"] as $rows):?>
                        <tr>
                            <td>
                                <div class="s-time">
                                    <div class="begin g-left">
                                        <span class="hour"><?=($rows["HOUR"] < 10 ) ? '0' . $rows["HOUR"] : $rows["HOUR"] ?></span><span class="minutes">00</span>
                                    </div>
                                    <div class="end">
                                        <span class="hour"><?=$rows["HOUR"] + $rows["UNIT_OF_TIME"] < 10 ? "0" . ($rows["HOUR"] + $rows["UNIT_OF_TIME"]) : ($rows["HOUR"] + $rows["UNIT_OF_TIME"])?></span><span class="minutes">00</span>
                                    </div>
                                    <div class="g-clr"></div>
                                </div>
                            </td>
                        </tr>
                    <?endforeach?>
                </table>
            </div>
        </div>

        <div class="booking g-left mm-<?=$arParams['MODE']?>" id="booking-1" data-section-id="<?=$arResult["CURRENT_SECTION"]?>">
            <table cellpadding="0" cellspacing="0">
                <thead>
                <tr>
                    <?foreach($arResult["HEADER"] as $header):?>
                        <td class='d<?=$header["WEEK_DAY"]?>'>
                            <div><b><?=$header["DATE"]?></b></div>
                        </td>
                    <?endforeach?>
                </tr>
                <tr>
                    <?foreach($arResult["HEADER"] as $header):?>
                        <td class='d<?=$header["WEEK_DAY"]?>'>
                            <div><?=$months[$header["WEEK_DAY"]]?></div>
                        </td>
                    <?endforeach?>
                </tr>
                </thead>
                <tbody>
                <?foreach($arResult["ROWS"] as $rows):?>
                    <tr class='h7'>
                        <?foreach($rows["COLUMNS"] as $columns):
							$statusText = '';
							$printInfo ='';
							switch($columns["STATUS"]) {
								case "NA":
									$statusText = Loc::getMessage('BOOKING_NOT_AVAILABLE');
									break;
								case "free":
									$statusText = ($columns["PRICE"])?$columns["PRICE"]:Loc::getMessage('BOOKING_AVAILABLE');
									$printInfo = ($columns["PRICE"])?$columns["PRICE"]:'';
									break;
								case "can_not_booked":
									$statusText = Loc::getMessage('BOOKING_NOT_AVAILABLE_TIME');
									$printInfo = ($columns["PRICE"])?$columns["PRICE"]:'';
									break;
								case "busy":
									$statusText = Loc::getMessage('BOOKING_BUSY');
									$printInfo = $statusText;
									break;
								case "mine":
									$statusText = $columns['ITEM']["PROPERTIES"]["PAID"]["VALUE"]
										? Loc::getMessage('BOOKING_PAID')
										: Loc::getMessage('BOOKING_MY');
									$printInfo = $statusText;
									break;
								default:
									$statusText = '';
									$printInfo = '-';
							}
							//print_r($columns);
							//print_r($columns['ITEM']);
							
							
							if($arParams['MODE']=='EDIT') {

								$style = ($columns["ITEM"]["PROPERTIES"]["COLOR"]["VALUE"])
										? 'style="background-color: ' . $columns["ITEM"]["PROPERTIES"]["COLOR"]["VALUE"] . ';"'
										: '';

								if ($columns["STATUS"] != "empty") {
									$printInfo = ($columns["ITEM"]) 
										? '#' . $columns["ITEM"]["ID"] . '<br>' . $columns["ITEM"]["PROPERTIES"]["FULL_NAME"]["VALUE"]
										: $columns["PRICE"];
                                }
								//print_r($columns['ITEM']["PROPERTIES"]["PAID"]);
								?>
								<td class='d<?=$columns["WEEK_DAY"]?> <?=$columns["HTMLCLASS"]?><?=$columns['ITEM']["PROPERTIES"]["PAID"]["VALUE"] ? " paid" : ""?>' 
									data-id="<?=$columns['ITEM']["ID"]?>" data-timestamp="<?=$columns['TIMESTAMP']?>" data-price="<?=$columns['PRICE']?>"
									title="<?=$statusText?>" status="<?=$columns["STATUS"]?>" data-edit="<?=$columns["EDITABLE"]?>"
									data-full_name="<?=$columns['ITEM']["PROPERTIES"]["FULL_NAME"]["VALUE"]?>" 
									data-phone="<?=$columns['ITEM']["PROPERTIES"]["PHONE"]["VALUE"]?>" 
									data-more_info="<?=$columns['ITEM']["PROPERTIES"]["MORE_INFO"]["VALUE"]?>" 
									data-paid="<?=$columns['ITEM']["PROPERTIES"]["PAID"]["VALUE"]?>"
									data-color="<?=$columns['ITEM']["PROPERTIES"]["COLOR"]["VALUE"]?>"
									>
									<div <?=$style?>><?=$printInfo?></div>
								</td>
								<?
							} else {	
								?>
								<td class='d<?=$columns["WEEK_DAY"]?> <?=$columns["HTMLCLASS"]?><?=$columns['ITEM']["PROPERTIES"]["PAID"]["VALUE"] ? " paid" : ""?>' 
									data-id="<?=$columns['ITEM']["ID"]?>" data-timestamp="<?=$columns['TIMESTAMP']?>" data-price="<?=$columns['PRICE']?>"
									title="<?=$statusText?>" status="<?=$columns["STATUS"]?>">
									<div><?=$printInfo?></div>
								</td>							
							<? } ?>
                        <?endforeach?>
                    </tr>
                <?endforeach?>
                </tbody>
            </table>
        </div>

        <div class="column-time g-right">
            <div class="button-wrap">
                <?if ($arResult["LINK_NEXT_INTERVAL"]):?>
                    <a class="button-right" href="<?=$arResult["LINK_NEXT_INTERVAL"]?>#page-title"></a>
                <?endif?>
            </div>
            <div class="s-time-box">
                <table>
                    <?foreach($arResult["ROWS"] as $rows):?>
                        <tr>
                            <td>
                                <div class="s-time">
                                    <div class="g-left">
                                        <span class="hour"><?=($rows["HOUR"] < 10 ) ? '0' . $rows["HOUR"] : $rows["HOUR"] ?></span><span class="minutes">00</span>
                                    </div>
                                    <div class="end">
                                        <span class="hour"><?=$rows["HOUR"] + $rows["UNIT_OF_TIME"] < 10 ? "0" . ($rows["HOUR"] + $rows["UNIT_OF_TIME"]) : ($rows["HOUR"] + $rows["UNIT_OF_TIME"])?></span><span class="minutes">00</span>
                                    </div>  
                                    <div class="g-clr"></div>
                                </div>
                            </td>
                        </tr>
                    <?endforeach?>
                </table>
            </div>
        </div>
        <div class="g-clr"></div>
    </div>
</div>

<!-- dailog bron -->
<div id="booking-make" title="<?=Loc::getMessage('BOOKING_ORDER_MADE')?>" data-mode="<?=$arParams['MODE']?>">
	<div class="date f-part">
		<span class="label"><?=Loc::getMessage('BOOKING_TIME')?> </span> <span class="value"></span>
	</div>
	<div class="price f-part">
		<span class="label"><?=Loc::getMessage('BOOKING_PRICE')?> </span> <span class="value"></span> &#8381;
	</div>
	<div class="f-part">
		<div class="field">
			<label for="bi-full-name" class="g-left" style="width:74px;" ><?=Loc::getMessage('BOOKING_FULL_NAME')?>:</label>
			<input type="text" name="full_name" value="<?=$arResult["BUYER"]["FULL_NAME"]?>" id="bi-full-name" class="g-left text ui-widget-content ui-corner-all">
			<div class="g-clr"></div>
		</div>
		<div class="field">
			<label for="bi-phone" class="g-left"><?=Loc::getMessage('BOOKING_PHONE')?>:</label>
			<input type="text" name="phone" id="bi-phone" value="<?=$arResult["BUYER"]["PHONE"]?>" class="g-left text ui-widget-content ui-corner-all">
			<div class="g-clr"></div>
		</div>
		<?if(!$USER->IsAuthorized()):?>
			<div class="field">
				<label for="bi-email" class="g-left"><?=Loc::getMessage('BOOKING_EMAIL')?></label>
				<input type="text" name="email" id="bi-email" class="g-left text ui-widget-content ui-corner-all">
				<div class="g-clr"></div>
			</div>
		<?endif?>
	</div>
	<?if($arParams['MODE']=='EDIT'):?>
		<div class="date f-part">
			<input type="checkbox" name="paid" id="paid" class="paid"  /> <label for="paid"> <?=Loc::getMessage('BOOKING_ISPAID')?></label><br />
		</div>
		<div class="date f-part">
			<span><?=Loc::getMessage('BOOKING_COLOR')?></span>
			<span class="color-box"></span>
			<ul class="color-items">
				<?foreach($arResult["COLORS"] as $key=>$color):?>
					<li class="color" style="background: <?=$color?>"></li>
				<?endforeach?>
			</ul>
		</div>
	<?endif?>
	<div class="f-part">
		<label for="bi-more-info"><?=Loc::getMessage('BOOKING_COMMENT')?></label><br />
		<textarea id="bi-more-info" name="more_info" rows="7" cols="33" class="more-info text ui-widget-content ui-corner-all"></textarea>
	</div>
	<div class="payment-info"><?=Loc::getMessage('BOOKING_PAYMENT_INFO')?></div>
</div>

<div id="booking-pay" title="<?=Loc::getMessage('BOOKING_ORDER_MADE')?>">
	<br>
	<?=Loc::getMessage('BOOKING_ORDER_MADE_TXT')?><span class="booking-id"></span> <?=Loc::getMessage('BOOKING_MADE')?><br><br>
	<div class="payment-info">
		<? if ($arParams['MODE']!='EDIT') { ?>
			<?=Loc::getMessage('BOOKING_PAYMENT_INFO_2')?>
		<? } ?>	
	</div>
</div>

<div id="booking-paid" title="<?=Loc::getMessage('BOOKING_ORDER_MADE')?>">
	<br>
	<?=Loc::getMessage('BOOKING_ORDER_PAID')?> <span class="booking-id"></span>.
</div>


