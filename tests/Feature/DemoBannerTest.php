<?php

it('shows the demo banner with the ECPay test card on the 前台 and 後台 in demo mode', function (string $page) {
    config(['demo.enabled' => true]);

    $this->get($page)
        ->assertOk()
        ->assertSeeText('資料會在閒置後自動重置')
        ->assertSeeText('4311-9511-1111-1111');
})->with(['/', '/beans', '/login', '/admin/login']);

it('does not show the demo banner when demo mode is off', function () {
    config(['demo.enabled' => false]);

    $this->get('/')->assertOk()->assertDontSeeText('資料會在閒置後自動重置');
    $this->get('/admin/login')->assertOk()->assertDontSeeText('資料會在閒置後自動重置');
});
