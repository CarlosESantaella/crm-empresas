<?php

namespace Tests\Feature;

use App\Enums\PhoneStatus;
use App\Models\Company;
use App\Models\Phone;
use App\Models\Sector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPhonesTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_store_company_with_sectors_and_phones(): void
    {
        $sectorA = Sector::factory()->create();
        $sectorB = Sector::factory()->create();

        $response = $this->post(route('companies.store'), [
            'name' => 'Acme',
            'sectors' => [$sectorA->id, $sectorB->id],
            'phones' => [
                ['number' => '600111222', 'contact_name' => 'Ana', 'position' => 'CEO', 'status' => 'no_contactado'],
                ['number' => '600333444', 'contact_name' => null, 'position' => null, 'status' => 'no_contactado'],
            ],
        ]);

        $response->assertRedirect(route('companies.index'));

        $company = Company::where('name', 'Acme')->firstOrFail();
        $this->assertEquals(2, $company->phones()->count());
        $this->assertEqualsCanonicalizing(
            [$sectorA->id, $sectorB->id],
            $company->sectors()->pluck('sectors.id')->all()
        );
    }

    public function test_update_reconciles_phones_create_update_delete(): void
    {
        $company = Company::factory()->create(['name' => 'Acme']);
        $keep = Phone::factory()->for($company)->create(['number' => '111', 'status' => PhoneStatus::NoContactado]);
        $remove = Phone::factory()->for($company)->create(['number' => '222', 'status' => PhoneStatus::NoContactado]);

        $response = $this->put(route('companies.update', $company), [
            'name' => 'Acme',
            'phones' => [
                ['id' => $keep->id, 'number' => '111-mod', 'contact_name' => null, 'position' => null, 'status' => 'no_contactado'],
                ['number' => '999', 'contact_name' => null, 'position' => null, 'status' => 'no_contactado'],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('companies.index'));

        $this->assertDatabaseHas('phones', ['id' => $keep->id, 'number' => '111-mod']);
        $this->assertDatabaseMissing('phones', ['id' => $remove->id]);
        $this->assertDatabaseHas('phones', ['company_id' => $company->id, 'number' => '999']);
        $this->assertEquals(2, $company->phones()->count());
    }

    public function test_phone_number_is_required(): void
    {
        $response = $this->from(route('companies.create'))
            ->post(route('companies.store'), [
                'name' => 'Acme',
                'phones' => [
                    ['number' => '', 'status' => 'no_contactado'],
                ],
            ]);

        $response->assertSessionHasErrors('phones.0.number');
        $this->assertDatabaseMissing('companies', ['name' => 'Acme']);
    }

    public function test_phone_status_must_be_valid_enum(): void
    {
        $response = $this->from(route('companies.create'))
            ->post(route('companies.store'), [
                'name' => 'Acme',
                'phones' => [
                    ['number' => '600', 'status' => 'invalido'],
                ],
            ]);

        $response->assertSessionHasErrors('phones.0.status');
    }

    public function test_update_rejects_phone_id_belonging_to_another_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $stranger = Phone::factory()->for($companyB)->create();

        $response = $this->from(route('companies.edit', $companyA))
            ->put(route('companies.update', $companyA), [
                'name' => $companyA->name,
                'phones' => [
                    ['id' => $stranger->id, 'number' => '600', 'status' => 'no_contactado'],
                ],
            ]);

        $response->assertSessionHasErrors('phones.0.id');
    }
}
