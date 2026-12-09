<?php

namespace App\Mail;

/**
 * 已出貨：讓顧客知道咖啡豆已經在路上（US 60）。
 */
class OrderShipped extends OrderMail
{
    protected function subjectLine(): string
    {
        return "焙日訂單 {$this->order->number} 已出貨";
    }

    protected function template(): string
    {
        return 'mail.orders.shipped';
    }
}
