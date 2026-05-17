<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\PhoneStatus;
use App\Models\Company;
use App\Models\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_company_has_no_contactado_status(): void
    {
        $company = Company::factory()->create();

        $this->assertSame(CompanyStatus::NoContactado, $company->refresh()->status);
    }

    public function test_company_with_only_uncontacted_phones_stays_no_contactado(): void
    {
        $company = Company::factory()->create();
        Phone::factory()->for($company)->count(2)->create();

        $this->assertSame(CompanyStatus::NoContactado, $company->refresh()->status);
    }

    public function test_marking_one_phone_contacted_moves_company_to_en_proceso(): void
    {
        $company = Company::factory()->create();
        $phone = Phone::factory()->for($company)->create();
        Phone::factory()->for($company)->create();

        $phone->update(['status' => PhoneStatus::Contactado]);

        $this->assertSame(CompanyStatus::EnProceso, $company->refresh()->status);
    }

    public function test_marking_all_phones_contacted_moves_company_to_contactado(): void
    {
        $company = Company::factory()->create();
        $phones = Phone::factory()->for($company)->count(2)->create();

        $phones->each(fn (Phone $p) => $p->update(['status' => PhoneStatus::Contactado]));

        $this->assertSame(CompanyStatus::Contactado, $company->refresh()->status);
    }

    public function test_deleting_last_uncontacted_phone_promotes_to_contactado(): void
    {
        $company = Company::factory()->create();
        Phone::factory()->for($company)->contacted()->create();
        $uncontacted = Phone::factory()->for($company)->create();

        $this->assertSame(CompanyStatus::EnProceso, $company->refresh()->status);

        $uncontacted->delete();

        $this->assertSame(CompanyStatus::Contactado, $company->refresh()->status);
    }

    public function test_toggle_endpoint_flips_phone_and_updates_company(): void
    {
        $company = Company::factory()->create();
        $phone = Phone::factory()->for($company)->create();

        $this->patch(route('phones.toggle', $phone))
            ->assertRedirect();

        $this->assertSame(PhoneStatus::Contactado, $phone->refresh()->status);
        $this->assertSame(CompanyStatus::Contactado, $company->refresh()->status);

        $this->patch(route('phones.toggle', $phone))->assertRedirect();

        $this->assertSame(PhoneStatus::NoContactado, $phone->refresh()->status);
        $this->assertSame(CompanyStatus::NoContactado, $company->refresh()->status);
    }
}
