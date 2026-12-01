<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_maintenance_page_is_self_contained_and_returns_503(): void
    {
        Route::get('/test-maintenance', fn () => abort(503));

        $this->get('/test-maintenance')->assertStatus(503)
            ->assertSeeText('Trenutačno uređujemo stranicu.')
            ->assertSee('href="tel:+38762102006"', false)
            ->assertDontSee('/build/', false);
    }

    public function test_server_error_does_not_expose_exception_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/test-error', fn () => throw new \RuntimeException('private internal detail'));

        $this->get('/test-error')->assertStatus(500)
            ->assertSeeText('Stranica je trenutačno nedostupna.')
            ->assertSee('href="tel:+38762102006"', false)
            ->assertDontSee('private internal detail');
    }
}
