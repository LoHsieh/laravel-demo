{{-- 訂單編號、訂單項目與金額，三封訂單 Email 共用。 --}}
<p style="margin:24px 0 8px;font-size:13px;color:#5f574d;letter-spacing:0.08em;">訂單編號 {{ $order->number }}</p>
<table role="presentation" style="width:100%;border-collapse:collapse;border-top:1px solid #d9d0c3;">
    @foreach ($order->items as $item)
        <tr style="border-bottom:1px solid #d9d0c3;">
            <td style="padding:12px 0;">
                {{ $item->product_name }}<br>
                <span style="font-size:13px;color:#5f574d;">{{ $item->label }}・{{ $item->grind->label() }} × {{ $item->quantity }}</span>
            </td>
            <td style="padding:12px 0;text-align:right;white-space:nowrap;">NT${{ number_format($item->lineTotal()) }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="padding:12px 0 0;color:#5f574d;">運費</td>
        <td style="padding:12px 0 0;text-align:right;">NT${{ number_format($order->shipping_fee) }}</td>
    </tr>
    <tr>
        <td style="padding:4px 0;font-weight:600;">總計</td>
        <td style="padding:4px 0;text-align:right;font-weight:600;">NT${{ number_format($order->total) }}</td>
    </tr>
</table>
<p style="margin:32px 0;">
    <a href="{{ route('account.orders.show', $order) }}" style="display:inline-block;background:#26221d;color:#f5f1ea;padding:14px 32px;text-decoration:none;letter-spacing:0.14em;">查看訂單</a>
</p>
