{{-- demo 提示列：每頁最上方，demo 模式啟用時才顯示（ADR 0003、docs/design/README.md）。手機版縮成一行，可橫向捲動。 --}}
@if (config('demo.enabled'))
    <div class="bg-ink text-xs tracking-[0.06em] text-paper max-sm:text-[11px]">
        <p class="mx-auto max-w-[1200px] px-[clamp(16px,4vw,48px)] py-2 max-sm:overflow-x-auto max-sm:whitespace-nowrap">
            這是作品展示用的 demo，資料會在閒置後自動重置。<x-ecpay-test-card />
        </p>
    </div>
@endif
