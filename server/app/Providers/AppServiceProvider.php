<?php

namespace App\Providers;

use App\Filament\Resources\CatalogFields;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Label;
use App\Models\Trip;
use App\Models\TripProgram;
use App\Support\CatalogListing;
use App\Support\Destinations;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Destinations::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.CatalogFields::MAX_UPLOAD_SIZE_KB]]);

        Notification::configureUsing(fn (Notification $notification) => $notification->seconds(8));

        View::composer('catalog.layout', function ($view): void {
            $summerCategory = Label::where('kind', 'category')->where('name_key', Label::nameKey('Ljetovanje'))->value('slug');
            $view->with('summerCategory', $summerCategory ?? 'ljetovanje');
        });

        View::composer('catalog.category-navigation', function ($view): void {
            $view->with('navigationCategories', app(CatalogListing::class)->navigationCategories());
        });

        Event::listen(Failed::class, static function (Failed $event): void {
            Log::warning('Employee login failed', ['user_id' => $event->user?->getAuthIdentifier(), 'ip' => request()->ip()]);
        });

        foreach ([Trip::class, Hotel::class, Departure::class, TripProgram::class, HotelPackage::class, HotelRate::class] as $model) {
            foreach (['created', 'updated', 'deleted'] as $action) {
                Event::listen("eloquent.{$action}: {$model}", static function (Model $record) use ($action): void {
                    if (($employee = auth()->id()) === null) {
                        return;
                    }
                    $context = ['employee_id' => $employee, 'action' => $action, 'type' => class_basename($record), 'id' => $record->getKey(), 'status' => $record->getAttributes()['status'] ?? null];
                    $record->getConnection()->afterCommit(static fn () => Log::info('Catalog change', $context));
                });
            }
        }
    }
}
