<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultSimpleView('pagination::simple-default');

        // 開発中・テスト中は、N+1・存在しない属性・一括代入の漏れをエラーにする
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
