<?php

$MESS['BXD.BOOKING_MODULE_NAME'] = 'B-ID: Booking';
$MESS['BXD.BOOKING_MODULE_DESCRIPTION'] = 'Booking settings';
$MESS['Bid_PARTNER'] = 'Bitrixoid';
$MESS['Bid_PARTNER_URI'] = 'https://b-id.ru';
$MESS['BXD.IBLOCKTYPE_NAME'] = 'BXD Type';
$MESS['BXD.SALE_INSTALL_TITLE'] = 'Installation of the "Booking" module';
$MESS['BXD.SALE_UNINSTALL_TITLE'] = 'Uninstallation of the "Booking" module';
$MESS['BXD.SALE_DENIED'] = "access denied";
$MESS['BXD.SALE_OPENED'] = "access granted";
$MESS['BXD.SALE_FULL'] = "full access";

$MESS["BITRIXOID_BOOKING_EVENT_NAME"] = "New booking";

$MESS["BITRIXOID_BOOKING_EVENT_DESC"] = "
#BOOKING_ID# - Booking ID
#BOOKING_TIME_FROM# - Start time
#BOOKING_TIME_TO# - End time
#BOOKING_DATE# - Date
#EMAIL# - Email
#FULL_NAME# - Full name
#PRICE# - Price
#MORE_INFO# - comment
#SECTION# - Section
";

$MESS["BITRIXOID_BOOKING_SUBJECT"] = "New booking №#BOOKING_ID#";
$MESS["BITRIXOID_BOOKING_MESSAGE"] = "
New booking created

Number: #BOOKING_ID#
Date: #BOOKING_DATE#
Time: #BOOKING_TIME_FROM# - #BOOKING_TIME_TO#
Section: #SECTION#
#MORE_INFO#

Full name: #FULL_NAME#
Email: #EMAIL#

Price: #PRICE#

#SITE_NAME#
https://#SERVER_NAME#/bid.booking/
";

$MESS["BITRIXOID_BOOKING_SUBJECT_ADMIN"] = "New booking for admin №#BOOKING_ID#";
$MESS["BITRIXOID_BOOKING_MESSAGE_ADMIN"] = "
New booking created

Number: #BOOKING_ID#
Date: #BOOKING_DATE#
Time: #BOOKING_TIME_FROM# - #BOOKING_TIME_TO#
Section: #SECTION#

Full name: #FULL_NAME#
Email: #CLIENT_EMAIL#

Price: #PRICE#

#MORE_INFO#

#SITE_NAME#
https://#SERVER_NAME#/bid.booking/
";