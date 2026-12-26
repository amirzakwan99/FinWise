<?php

namespace Tests\Modules;

use App\Domain\Identity\CreateUser;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class ModuleCase extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;

    protected string $ws;

    protected string $category;

    protected string $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->owner = $this->loginOwner('module');
        $this->ws = $this->owner->personalWorkspace()->id;
        $this->category = DB::table('categories')->where('workspace_id', $this->ws)->orderBy('name')->value('id');
        $this->account = $this->addAccount('Cash');
    }

    protected function loginOwner(string $name): User
    {
        $user = app(CreateUser::class)->provision(['name' => $name, 'email' => $name.'@example.test', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
        $this->actingAs($user);

        return $user;
    }

    protected function submit(string $path, array $data, ?string $key = null)
    {
        return $this->postJson('/'.$path, $data, ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
    }

    protected function addAccount(string $name, string $kind = 'cash', string $currency = 'MYR'): string
    {
        return $this->postJson('/accounts', compact('name', 'kind', 'currency'))->assertOk()->json('id');
    }
}
