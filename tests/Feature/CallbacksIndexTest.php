<?php

namespace Tests\Feature;

use App\Models\Callback;
use App\Models\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallbacksIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_default_filter_shows_only_pendientes(): void
    {
        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->create(['notes' => 'PENDIENTE_ALPHA']);
        Callback::factory()->for($phone)->create(['notes' => 'PENDIENTE_BETA']);
        Callback::factory()->for($phone)->completed()->create(['notes' => 'YA_REALIZADA']);

        $response = $this->get(route('callbacks.index'));

        $response->assertOk();
        $response->assertSee('PENDIENTE_ALPHA');
        $response->assertSee('PENDIENTE_BETA');
        $response->assertDontSee('YA_REALIZADA');
    }

    public function test_index_filter_realizadas_shows_only_completed(): void
    {
        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->create(['notes' => 'PENDIENTE_X']);
        Callback::factory()->for($phone)->completed()->create(['notes' => 'REALIZADA_X']);

        $response = $this->get(route('callbacks.index', ['filter' => 'realizadas']));

        $response->assertOk();
        $response->assertSee('REALIZADA_X');
        $response->assertDontSee('PENDIENTE_X');
    }

    public function test_index_filter_todos_shows_both(): void
    {
        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->create(['notes' => 'PENDIENTE_TODOS']);
        Callback::factory()->for($phone)->completed()->create(['notes' => 'REALIZADA_TODOS']);

        $response = $this->get(route('callbacks.index', ['filter' => 'todos']));

        $response->assertOk();
        $response->assertSee('PENDIENTE_TODOS');
        $response->assertSee('REALIZADA_TODOS');
    }

    public function test_index_paginates_at_20_per_page(): void
    {
        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->count(25)->sequence(
            fn ($s) => ['notes' => sprintf('NOTA_%02d', $s->index + 1)],
        )->create();

        $page1 = $this->get(route('callbacks.index'));
        $page1->assertOk();
        $page1->assertSee('NOTA_01');
        $page1->assertSee('NOTA_20');

        $page2 = $this->get(route('callbacks.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertSee('NOTA_21');
        $page2->assertSee('NOTA_25');
        $page2->assertDontSee('NOTA_01');
    }

    public function test_invalid_filter_value_falls_back_to_pendientes(): void
    {
        $phone = Phone::factory()->create();
        Callback::factory()->for($phone)->create(['notes' => 'PENDIENTE_FALLBACK']);
        Callback::factory()->for($phone)->completed()->create(['notes' => 'REALIZADA_FALLBACK']);

        $response = $this->get(route('callbacks.index', ['filter' => 'hack']));

        $response->assertOk();
        $response->assertSee('PENDIENTE_FALLBACK');
        $response->assertDontSee('REALIZADA_FALLBACK');
    }
}
