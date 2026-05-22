<?php
namespace Bid\Booking\Booking;

use CAgent;
use CIBlockElement;
use CModule;

class OrderAgent
{
    /**
     * Для создания агента для проверки нового заказа.
     * Вызывается при добавлении нового элемента инфоблока Booking.
     *
     * @param int $orderId
     */
    public static function addCheckPaidAgent(int $orderId): void
    {
        if (!CModule::IncludeModule('iblock')) {
            return;
        }

    }

    /**
     * Для создания агента удаления просроченных заказов
     * Можно запускать, например, ежедневно
     */
    public static function addRemoveOverdueAgent(): void
    {
        if (!CModule::IncludeModule('iblock')) {
            return;
        }

        
    }
}
