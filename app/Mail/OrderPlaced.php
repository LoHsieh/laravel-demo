<?php

namespace App\Mail;

/**
 * 訂單成立：附上訂單內容與付款期限（US 51）。
 */
class OrderPlaced extends OrderMail
{
    protected function subjectLine(): string
    {
        return "焙日訂單 {$this->order->number} 已成立，請於 ".self::shopTime($this->order->payment_due_at).' 前付款';
    }

    protected function template(): string
    {
        return 'mail.orders.placed';
    }
}
