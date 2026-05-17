<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\PhoneStatus;
use App\Models\Company;
use App\Models\Phone;
use App\Models\Sector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_companies(): void
    {
        Company::factory()->create(['name' => 'Acme Corp']);
        Company::factory()->create(['name' => 'Globex']);

        $response = $this->get(route('companies.index'));

        $response->assertOk();
        $response->assertSee('Acme Corp');
        $response->assertSee('Globex');
    }

    public function test_search_is_case_insensitive(): void
    {
        Company::factory()->create(['name' => 'Acme Corp']);
        Company::factory()->create(['name' => 'Globex']);
        Company::factory()->create(['name' => 'Initech']);

        $response = $this->get(route('companies.index', ['search' => 'aCmE']));

        $response->assertOk();
        $response->assertSee('Acme Corp');
        $response->assertDontSee('Globex');
        $response->assertDontSee('Initech');
    }

    public function test_search_finds_partial_matches(): void
    {
        Company::factory()->create(['name' => 'Acme Corporation']);
        Company::factory()->create(['name' => 'Globex']);

        $response = $this->get(route('companies.index', ['search' => 'corp']));

        $response->assertOk();
        $response->assertSee('Acme Corporation');
        $response->assertDontSee('Globex');
    }

    public function test_create_form_renders(): void
    {
        $this->get(route('companies.create'))->assertOk();
    }

    public function test_can_store_a_company(): void
    {
        $response = $this->post(route('companies.store'), [
            'name' => 'New Co',
        ]);

        $response->assertRedirect(route('companies.index'));
        $this->assertDatabaseHas('companies', ['name' => 'New Co']);
    }

    public function test_store_requires_name(): void
    {
        $response = $this->from(route('companies.create'))
            ->post(route('companies.store'), ['name' => '']);

        $response->assertRedirect(route('companies.create'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_store_requires_unique_name(): void
    {
        Company::factory()->create(['name' => 'Acme Corp']);

        $response = $this->from(route('companies.create'))
            ->post(route('companies.store'), ['name' => 'Acme Corp']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('companies', 1);
    }

    public function test_edit_form_renders(): void
    {
        $company = Company::factory()->create();

        $this->get(route('companies.edit', $company))
            ->assertOk()
            ->assertSee($company->name);
    }

    public function test_can_update_a_company(): void
    {
        $company = Company::factory()->create(['name' => 'Old Name']);

        $response = $this->put(route('companies.update', $company), [
            'name' => 'New Name',
        ]);

        $response->assertRedirect(route('companies.index'));
        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'New Name',
        ]);
    }

    public function test_update_allows_keeping_same_name(): void
    {
        $company = Company::factory()->create(['name' => 'Acme Corp']);

        $response = $this->put(route('companies.update', $company), [
            'name' => 'Acme Corp',
        ]);

        $response->assertRedirect(route('companies.index'));
        $response->assertSessionHasNoErrors();
    }

    public function test_can_delete_a_company(): void
    {
        $company = Company::factory()->create();

        $response = $this->delete(route('companies.destroy', $company));

        $response->assertRedirect(route('companies.index'));
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_can_filter_by_multiple_statuses(): void
    {
        $noContact = Company::factory()->create(['name' => 'AAA Sin contactar']);

        $inProgress = Company::factory()->create(['name' => 'BBB En proceso']);
        Phone::factory()->for($inProgress)->contacted()->create();
        Phone::factory()->for($inProgress)->create();

        $contacted = Company::factory()->create(['name' => 'CCC Contactada']);
        Phone::factory()->for($contacted)->contacted()->create();

        $response = $this->get(route('companies.index', [
            'statuses' => [CompanyStatus::NoContactado->value, CompanyStatus::Contactado->value],
        ]));

        $response->assertOk();
        $response->assertSee('AAA Sin contactar');
        $response->assertSee('CCC Contactada');
        $response->assertDontSee('BBB En proceso');
    }

    public function test_can_filter_by_multiple_sectors_or_logic(): void
    {
        $tech = Sector::factory()->create(['name' => 'Tecnología']);
        $health = Sector::factory()->create(['name' => 'Salud']);
        $other = Sector::factory()->create(['name' => 'Otro']);

        $a = Company::factory()->create(['name' => 'Alpha']);
        $a->sectors()->attach($tech);

        $b = Company::factory()->create(['name' => 'Bravo']);
        $b->sectors()->attach($health);

        $c = Company::factory()->create(['name' => 'Charlie']);
        $c->sectors()->attach($other);

        $response = $this->get(route('companies.index', [
            'sectors' => [$tech->id, $health->id],
        ]));

        $response->assertOk();
        $response->assertSee('Alpha');
        $response->assertSee('Bravo');
        $response->assertDontSee('Charlie');
    }

    public function test_filters_can_be_combined_search_status_sector(): void
    {
        $tech = Sector::factory()->create(['name' => 'Tecnología']);

        $match = Company::factory()->create(['name' => 'Alpha tech']);
        $match->sectors()->attach($tech);

        $wrongSector = Company::factory()->create(['name' => 'Alpha health']);
        $wrongStatus = Company::factory()->create(['name' => 'Alpha tech 2']);
        $wrongStatus->sectors()->attach($tech);
        Phone::factory()->for($wrongStatus)->contacted()->create();

        $response = $this->get(route('companies.index', [
            'search' => 'alpha',
            'statuses' => [CompanyStatus::NoContactado->value],
            'sectors' => [$tech->id],
        ]));

        $response->assertOk();
        $response->assertSee('Alpha tech');
        $response->assertDontSee('Alpha health');
        $response->assertDontSee('Alpha tech 2');
    }

    public function test_can_filter_companies_with_phones(): void
    {
        $withPhone = Company::factory()->create(['name' => 'Con Telefono SAC']);
        Phone::factory()->for($withPhone)->create();

        Company::factory()->create(['name' => 'Sin Telefono SAC']);

        $response = $this->get(route('companies.index', ['phones' => 'with']));

        $response->assertOk();
        $response->assertSee('Con Telefono SAC');
        $response->assertDontSee('Sin Telefono SAC');
    }

    public function test_can_filter_companies_without_phones(): void
    {
        $withPhone = Company::factory()->create(['name' => 'Con Telefono SAC']);
        Phone::factory()->for($withPhone)->create();

        Company::factory()->create(['name' => 'Sin Telefono SAC']);

        $response = $this->get(route('companies.index', ['phones' => 'without']));

        $response->assertOk();
        $response->assertSee('Sin Telefono SAC');
        $response->assertDontSee('Con Telefono SAC');
    }

    public function test_invalid_phones_filter_value_is_ignored(): void
    {
        $withPhone = Company::factory()->create(['name' => 'Con Telefono SAC']);
        Phone::factory()->for($withPhone)->create();

        Company::factory()->create(['name' => 'Sin Telefono SAC']);

        $response = $this->get(route('companies.index', ['phones' => 'hack']));

        $response->assertOk();
        $response->assertSee('Con Telefono SAC');
        $response->assertSee('Sin Telefono SAC');
    }

    public function test_invalid_status_value_is_ignored(): void
    {
        Company::factory()->create(['name' => 'Visible']);

        $response = $this->get(route('companies.index', [
            'statuses' => ['hack', CompanyStatus::NoContactado->value],
        ]));

        $response->assertOk();
        $response->assertSee('Visible');
    }

    public function test_pagination_preserves_filters_across_pages(): void
    {
        Company::factory()->count(15)->sequence(
            fn ($s) => ['name' => sprintf('Acme %02d', $s->index + 1)],
        )->create();
        Company::factory()->create(['name' => 'Otra']);

        $page1 = $this->get(route('companies.index', ['search' => 'acme']));
        $page1->assertOk();
        $page1->assertSee('Acme 01');
        $page1->assertSee('Acme 10');
        $page1->assertDontSee('Acme 11');
        $page1->assertDontSee('Otra');
        $page1->assertSee('search=acme', false);

        $page2 = $this->get(route('companies.index', ['search' => 'acme', 'page' => 2]));
        $page2->assertOk();
        $page2->assertSee('Acme 11');
        $page2->assertSee('Acme 15');
        $page2->assertDontSee('Acme 10');
        $page2->assertDontSee('Otra');
    }
}
