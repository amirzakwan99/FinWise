<?php

namespace Tests\Feature;

use App\Domain\Identity\CreateUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_catalog_scope_archive_and_cycles(): void
    {
        $this->getJson('/accounts')->assertUnauthorized();
        foreach (['a', 'b'] as $owner) {
            $user = app(CreateUser::class)->provision(['email' => $owner.'@example.test', 'name' => 'Demo', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
            $this->actingAs($user);
            $this->assertSame(4, DB::table('categories')->where('workspace_id', $user->personalWorkspace()->id)->count());
            $ids[$owner] = $this->postJson('/categories', ['name' => 'Root'])->assertOk()->json('id');
        }
        $this->postJson('/categories', ['name' => 'Foreign', 'parent_id' => $ids['a']])->assertUnprocessable();
        $this->deleteJson('/categories/'.$ids['a'])->assertNotFound();
        $child = $this->postJson('/categories', ['name' => 'Child', 'parent_id' => $ids['b']])->assertOk()->json('id');
        $this->putJson('/categories/'.$ids['b'], ['name' => 'Root', 'parent_id' => $child])->assertUnprocessable();
        $this->postJson('/tags', ['name' => 'Trip'])->assertOk();
        foreach (['cash', 'asset', 'wallet', 'liability'] as $kind) {
            $data = ['name' => $kind, 'kind' => $kind, 'currency' => 'MYR'];
            $id = $this->postJson('/accounts', $data)->assertOk()->json('id');
            $this->putJson('/accounts/'.$id, $data + ['position' => 2])->assertOk();
        }
        $this->postJson('/accounts', ['name' => 'Test', 'opening_balance' => '1'] + $data)->assertUnprocessable();
        $this->postJson('/accounts', ['name' => 'Test', 'currency' => 'ZZZ'] + $data)->assertUnprocessable();
        $this->deleteJson('/accounts/'.$id)->assertOk();
        $this->putJson('/accounts/'.$id, $data)->assertConflict();
        $this->withoutVite()->get('/accounts?q=liability')->assertOk()->assertInertia(fn ($page) => $page->component('catalog')->has('rows.data', 1)->where('rows.data.0.id', $id)->where('rows.data.0.archived_at', fn ($v) => is_string($v)));
    }
}
