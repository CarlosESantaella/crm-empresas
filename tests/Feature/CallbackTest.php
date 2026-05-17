<?php

namespace Tests\Feature;

use App\Models\Callback;
use App\Models\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_schedule_a_callback_for_a_phone(): void
    {
        $phone = Phone::factory()->create();
        $when = now()->addHour()->format('Y-m-d\TH:i');

        $response = $this->from(route('companies.index'))->post(route('callbacks.store', $phone), [
            'scheduled_at' => $when,
            'notes' => 'llamar al móvil',
        ]);

        $response->assertRedirect(route('companies.index'));
        $this->assertDatabaseHas('callbacks', [
            'phone_id' => $phone->id,
            'notes' => 'llamar al móvil',
        ]);
    }

    public function test_callback_requires_scheduled_at_in_the_future(): void
    {
        $phone = Phone::factory()->create();

        $response = $this->from(route('companies.index'))->post(route('callbacks.store', $phone), [
            'scheduled_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect(route('companies.index'));
        $response->assertSessionHasErrors('scheduled_at');
        $this->assertSame(0, Callback::count());
    }

    public function test_can_mark_callback_as_completed_hides_it_from_pending(): void
    {
        $callback = Callback::factory()->create();

        $response = $this->from(route('companies.index'))->patch(route('callbacks.complete', $callback));

        $response->assertRedirect(route('companies.index'));
        $callback->refresh();
        $this->assertNotNull($callback->completed_at);
        $this->assertCount(0, $callback->phone->pendingCallbacks()->get());
    }

    public function test_complete_returns_json_when_client_expects_it(): void
    {
        $callback = Callback::factory()->create();

        $response = $this->patchJson(route('callbacks.complete', $callback));

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($callback->fresh()->completed_at);
    }

    public function test_upcoming_endpoint_returns_only_callbacks_in_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 10:00:00'));

        $phone = Phone::factory()->create();
        $inWindow = Callback::factory()->for($phone)->create(['scheduled_at' => now()->addMinutes(10)]);
        Callback::factory()->for($phone)->create(['scheduled_at' => now()->addHour()]);
        Callback::factory()->for($phone)->reminded()->create(['scheduled_at' => now()->addMinutes(5)]);
        Callback::factory()->for($phone)->completed()->create(['scheduled_at' => now()->addMinutes(2)]);

        $response = $this->getJson(route('callbacks.upcoming'));

        $response->assertOk();
        $data = $response->json('callbacks');
        $this->assertCount(1, $data);
        $this->assertSame($inWindow->id, $data[0]['id']);

        Carbon::setTestNow();
    }

    public function test_mark_reminded_is_idempotent(): void
    {
        $callback = Callback::factory()->create();

        $first = $this->patchJson(route('callbacks.remind', $callback));
        $first->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($callback->fresh()->reminded_at);

        $second = $this->patchJson(route('callbacks.remind', $callback));
        $second->assertOk()->assertJson(['ok' => false, 'reason' => 'already_reminded']);
    }

    public function test_deleting_a_phone_cascades_its_callbacks(): void
    {
        $phone = Phone::factory()->create();
        $callback = Callback::factory()->for($phone)->create();

        $phone->delete();

        $this->assertDatabaseMissing('callbacks', ['id' => $callback->id]);
    }

    public function test_summary_returns_count_and_next_8_ordered_by_scheduled_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 10:00:00'));

        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->count(12)->sequence(
            fn ($s) => ['scheduled_at' => now()->addMinutes($s->index + 1)],
        )->create();
        Callback::factory()->for($phone)->completed()->count(3)->create([
            'scheduled_at' => now()->addMinutes(5),
        ]);

        $response = $this->getJson(route('callbacks.summary'));

        $response->assertOk();
        $this->assertSame(12, $response->json('total_pending'));
        $next = $response->json('next');
        $this->assertCount(8, $next);
        $times = collect($next)->pluck('scheduled_at')->all();
        $this->assertSame($times, collect($times)->sort()->values()->all());

        Carbon::setTestNow();
    }

    public function test_summary_marks_overdue_correctly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 10:00:00'));

        $phone = Phone::factory()->create();
        $past = Callback::factory()->for($phone)->create(['scheduled_at' => now()->subMinutes(10)]);
        $future = Callback::factory()->for($phone)->create(['scheduled_at' => now()->addMinutes(20)]);

        $response = $this->getJson(route('callbacks.summary'));

        $response->assertOk();
        $byId = collect($response->json('next'))->keyBy('id');
        $this->assertTrue($byId[$past->id]['is_overdue']);
        $this->assertFalse($byId[$future->id]['is_overdue']);

        Carbon::setTestNow();
    }

    public function test_summary_active_includes_overdue_and_within_15min_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 10:00:00'));

        $phone = Phone::factory()->create();
        $overdue = Callback::factory()->for($phone)->create(['scheduled_at' => now()->subMinutes(20)]);
        $within = Callback::factory()->for($phone)->create(['scheduled_at' => now()->addMinutes(10)]);
        $tooFar = Callback::factory()->for($phone)->create(['scheduled_at' => now()->addMinutes(20)]);
        $alreadyDone = Callback::factory()->for($phone)->completed()->create(['scheduled_at' => now()->addMinutes(5)]);

        $response = $this->getJson(route('callbacks.summary'));

        $response->assertOk();
        $activeIds = collect($response->json('active'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$overdue->id, $within->id], $activeIds);
        $this->assertNotContains($tooFar->id, $activeIds);
        $this->assertNotContains($alreadyDone->id, $activeIds);

        Carbon::setTestNow();
    }
}
