<?php

namespace App\Mail;

/**
 * 付款成功：讓顧客確定店家已收到款項（US 52）。
 */
class OrderPaid extends OrderMail
{
    protected function subjectLine(): string
    {
        return "焙日訂單 {$this->order->number} 付款成功";
    }

    protected function template(): string
    {
        return 'mail.orders.paid';
    }
}
