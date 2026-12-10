<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\Variant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 重置 demo 資料（ADR 0003）。重建資料庫的 DDL 會隱含提交 RefreshDatabase 的交易；
 * RefreshDatabase 偵測到後，下一個測試會重建資料庫。
 */
beforeEach(function () {
    Storage::fake(Product::imageDisk());
});

it('leaves the data and uploaded images alone when demo mode is off', function () {
    config(['demo.enabled' => false]);
    $upload = Storage::disk(Product::imageDisk())->putFileAs('products', fakeImage(), 'uploaded.jpg');
    $product = Product::factory()->has(Variant::factory())->create(['name' => '店家新增的咖啡豆', 'image' => $upload]);

    $this->artisan('demo:reset')->assertSuccessful();

    expect(Product::pluck('name')->all())->toBe(['店家新增的咖啡豆'])
        ->and($product->fresh()->image)->toBe($upload);
    Storage::disk(Product::imageDisk())->assertExists($upload);
});

it('puts the data back to the seeded state when demo mode is on', function () {
    config(['demo.enabled' => true]);
    $this->seed(DatabaseSeeder::class);
    Product::factory()->create(['name' => '店家新增的咖啡豆']);
    Product::where('name', '耶加雪菲 孔加 水洗')->update(['name' => '店家改過的名稱']);
    Admin::where('email', 'admin@example.com')->update(['password' => bcrypt('changed')]);

    $this->artisan('demo:reset')->assertSuccessful();

    expect(Product::where('name', '店家新增的咖啡豆')->exists())->toBeFalse()
        ->and(Product::where('name', '耶加雪菲 孔加 水洗')->exists())->toBeTrue();
    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');
});

it('deletes images uploaded through the 後台 but keeps the seed images', function () {
    config(['demo.enabled' => true]);
    $disk = Storage::disk(Product::imageDisk());
    $upload = $disk->putFileAs('products', fakeImage(), 'uploaded.jpg');

    $this->artisan('demo:reset')->assertSuccessful();

    $disk->assertMissing($upload);
    $seeded = Product::whereNotNull('image')->get();
    expect($seeded)->not->toBeEmpty();
    $seeded->each(fn (Product $product) => $disk->assertExists($product->image));
});

it('still resets the data when the image service cannot be reached', function () {
    config(['demo.enabled' => true]);
    Product::factory()->create(['name' => '店家新增的咖啡豆']);
    $unreachable = Mockery::mock(Filesystem::class);
    $unreachable->shouldReceive('exists', 'put', 'files', 'delete')->andThrow(new RuntimeException('R2 無法連線'));
    Storage::set(Product::imageDisk(), $unreachable);

    $this->artisan('demo:reset')->assertSuccessful();

    expect(Product::where('name', '店家新增的咖啡豆')->exists())->toBeFalse()
        ->and(Product::where('name', '耶加雪菲 孔加 水洗')->exists())->toBeTrue();
});

function fakeImage(): UploadedFile
{
    return UploadedFile::fake()->create('bag.jpg', 10, 'image/jpeg');
}
