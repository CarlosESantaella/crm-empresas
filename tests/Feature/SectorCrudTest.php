<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Sector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectorCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_sectors_with_company_count(): void
    {
        $sector = Sector::factory()->create(['name' => 'Tecnología']);
        Company::factory()->create()->sectors()->attach($sector);

        $response = $this->get(route('sectors.index'));

        $response->assertOk();
        $response->assertSee('Tecnología');
    }

    public function test_can_store_a_sector(): void
    {
        $response = $this->post(route('sectors.store'), ['name' => 'Salud']);

        $response->assertRedirect(route('sectors.index'));
        $this->assertDatabaseHas('sectors', ['name' => 'Salud']);
    }

    public function test_store_requires_unique_name(): void
    {
        Sector::factory()->create(['name' => 'Salud']);

        $response = $this->from(route('sectors.create'))
            ->post(route('sectors.store'), ['name' => 'Salud']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('sectors', 1);
    }

    public function test_can_update_a_sector(): void
    {
        $sector = Sector::factory()->create(['name' => 'Old']);

        $response = $this->put(route('sectors.update', $sector), ['name' => 'New']);

        $response->assertRedirect(route('sectors.index'));
        $this->assertDatabaseHas('sectors', ['id' => $sector->id, 'name' => 'New']);
    }

    public function test_update_allows_keeping_same_name(): void
    {
        $sector = Sector::factory()->create(['name' => 'Salud']);

        $response = $this->put(route('sectors.update', $sector), ['name' => 'Salud']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('sectors.index'));
    }

    public function test_deleting_sector_detaches_companies_without_deleting_them(): void
    {
        $sector = Sector::factory()->create();
        $company = Company::factory()->create();
        $company->sectors()->attach($sector);

        $this->delete(route('sectors.destroy', $sector))
            ->assertRedirect(route('sectors.index'));

        $this->assertDatabaseMissing('sectors', ['id' => $sector->id]);
        $this->assertDatabaseHas('companies', ['id' => $company->id]);
        $this->assertDatabaseMissing('company_sector', [
            'company_id' => $company->id,
            'sector_id' => $sector->id,
        ]);
    }
}
