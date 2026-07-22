<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// demo 配下は API の挙動確認用のため、production 環境では route ごと登録せず 404 とする。
if (config('app.env') !== 'production') {
    Route::prefix('demo')->group(function (): void {
        Route::get('/', fn () => view('demo'));        // /demo … エディタ
        Route::get('/table', fn () => view('tables')); // /demo/table … テーブル一覧
        Route::get('/browser-automation', fn () => view('demo.browser-automation'));
    });
}
