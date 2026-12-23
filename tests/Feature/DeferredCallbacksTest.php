<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeferredCallbacksTest extends TestCase
{
    public function test_deferred_callbacks_run_after_the_response(): void
    {
        Route::get('/_deferred', function () {
            defer(fn () => Cache::put('deferred', true));

            return 'ok';
        });

        $this->get('/_deferred')->assertOk();

        $this->assertTrue(Cache::get('deferred'));
    }
}
