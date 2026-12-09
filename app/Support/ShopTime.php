<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * 以店家時區顯示的時間，例如 2026/11/13 14:30。網頁（<x-shop-time>）與 Email 主旨都用這個格式。
 */
final class ShopTime
{
    public static function format(DateTimeInterface $at): string
    {
        return Carbon::instance($at)->setTimezone(config('app.shop_timezone'))->format('Y/m/d H:i');
    }
}
