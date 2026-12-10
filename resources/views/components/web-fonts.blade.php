{{--
    Google Fonts 的字型。中文字型被切成很多段，CSS 本身就有約 170 KB，以 media="print" 先下載、載入後才套用，
    不擋住畫面顯示；字型到之前先用系統字型（Lighthouse 的 render-blocking 項目）。
    前台與後台的版面都用這一份，修改字重時一起生效。
--}}
@php($href = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Noto+Sans+TC:wght@400;500&family=Noto+Serif+TC:wght@400;500;600&display=swap')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ $href }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ $href }}"></noscript>
