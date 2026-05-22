<?php
namespace Bid\Booking\UserType;

use CUserTypeString;
use CJSCore;
use CSite;


class IBlockTimestampDate extends CUserTypeString
{

    function GetIBlockPropertyDescription()
    {
        return array(
            "PROPERTY_TYPE" => "S",
            "USER_TYPE" => "date_unix_format",
            "DESCRIPTION" => "Дата в Unix формате",
            'GetPropertyFieldHtml' => array('IBlockTimestampDate', 'GetPropertyFieldHtml'),
            'GetAdminListViewHTML' => array('IBlockTimestampDate', 'GetAdminListViewHTML'),
        );
    }

    function getTimeStampToDate($timestamp)
    {

        global $DB;

        $tz = date_default_timezone_get();

        date_default_timezone_set('UTC');

        $date = (is_numeric($timestamp))
            ? date($DB->DateFormatToPHP(CSite::GetDateFormat("FULL")), $timestamp)
            : "";

        date_default_timezone_set($tz);

        return $date;
    }

    function getViewHTML($name, $value)
    {

        return self::getTimeStampToDate($value);
    }

    function getEditHTML($name, $value, $is_ajax = false)
    {

        CJSCore::Init(array("jquery"));

        $idInput = "input_" . time();

        $date = self::getTimeStampToDate($value);

        $html = "<input type='text' id='help_{$idInput}' name='help_{$name}' value='{$date}' />"
            . "<img src='/bitrix/js/main/core/images/calendar-icon.gif' class='calendar-icon'"
            . "onclick=\" BX.calendar({node:this, field:'help_{$name}', form: '', bTime: 'true', currentTime: '{$date}',bHideTime: 'true'});\""
            . "onmouseover=\"BX.addClass(this, 'calendar-icon-hover');\""
            . "onmouseout=\"BX.removeClass(this, 'calendar-icon-hover');\""
            . "border='0'/>";

        /* ?>
             <script>

                 $(function(){

                     var id = "<?=$idInput?>";

                     var $hiden = $("#" + id);
                     var $help = $("#help_" + id);

                     $help.change(function(){

                         console.log($help.val());

                         var d = new Date($(this).val()),
                             time = d.getTime() / 1000;

                         $hiden.val(d.getTime());

                         console.log(d.getTime());
                     });
                 });

             </script>
         <?*/


        return "<input type='text' readonly value=\"" . $date . "\" />"
        . "<input id='{$idInput}' type='hidden' name='" . $name . "' value='" . $value . "' />";


    }

    function GetEditFormHTML($arUserField, $arHtmlControl)
    {
        return self::getEditHTML($arHtmlControl['NAME'], $arHtmlControl['VALUE'], false);
    }

    function GetAdminListEditHTML($arUserField, $arHtmlControl)
    {
        return self::getViewHTML($arHtmlControl['NAME'], $arHtmlControl['VALUE'], true);
    }

 public function getAdminListViewHtml($userField, $additionalParameters)
{
    return self::getViewHTML(
        $userField['FIELD_NAME'],
        $userField['VALUE']
    );
}


    function GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName)
    {

        return $strHTMLControlName['MODE'] == 'FORM_FILL'
            ? self::getEditHTML($strHTMLControlName['VALUE'], $value['VALUE'], false)
            : self::getViewHTML($strHTMLControlName['VALUE'], $value['VALUE']);
    }

}
