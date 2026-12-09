<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * 重設密碼的連結。和訂單 Email 一樣透過 Queue 寄出：寄信服務拒收時（ADR 0009）不會讓申請頁面出錯，
 * 也就不會因為「只有已註冊的 Email 才出錯」而透露誰是顧客。
 */
class ResetCustomerPassword extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public readonly string $url;

    public function __construct(public readonly Customer $customer, string $token)
    {
        $this->url = route('password.reset', ['token' => $token, 'email' => $customer->email]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '重設你的焙日密碼');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.reset-customer-password');
    }
}
