@extends('mail.layout')

@section('content')
    <p>你好：</p>
    <p>謝謝你在焙日訂購咖啡豆，訂單已經成立。請在 <strong>{{ \App\Mail\OrderMail::shopTime($order->payment_due_at) }}</strong> 前完成付款，逾期訂單會自動取消，咖啡豆會放回你的購物車。</p>
    @include('mail.orders.summary')
@endsection
