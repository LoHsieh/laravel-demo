<?php

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

// 種子資料會把圖片放到咖啡豆圖片 disk 上，測試時不寫入真正的磁碟。
beforeEach(fn () => Storage::fake(Product::imageDisk()));

it('seeds a public 顧客 account that can sign in on the 前台 but not the 後台', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post('/admin/login', ['email' => 'customer@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->post('/login', ['email' => 'customer@example.com', 'password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticated('customer');
});

it('seeds a public 店家 account that can sign in on the 後台 but not the 前台', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');
    $this->assertAuthenticated('admin');
});

it('keeps one of each demo account, with the public password, when seeded again on every start', function () {
    $this->seed(DatabaseSeeder::class);
    Admin::where('email', 'admin@example.com')->update(['password' => bcrypt('changed')]);

    $this->seed(DatabaseSeeder::class);

    expect(Customer::where('email', 'customer@example.com')->count())->toBe(1)
        ->and(Admin::where('email', 'admin@example.com')->count())->toBe(1);
    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');
});
