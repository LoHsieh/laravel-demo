{{-- 訂單 Email 的共用版面。Email 用戶端不讀外部樣式表，樣式一律寫在 style 屬性。 --}}
<!doctype html>
<html lang="zh-Hant">
<body style="margin:0;background:#f5f1ea;color:#26221d;font-family:'Noto Sans TC',sans-serif;font-size:15px;line-height:1.8;">
    <div style="max-width:520px;margin:0 auto;padding:48px 24px;">
        <p style="font-family:'Noto Serif TC',serif;font-size:22px;font-weight:600;letter-spacing:0.14em;margin:0 0 32px;">焙日 BAIRI</p>
        @yield('content')
    </div>
</body>
</html>
