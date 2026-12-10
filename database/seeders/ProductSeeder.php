<?php

namespace Database\Seeders;

use App\Models\FlavorNote;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProductSeeder extends Seeder
{
    private const FLAVOR_NOTES = ['花香', '果酸', '堅果', '巧克力'];

    /**
     * 種子資料的圖片在咖啡豆圖片 disk 上的位置（ADR 0008）。在 Worker 提供的 products/ 底下，
     * 但與店家上傳的圖片分開，重置 demo 資料時不會被刪除（見 ResetDemo）。
     */
    public const IMAGE_DIRECTORY = Product::IMAGE_DIRECTORY.'/seed';

    public function run(): void
    {
        $this->publishImages();

        // 種子資料可以在既有的資料庫上重複執行（例如本機），因此以名稱與重量比對，避免重複建立。
        $flavorNotes = collect(self::FLAVOR_NOTES)
            ->mapWithKeys(fn (string $name) => [$name => FlavorNote::firstOrCreate(['name' => $name])->id]);

        // 依上架先後排列，最後一支是最新上架。
        foreach ($this->products() as [$attributes, $flavors, $variants]) {
            $product = Product::firstOrCreate(['name' => $attributes['name']], $attributes);

            $product->flavorNotes()->syncWithoutDetaching($flavorNotes->only($flavors)->values());

            foreach ($variants as $variant) {
                $product->variants()->firstOrCreate(['weight_grams' => $variant['weight_grams']], $variant);
            }
        }
    }

    /**
     * 把 repo 裡的種子圖片（database/seeders/images）放到圖片 disk 上。已經存在就不再上傳，
     * 每次重置只寫入路徑（ADR 0003）。瀏覽器會長期快取圖片（Worker 的 immutable 標頭），
     * 修改圖片內容時要一併換檔名。
     */
    private function publishImages(): void
    {
        $disk = Storage::disk(Product::imageDisk());

        // 圖片服務連不上時照常載入其他種子資料：網站可以啟動，只是咖啡豆暫時顯示破圖。
        try {
            foreach (File::files(__DIR__.'/images') as $file) {
                $path = self::IMAGE_DIRECTORY.'/'.$file->getFilename();

                if (! $disk->exists($path)) {
                    // 明確指定類型：R2 依上傳時的 Content-Type 回應，類型不對的 SVG 在 <img> 中無法顯示。
                    $disk->put($path, $file->getContents(), ['mimetype' => 'image/svg+xml']);
                }
            }
        } catch (Throwable $e) {
            report($e);
            $this->command?->warn('無法把種子資料的圖片放到圖片服務上：'.$e->getMessage());
        }
    }

    /**
     * @return list<array{array<string, string|bool>, list<string>, list<array<string, int>>}>
     */
    private function products(): array
    {
        return [
            [
                ['name' => '巴西 喜拉朵 日曬', 'image' => self::IMAGE_DIRECTORY.'/brazil-cerrado-natural.svg', 'origin' => '巴西', 'process' => '日曬', 'roast' => '深焙', 'flavor_description' => '黑巧克力・花生・黑糖'],
                ['巧克力', '堅果'],
                [
                    ['weight_grams' => 100, 'price' => 220, 'stock' => 20],
                    ['weight_grams' => 250, 'price' => 500, 'stock' => 12],
                    ['weight_grams' => 500, 'price' => 920, 'stock' => 6],
                ],
            ],
            [
                ['name' => '瓜地馬拉 安提瓜 日曬', 'image' => self::IMAGE_DIRECTORY.'/guatemala-antigua-natural.svg', 'origin' => '瓜地馬拉', 'process' => '日曬', 'roast' => '中深焙', 'flavor_description' => '可可・黑糖・烤堅果'],
                ['巧克力', '堅果'],
                [
                    ['weight_grams' => 100, 'price' => 240, 'stock' => 0],
                    ['weight_grams' => 250, 'price' => 540, 'stock' => 0],
                ],
            ],
            [
                ['name' => '哥斯大黎加 塔拉珠 蜜處理', 'image' => self::IMAGE_DIRECTORY.'/costa-rica-tarrazu-honey.svg', 'origin' => '哥斯大黎加', 'process' => '蜜處理', 'roast' => '中焙', 'flavor_description' => '蜂蜜・榛果・牛奶巧克力'],
                ['堅果', '巧克力'],
                [
                    ['weight_grams' => 100, 'price' => 340, 'stock' => 8],
                    ['weight_grams' => 250, 'price' => 760, 'stock' => 4],
                ],
            ],
            [
                ['name' => '哥倫比亞 慧蘭 水洗', 'image' => self::IMAGE_DIRECTORY.'/colombia-huila-washed.svg', 'origin' => '哥倫比亞', 'process' => '水洗', 'roast' => '中焙', 'flavor_description' => '焦糖・蘋果・杏仁'],
                ['堅果'],
                [
                    ['weight_grams' => 100, 'price' => 240, 'stock' => 15],
                    ['weight_grams' => 250, 'price' => 540, 'stock' => 9],
                    ['weight_grams' => 500, 'price' => 1000, 'stock' => 4],
                ],
            ],
            [
                ['name' => '巴拿馬 波奎特 日曬', 'image' => self::IMAGE_DIRECTORY.'/panama-boquete-natural.svg', 'origin' => '巴拿馬', 'process' => '日曬', 'roast' => '淺中焙', 'flavor_description' => '草莓・蜂蜜・可可'],
                ['果酸', '巧克力'],
                [
                    ['weight_grams' => 100, 'price' => 380, 'stock' => 6],
                    ['weight_grams' => 250, 'price' => 860, 'stock' => 3],
                ],
            ],
            [
                ['name' => '肯亞 涅里 AA 水洗', 'image' => self::IMAGE_DIRECTORY.'/kenya-nyeri-washed.svg', 'origin' => '肯亞', 'process' => '水洗', 'roast' => '淺中焙', 'flavor_description' => '黑醋栗・葡萄柚・蔗糖'],
                ['果酸'],
                [
                    ['weight_grams' => 100, 'price' => 320, 'stock' => 10],
                    ['weight_grams' => 250, 'price' => 720, 'stock' => 8],
                ],
            ],
            [
                ['name' => '衣索比亞 古吉 日曬', 'image' => self::IMAGE_DIRECTORY.'/ethiopia-guji-natural.svg', 'origin' => '衣索比亞', 'process' => '日曬', 'roast' => '淺焙', 'flavor_description' => '藍莓・玫瑰・紅酒'],
                ['花香', '果酸'],
                [
                    ['weight_grams' => 100, 'price' => 300, 'stock' => 9],
                    ['weight_grams' => 250, 'price' => 680, 'stock' => 5],
                    ['weight_grams' => 500, 'price' => 1240, 'stock' => 2],
                ],
            ],
            [
                ['name' => '耶加雪菲 孔加 水洗', 'image' => self::IMAGE_DIRECTORY.'/yirgacheffe-konga-washed.svg', 'origin' => '衣索比亞', 'process' => '水洗', 'roast' => '淺焙', 'flavor_description' => '茉莉・檸檬・紅茶', 'is_featured' => true],
                ['花香', '果酸'],
                [
                    ['weight_grams' => 100, 'price' => 260, 'stock' => 12],
                    ['weight_grams' => 250, 'price' => 580, 'stock' => 6],
                    ['weight_grams' => 500, 'price' => 1080, 'stock' => 0],
                ],
            ],
        ];
    }
}
