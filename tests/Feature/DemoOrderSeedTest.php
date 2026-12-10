<?php

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Product;
use App\Ordering\OrderStatus;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(Product::imageDisk());
    $this->seed(DatabaseSeeder::class);
});

it('seeds 訂單 in every status so the 後台 order list has something under each filter', function (OrderStatus $status) {
    $this->actingAs(Admin::firstWhere('email', 'admin@example.com'), 'admin')
        ->get('/admin/orders?status='.$status->value)
        ->assertOk()
        ->assertDontSeeText("沒有{$status->label()}的訂單。");
})->with(OrderStatus::cases());

it('fills the 後台 sales overview with today\'s and this month\'s 營收', function () {
    $this->actingAs(Admin::firstWhere('email', 'admin@example.com'), 'admin')
        ->get('/admin')
        ->assertOk()
        ->assertDontSeeText('NT$0')
        ->assertDontSeeText('本月還沒有售出的咖啡豆。');
});

it('gives the public 顧客 account a few 訂單 of its own', function () {
    $this->actingAs(Customer::firstWhere('email', 'customer@example.com'), 'customer')
        ->get('/account')
        ->assertOk()
        ->assertDontSeeText('還沒有訂單。')
        ->assertSeeText([OrderStatus::PendingPayment->label(), OrderStatus::Shipped->label()]);
});
