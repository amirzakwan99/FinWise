<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\TestCase;

final class FoundationTest extends TestCase
{
    public function test_only_foundation_is_installed(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame(['migrations'], DB::table('pg_tables')->where('schemaname', 'public')->pluck('tablename')->all());
        $this->withoutVite()->get('/')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('welcome')->where('locale', 'en')
        );

        foreach (['login', 'register', 'dashboard', 'accounts', 'api/v1', 'up', '_inertia/devtools/entries'] as $path) {
            $this->get('/'.$path)->assertNotFound();
        }
    }

    public function test_real_dependencies_are_ready(): void
    {
        foreach (['health', 'ready'] as $path) {
            $this->getJson('/'.$path)->assertOk()->assertExactJson(['ready' => true]);
        }
    }

    public function test_database_failure_is_private(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new RuntimeException('private'));
        $this->getJson('/health')->assertStatus(503)->assertExactJson(['ready' => false]);
    }

    public function test_redis_failure_is_private(): void
    {
        Redis::shouldReceive('connection')->once()->andThrow(new RuntimeException('private'));
        $this->getJson('/ready')->assertStatus(503)->assertExactJson(['ready' => false]);
    }
}
