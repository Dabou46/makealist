<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Mutualisé OVH : la file d'e-mails est vidée juste après chaque réponse, sans processus permanent. */
class QueueAfterResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_queued_jobs_run_right_after_the_response(): void
    {
        config(['queue.default' => 'database']);
        dispatch(fn () => Cache::put('envoye', true));
        $this->assertSame(1, DB::table('jobs')->count());

        $this->get('/')->assertOk();

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertTrue(Cache::get('envoye'));
    }
}
