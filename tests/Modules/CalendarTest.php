<?php

namespace Tests\Modules;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

final class CalendarTest extends ModuleCase
{
    public function test_month_boundaries_zone_and_ownership(): void
    {
        $id = (string) Str::uuid();
        $row = ['zone' => 'Asia/Kuala_Lumpur', 'day' => '2024-03-01', 'action' => 'create'];
        $this->submit('calendar', $row + ['name' => 'Timed', 'local' => '00:15'], $id)->assertNoContent();
        $this->submit('calendar', $row + ['name' => 'All day'])->assertNoContent();
        $this->get('/calendar?month=2024-03')->assertInertia(fn (AssertableInertia $p) => $p->component('calendar', false)->has('events', 2)->where('providers', ['manual']));
        DB::table('user_settings')->where('user_id', $this->owner->id)->update(['timezone' => 'UTC']);
        $this->get('/calendar?month=2024-02')->assertInertia(fn (AssertableInertia $p) => $p->component('calendar', false)->has('events', 1)->where('events.0.day', '2024-02-29')->where('events.0.clock', '16:15'));
        $this->get('/calendar?month=2024-03')->assertInertia(fn (AssertableInertia $p) => $p->component('calendar', false)->has('events', 1)->where('events.0.name', 'All day'));
        $edit = ['action' => 'edit', 'id' => $id, 'name' => 'New'] + $row;
        $this->submit('calendar', $edit)->assertNoContent();
        $this->assertSame(0, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $this->loginOwner('other');
        $this->submit('calendar', $edit)->assertNotFound();
    }
}
