@extends('mail.layout')

@section('content')
    <p>你好：</p>
    <p>你的咖啡豆已經出貨，將寄到 {{ $order->recipient_name }}（{{ $order->recipient_address }}）。收到後建議放在陰涼處，開封後盡早品嚐。</p>
    @include('mail.orders.summary')
@endsection
