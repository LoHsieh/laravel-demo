<?php

namespace Database\Seeders;

use App\Cart\ShippingFee;
use App\Catalog\Grind;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Variant;
use App\Ordering\OrderStatus;
use App\Ordering\PaymentStatus;
use App\Ordering\PlaceOrder;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * 數筆不同狀態的訂單，讓後台的訂單列表、銷售概況與公開顧客帳號的會員中心一進去就有內容。
 * 下單時間以執行當下往回推，今日與本月的銷售概況都有數字。需在 ProductSeeder 與 DemoAccountSeeder 之後執行。
 *
 * 種子資料的庫存已經是扣除這些訂單之後的數量；待付款的訂單逾期取消時，照常歸還庫存保留。
 * 付款是種子資料，沒有實際經過綠界，標記為模擬付款。
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // 只在剛建立的資料庫上建立，重複執行不會多出一份訂單。
        if (Order::exists()) {
            return;
        }

        $demo = Customer::where('email', DemoAccountSeeder::CUSTOMER_EMAIL)->firstOrFail();
        $demo->update(['recipient_name' => '林小美', 'recipient_phone' => '0912-345-678', 'recipient_address' => '台北市大安區復興南路一段 100 號']);
        $chen = $this->customer('chen@example.com', '陳大文', '0922-111-333', '新北市板橋區文化路一段 25 號');
        $wang = $this->customer('wang@example.com', '王怡君', '0933-222-444', '台中市西區公益路 68 號');

        // 公開顧客帳號的訂單：待付款可以實際用測試卡付款，已出貨可以看到出貨時間。
        $this->order($demo, OrderStatus::PendingPayment, now()->subMinutes(5), [
            ['衣索比亞 古吉 日曬', 250, Grind::PourOver, 1],
        ]);
        $this->order($demo, OrderStatus::Shipped, now()->subDays(3), [
            ['耶加雪菲 孔加 水洗', 250, Grind::PourOver, 1],
            ['哥倫比亞 慧蘭 水洗', 250, Grind::WholeBean, 1],
        ], shippedAt: now()->subDays(2));
        $this->order($demo, OrderStatus::Completed, now()->subDays(12), [
            ['巴西 喜拉朵 日曬', 500, Grind::Espresso, 1],
        ], shippedAt: now()->subDays(11));
        $this->order($demo, OrderStatus::Cancelled, now()->subDays(6), [
            ['巴拿馬 波奎特 日曬', 100, Grind::WholeBean, 1],
        ], paid: false);

        // 其他顧客的訂單，讓後台的列表與銷售概況更完整。
        $this->order($chen, OrderStatus::Paid, $this->earlierToday(40), [
            ['耶加雪菲 孔加 水洗', 100, Grind::PourOver, 2],
            ['肯亞 涅里 AA 水洗', 250, Grind::PourOver, 1],
        ]);
        $this->order($wang, OrderStatus::Paid, $this->earlierToday(15), [
            ['哥斯大黎加 塔拉珠 蜜處理', 100, Grind::FrenchPress, 1],
        ]);
        $this->order($chen, OrderStatus::Shipped, now()->subDays(2), [
            ['衣索比亞 古吉 日曬', 100, Grind::PourOver, 2],
        ], shippedAt: now()->subDay());
        $this->order($wang, OrderStatus::Completed, now()->subDays(20), [
            ['巴西 喜拉朵 日曬', 250, Grind::Espresso, 2],
            ['哥倫比亞 慧蘭 水洗', 100, Grind::Espresso, 1],
        ], shippedAt: now()->subDays(19));
        // 顧客取消後才收到付款成功通知，需由店家人工處理。
        $this->order($wang, OrderStatus::PaymentException, now()->subDay(), [
            ['肯亞 涅里 AA 水洗', 100, Grind::WholeBean, 1],
        ]);
    }

    /**
     * 不公開帳密的顧客，只用來擁有訂單。
     */
    private function customer(string $email, string $name, string $phone, string $address): Customer
    {
        return Customer::create([
            'email' => $email,
            'password' => Str::random(32),
            'recipient_name' => $name,
            'recipient_phone' => $phone,
            'recipient_address' => $address,
        ]);
    }

    /**
     * 今天稍早的時間；剛過午夜時改用今天（店家時區）的開始，訂單仍計入今日的營收。
     */
    private function earlierToday(int $minutes): CarbonInterface
    {
        $startOfToday = now(config('app.shop_timezone'))->startOfDay();

        return Carbon::instance(now()->subMinutes($minutes))->max($startOfToday);
    }

    /**
     * @param  list<array{string, int, Grind, int}>  $items  咖啡豆名稱、規格重量、研磨方式、數量
     */
    private function order(
        Customer $customer,
        OrderStatus $status,
        CarbonInterface $placedAt,
        array $items,
        ?CarbonInterface $shippedAt = null,
        bool $paid = true,
    ): void {
        $lines = collect($items)->map(function (array $item) {
            [$productName, $weight, $grind, $quantity] = $item;
            $variant = Variant::whereRelation('product', 'name', $productName)->where('weight_grams', $weight)->firstOrFail();

            return [...OrderItem::snapshotOf($variant), 'grind' => $grind, 'unit_price' => $variant->price, 'quantity' => $quantity];
        });
        $subtotal = $lines->sum(fn (array $line) => $line['unit_price'] * $line['quantity']);
        $shippingFee = ShippingFee::for($subtotal);

        $order = new Order([
            'number' => Order::newNumber($placedAt),
            'status' => $status,
            'recipient_name' => $customer->recipient_name,
            'recipient_phone' => $customer->recipient_phone,
            'recipient_address' => $customer->recipient_address,
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
            'payment_due_at' => $placedAt->copy()->addMinutes(PlaceOrder::PAYMENT_WINDOW_MINUTES),
        ]);
        $order->customer()->associate($customer);
        $order->forceFill(['created_at' => $placedAt, 'updated_at' => $shippedAt ?? $placedAt, 'shipped_at' => $shippedAt])->save();
        $order->items()->createMany($lines->all());

        if ($status !== OrderStatus::PendingPayment && $paid) {
            $paidAt = $placedAt->copy()->addMinutes(3);

            $order->payments()->create([
                'merchant_trade_no' => Payment::newMerchantTradeNo($order),
                'gateway_trade_no' => $paidAt->format('ymdHis').random_int(1000, 9999),
                'status' => PaymentStatus::Succeeded,
                'amount' => $order->total,
                'simulated' => true,
                'paid_at' => $paidAt,
            ]);
        }
    }
}
