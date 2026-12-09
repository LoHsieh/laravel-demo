<?php

namespace App\Mail;

use App\Models\Order;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * 寄給訂單擁有者的 Email，一律透過 Queue 寄出。
 *
 * 在資料庫交易中寄出時，交易提交後才放進 Queue：交易失敗就不寄，worker 也不會讀到尚未提交的訂單。
 */
abstract class OrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order)
    {
        $this->afterCommit();
    }

    abstract protected function subjectLine(): string;

    abstract protected function template(): string;

    public function envelope(): Envelope
    {
        return new Envelope(to: [$this->order->customer->email], subject: $this->subjectLine());
    }

    public function content(): Content
    {
        return new Content(view: $this->template());
    }

    /**
     * 以店家時區顯示的時間，與網站上的 <x-shop-time> 相同格式。
     */
    public static function shopTime(DateTimeInterface $at): string
    {
        return Carbon::instance($at)->setTimezone(config('app.shop_timezone'))->format('Y/m/d H:i');
    }
}
