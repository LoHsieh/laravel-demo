@extends('mail.layout')

@section('content')
    <p>你好：</p>
    <p>我們已經收到你的付款，接下來會依訂單研磨、包裝咖啡豆，出貨時會再寄信通知你。</p>
    @include('mail.orders.summary')
@endsection
