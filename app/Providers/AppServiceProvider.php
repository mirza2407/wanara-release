<?php

namespace App\Providers;

use App\Http\Middleware\AksesSesi;
use App\Models\CuacaHarian;
use App\Models\PrakiraanRisiko;
use App\Models\StatusSiaga;
use App\Services\LayananCuacaOpenMeteo;
use App\Services\LayananMesinRisiko;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\KatalogAcuan::class);
        foreach ([LayananCuacaOpenMeteo::class, LayananMesinRisiko::class] as $legacy) {
            $this->app->beforeResolving($legacy, static fn () => abort_unless(GerbangCuaca::regresi(), 409, 'Mesin lama dinonaktifkan.'));
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') !== (defined('WANARA_STAGING') ? 'staging' : 'beta')
            || config('app.debug') || config('session.driver') !== 'database'
            || config('cache.default') !== 'database' || config('mail.default') !== 'array'
            || config('queue.default') !== 'null' || config('filesystems.default') !== 'local'
            || (defined('WANARA_STAGING') && (!config('session.secure') || !config('session.http_only'))) || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== storage_path('data.sqlite')
            || config('database.connections.sqlite.url') || GerbangCuaca::regresi()) {
            throw new \LogicException('Isolasi simulasi gagal.');
        }
        // Laravel menggabungkan konfigurasi bawaan vendor sebelum boot.
        config(['services' => []]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([], 503)]);

        Event::listen(Login::class, [AksesSesi::class, 'saatMasuk']);

        foreach ([CuacaHarian::class, PrakiraanRisiko::class, StatusSiaga::class] as $model) {
            $model::saving(static function ($row) {
                if ($row->sumber !== 'demo' && ! GerbangCuaca::regresi()) {
                    abort_unless($row instanceof StatusSiaga && $row->status === 'DICABUT'
                        && auth()->user()?->isAdmin() && ! session('mode_demo'), 409, 'Publikasi cuaca dan siaga ditahan.');
                }
            });
        }
        Http::globalRequestMiddleware(static function ($request) {
            $host = strtolower($request->getUri()->getHost());
            $configured = parse_url((string) config('services.open_meteo.base_url'), PHP_URL_HOST);
            if (! GerbangCuaca::regresi() && ($host === 'open-meteo.com' || str_ends_with($host, '.open-meteo.com') || $host === $configured)) {
                throw new \LogicException('Real weather transport disabled.');
            }

            return $request;
        });

        // Daftarkan folder views dan views/komponen agar sintaks <x-komponen.xxx> maupun <x-komponen::xxx> dikenali
        Blade::anonymousComponentPath(resource_path('views'));
        Blade::anonymousComponentPath(resource_path('views/komponen'), 'komponen');
    }
}
