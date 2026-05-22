<?
$MESS ['BXD.BOOKING_MODULE_NAME'] = 'B-ID: Модуль Бронирования';
$MESS ['BXD.BOOKING_MODULE_DESCRIPTION'] = 'Настройки бронирования';
$MESS ['Bid_PARTNER'] = 'Битриксоид';
$MESS ['Bid_PARTNER_URI'] = 'https://b-id.ru';
$MESS ['BXD.IBLOCKTYPE_NAME'] = 'BXD Type';
$MESS ['BXD.SALE_INSTALL_TITLE'] = 'Установка модуля "Бронирование"';
$MESS ['BXD.SALE_UNINSTALL_TITLE'] = 'Удаление модуля "Бронироване"';
$MESS ['BXD.SALE_DENIED'] = "доступ закрыт";
$MESS ['BXD.SALE_OPENED'] = "доступ открыт";
$MESS ['BXD.SALE_FULL'] = "полный доступ";


$MESS["BITRIXOID_BOOKING_EVENT_NAME"] = "Новое бронирование";
$MESS["BITRIXOID_BOOKING_EVENT_DESC"] = "
#BOOKING_ID# - ID бронирования
#BOOKING_TIME_FROM# - Время начала
#BOOKING_TIME_TO# - Время окончания
#BOOKING_DATE# - Дата
#EMAIL# - Email
#FULL_NAME# - ФИО
#PRICE# - Цена
#MORE_INFO# - комметарий
#SECTION# - Раздел
";

$MESS["BITRIXOID_BOOKING_SUBJECT"] = "#SITE_NAME#: Ваше бронирование №#BOOKING_ID#";
$MESS["BITRIXOID_BOOKING_MESSAGE"] = "
Информационное сообщение сайта #SITE_NAME#
------------------------------------------

Уважаемый #FULL_NAME#,

Ваш номер бронирования №#BOOKING_ID# от #BOOKING_DATE# принята.

Раздел: #SECTION#
Период: c #BOOKING_TIME_FROM# по #BOOKING_TIME_TO# 
Стоимость: #PRICE#
Комментарий: #MORE_INFO#

Пожалуйста, при обращении к администрации сайта #SITE_NAME# (https://#SERVER_NAME#/)
ОБЯЗАТЕЛЬНО указывайте номер своей брони - #BOOKING_ID#.

Спасибо за ваш выбор!

#SITE_NAME#
https://#SERVER_NAME#/bid.booking/
";

$MESS["BITRIXOID_BOOKING_SUBJECT_ADMIN"] = "#SITE_NAME#: Новое бронирование №#BOOKING_ID#";
$MESS["BITRIXOID_BOOKING_MESSAGE_ADMIN"] = "
Информационное сообщение сайта #SITE_NAME#
------------------------------------------

Новая бронь №#BOOKING_ID# от #BOOKING_DATE# 
ФИО: #FULL_NAME#
E-mail: #CLIENT_EMAIL#

Раздел: #SECTION#
Период: c #BOOKING_TIME_FROM# по #BOOKING_TIME_TO# 
Стоимость: #PRICE#
Комментарий: #MORE_INFO#

#SITE_NAME#
https://#SERVER_NAME#/bid.booking/
";
