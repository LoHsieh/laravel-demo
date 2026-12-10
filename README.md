# 焙日 Bairi

[![Tests](https://github.com/LoHsieh/laravel-demo/actions/workflows/tests.yml/badge.svg)](https://github.com/LoHsieh/laravel-demo/actions/workflows/tests.yml)

精品咖啡豆網路商店。Laravel + MySQL，前台以 Blade 渲染並嵌入 Vue 元件，由 Vite 打包。

這是求職用的作品：除了商品列表與購物車，也做了付款、庫存保留、訂單狀態與店家後台，並處理真實電商會遇到的問題，例如兩個人同時買最後一包、付款逾期、付款通知重複送達。

## 線上 demo

**<https://bairi.onrender.com>**

網站部署在 Render 免費方案，閒置一段時間會休眠，**首次載入約需 1 分鐘**。等待時可以先看下面的介紹與截圖。

| | 帳號 | 密碼 | 登入頁 |
| --- | --- | --- | --- |
| 顧客 | `customer@example.com` | `password` | [/login](https://bairi.onrender.com/login) |
| 店家 | `admin@example.com` | `password` | [/admin/login](https://bairi.onrender.com/admin/login) |

付款使用綠界測試環境，不會真的扣款：卡號 `4311-9511-1111-1111`，有效期限填未來的月年，安全碼任意 3 碼，簡訊驗證碼 `1234`。

## 功能

**前台**

- 依產地、處理法、烘焙度與風味標籤篩選咖啡豆（皆可複選），也可以關鍵字搜尋與排序；篩選不重新載入整頁，條件反映在網址上。
- 咖啡豆詳情頁切換規格（重量）時顯示對應的價格與庫存，另選研磨方式（不影響價格）。
- 訪客不用登入就能使用購物車，結帳時再登入，購物車會自動合併；超過庫存時調整到上限並提示。
- 購物車顯示運費與「再買 NT$xxx 即可享免運」的提示。
- 結帳時立即保留庫存，透過綠界信用卡付款；付款逾期（30 分鐘）的訂單會取消，訂單項目放回購物車。
- 會員中心查看訂單、取消待付款的訂單、儲存預設收件資訊；訂單成立、付款成功、出貨時寄出 Email（線上 demo 依 [ADR 0009](docs/adr/0009-email-via-resend-http-api.md) 使用 Resend 測試模式，Email 只會寄到作者自己的信箱）。

**後台**

- 獨立的店家帳號與登入頁。
- 管理咖啡豆、規格、庫存、圖片與風味標籤。
- 依狀態篩選訂單，只能把訂單改成合法的下一個狀態；付款異常的訂單會醒目標示。
- 銷售概況：今日與本月營收、訂單數、熱銷咖啡豆。

## 截圖

| 首頁 | 咖啡豆列表與篩選 |
| --- | --- |
| ![首頁](docs/screenshots/home.png) | ![咖啡豆列表與篩選](docs/screenshots/beans.png) |
| **咖啡豆詳情** | **購物車** |
| ![咖啡豆詳情](docs/screenshots/bean-detail.png) | ![購物車](docs/screenshots/cart.png) |
| **後台：銷售概況** | **後台：訂單** |
| ![後台銷售概況](docs/screenshots/admin-dashboard.png) | ![後台訂單](docs/screenshots/admin-orders.png) |

## 架構

```mermaid
flowchart LR
    browser[瀏覽器] --> render[Render 免費方案<br>nginx + PHP-FPM<br>排程與 Queue worker]
    render --> tidb[(TiDB Cloud<br>與 MySQL 相容)]
    render -- 上傳圖片 --> r2[(Cloudflare R2)]
    browser -- 讀取圖片 --> worker[Cloudflare Worker] --> r2
    render -- 建立付款 --> ecpay[綠界測試環境]
    ecpay -- 付款通知 --> render
    render -- 寄信 --> resend[Resend HTTP API]
```

- **Laravel 單體應用**：前台以 Blade 渲染，篩選列表、詳情頁的購買區與購物車頁是嵌入的 Vue 元件。顧客與店家是兩個 guard、兩張資料表。
- **業務規則集中在 `app/` 下依領域分的目錄**：`Catalog`（篩選與排序）、`Cart`（購物車、合併、運費）、`Ordering`（結帳、取消、逾期、訂單狀態轉換）、`Payment`（綠界）。Controller 只負責 HTTP。
- **庫存**：結帳時在資料庫交易中以 `SELECT ... FOR UPDATE` 鎖定規格再扣庫存，兩人同時買最後一包只有一人成功。
- **付款通知**：驗證檢查碼、同一筆通知只處理一次；已取消的訂單事後收到付款成功時變成付款異常，而不是已付款。
- **部署**：Docker 映像跑在 Render，同一個容器以 supervisor 執行網站、排程與 Queue worker（ADR 0002、0004）。Email 由 Queue 寄出（ADR 0009）。CI 通過後才自動部署。
- **測試**：Pest Feature Test 涵蓋關鍵業務規則，Playwright 走完一次購物流程；每次 push 都由 GitHub Actions 執行。

## 領域語言與設計決策

- [`CONTEXT.md`](CONTEXT.md)：領域用語（咖啡豆、規格、研磨方式、購物車項目、訂單狀態等）的定義，程式與文件都使用同一套用語。
- [`docs/adr/`](docs/adr/)：架構決策紀錄，說明為什麼這樣做，例如[研磨方式不是規格](docs/adr/0001-grind-is-not-a-variant.md)、[每次從休眠醒來時重置 demo 資料](docs/adr/0003-reset-demo-data-on-cold-start.md)、[綠界信用卡付款無法設定付款期限](docs/adr/0005-ecpay-credit-card-has-no-payment-deadline.md)。
- [`docs/specs/bairi-v1.md`](docs/specs/bairi-v1.md)：第一版的規格與 User Stories。
- [`docs/design/README.md`](docs/design/README.md)：視覺設計規範。

## 本機開發

需要 Docker 與 Node.js。PHP 與 MySQL 都在容器內執行。

```sh
cp .env.example .env
docker compose run --rm --no-deps app composer install
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm --no-deps app php artisan storage:link   # 讓後台上傳的咖啡豆圖片可以從網址讀取
npm ci
npm run build
docker compose run --rm app php artisan migrate --seed
docker compose up -d
```

網站位於 <http://localhost:8000>。

種子資料包含咖啡豆（圖片放到 `public` disk 的 `products/seed/`）、公開的測試帳號與數筆不同狀態的訂單。
線上 demo 以 `DEMO_MODE=true` 在每次啟動時執行 `php artisan demo:reset`，重建資料庫並刪除店家上傳的圖片（ADR 0003）；
本機要重置時，在 `.env` 設定 `DEMO_MODE=true` 後執行同一個指令。

## 測試

Feature Test 使用 MySQL 的 `bairi_testing` 資料庫，並會讀取 `npm run build` 產生的資源。

```sh
docker compose run --rm app ./vendor/bin/pest
```

端對端測試（Playwright）走完主要購物流程：瀏覽、加入購物車、登入、結帳、付款通知、訂單變成已付款。綠界由測試替身取代，不會連到綠界。
測試會以 docker compose 的 `e2e` 服務在 <http://127.0.0.1:8001> 啟動網站（讀取 `.env.e2e`，使用每次重建的 `bairi_e2e` 資料庫），結束後停止。

```sh
npx playwright install chromium   # 第一次執行前
npm run build
npm run test:e2e
```

線上讀取咖啡豆圖片的 Cloudflare Worker 有自己的測試與部署步驟，見 [`workers/product-images/README.md`](workers/product-images/README.md)。

```sh
cd workers/product-images && npm test
```
