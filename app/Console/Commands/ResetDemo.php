<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * 把 demo 資料重置回種子狀態（ADR 0003）。這是刻意的行為，不是 bug：容器每次啟動時執行，
 * 而容器啟動代表前 15 分鐘沒有人在使用。只有 demo 模式啟用時才動作，避免在其他環境清掉資料。
 */
#[Signature('demo:reset')]
#[Description('Demo 模式下重建資料庫、載入種子資料，並刪除店家上傳的咖啡豆圖片')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->components->info('Demo 模式未啟用（DEMO_MODE），不重置資料。');

            return self::SUCCESS;
        }

        // 重建失敗時停下來：不刪圖片，並讓容器啟動失敗，而不是在殘缺的資料庫上提供網站。
        if ($this->call('migrate:fresh', ['--seed' => true, '--force' => true]) !== self::SUCCESS) {
            $this->components->error('重建 demo 資料庫失敗。');

            return self::FAILURE;
        }

        $this->deleteUploadedImages();

        return self::SUCCESS;
    }

    /**
     * 店家上傳的圖片直接放在 Product::IMAGE_DIRECTORY 底下，種子資料的圖片在子目錄（ProductSeeder::IMAGE_DIRECTORY），
     * 所以只刪這一層的檔案。資料庫重建後已經沒有咖啡豆使用它們，不刪的話儲存量只增不減（ADR 0008）。
     */
    private function deleteUploadedImages(): void
    {
        $disk = Storage::disk(Product::imageDisk());

        // 清除失敗不擋住啟動：資料已經重置，留下的圖片只多佔儲存空間，下次重置時再刪。
        try {
            $uploads = $disk->files(Product::IMAGE_DIRECTORY);
            $disk->delete($uploads);
        } catch (Throwable $e) {
            report($e);
            $this->components->warn('無法刪除店家上傳的咖啡豆圖片：'.$e->getMessage());

            return;
        }

        $this->components->info('已刪除 '.count($uploads).' 張店家上傳的咖啡豆圖片。');
    }
}
