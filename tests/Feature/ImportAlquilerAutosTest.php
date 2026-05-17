<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Phone;
use App\Models\Sector;
use App\Services\CompanyImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportAlquilerAutosTest extends TestCase
{
    use RefreshDatabase;

    private const SECTOR = 'Alquiler de autos';

    public function test_creates_companies_phones_and_attaches_sector(): void
    {
        $rows = [
            ['empresa' => 'Rent A Car Lima', 'contact_name' => 'Iván Alvarado', 'position' => 'Gerente General', 'telefono' => '+51 1 480 0052'],
            ['empresa' => 'Triny Rental', 'contact_name' => 'Mary La Hoz', 'position' => 'CEO', 'telefono' => '+51 1 617 2929'],
        ];

        $counters = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame(2, $counters['companies_created']);
        $this->assertSame(2, $counters['phones_created']);
        $this->assertSame(0, $counters['phones_skipped_placeholder']);
        $this->assertSame(0, $counters['phones_skipped_duplicate']);

        $sector = Sector::where('name', self::SECTOR)->firstOrFail();
        $this->assertCount(2, $sector->companies);
        $this->assertDatabaseHas('phones', ['number' => '+51 1 480 0052', 'contact_name' => 'Iván Alvarado']);
    }

    public function test_dedupes_companies_by_normalized_name(): void
    {
        $rows = [
            ['empresa' => 'Hertz Perú', 'contact_name' => 'A', 'position' => 'X', 'telefono' => '111'],
            ['empresa' => '  HERTZ   PERÚ ', 'contact_name' => 'B', 'position' => 'Y', 'telefono' => '222'],
            ['empresa' => 'hertz perú', 'contact_name' => 'C', 'position' => 'Z', 'telefono' => '333'],
        ];

        $counters = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame(1, $counters['companies_created']);
        $this->assertSame(3, $counters['phones_created']);
        $this->assertSame(1, Company::count());
        $this->assertSame(3, Phone::count());
    }

    public function test_skips_placeholder_phones_but_still_creates_company(): void
    {
        $rows = [
            ['empresa' => 'Sin Telefono Co', 'contact_name' => 'X', 'position' => 'Y', 'telefono' => 'N/D'],
            ['empresa' => 'Sin Telefono Co', 'contact_name' => 'Z', 'position' => 'W', 'telefono' => 'Pendiente conexión'],
            ['empresa' => 'Sin Telefono Co', 'contact_name' => 'A', 'position' => 'B', 'telefono' => '   '],
        ];

        $counters = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame(1, $counters['companies_created']);
        $this->assertSame(0, $counters['phones_created']);
        $this->assertSame(3, $counters['phones_skipped_placeholder']);
        $this->assertSame(1, Company::count());
        $this->assertSame(0, Phone::count());

        $company = Company::firstOrFail();
        $this->assertCount(1, $company->sectors);
    }

    public function test_preserves_multiple_contacts_with_same_phone_but_avoids_exact_duplicate_rows(): void
    {
        $rows = [
            ['empresa' => 'Triny Rental', 'contact_name' => 'Mary La Hoz', 'position' => 'CEO', 'telefono' => '+51 1 617 2929'],
            ['empresa' => 'Triny Rental', 'contact_name' => 'Jorge Vásquez', 'position' => 'Jefe de Sistemas', 'telefono' => '+51 1 617 2929'],
            ['empresa' => 'Triny Rental', 'contact_name' => 'Mary La Hoz', 'position' => 'CEO', 'telefono' => '+51 1 617 2929'],
        ];

        $counters = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame(1, $counters['companies_created']);
        $this->assertSame(2, $counters['phones_created']);
        $this->assertSame(1, $counters['phones_skipped_duplicate']);
    }

    public function test_reusing_an_existing_sector_does_not_create_a_duplicate_sector(): void
    {
        Sector::create(['name' => self::SECTOR]);

        $rows = [['empresa' => 'Foo', 'contact_name' => 'A', 'position' => 'B', 'telefono' => '999']];
        app(CompanyImportService::class)->importRows($rows, 'ALQUILER DE AUTOS');

        $this->assertSame(1, Sector::count());
    }

    public function test_reusing_an_existing_company_does_not_duplicate_it(): void
    {
        Company::create(['name' => 'Acme Rentals']);

        $rows = [['empresa' => 'acme rentals', 'contact_name' => 'A', 'position' => 'B', 'telefono' => '777']];
        $counters = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame(0, $counters['companies_created']);
        $this->assertSame(1, $counters['companies_reused']);
        $this->assertSame(1, Company::count());
    }

    public function test_running_import_twice_is_idempotent(): void
    {
        $rows = [
            ['empresa' => 'Acme', 'contact_name' => 'A', 'position' => 'X', 'telefono' => '111'],
            ['empresa' => 'Acme', 'contact_name' => 'B', 'position' => 'Y', 'telefono' => '111'],
            ['empresa' => 'Globex', 'contact_name' => null, 'position' => null, 'telefono' => '222'],
        ];

        app(CompanyImportService::class)->importRows($rows, self::SECTOR);
        $companiesAfterFirst = Company::count();
        $phonesAfterFirst = Phone::count();

        $second = app(CompanyImportService::class)->importRows($rows, self::SECTOR);

        $this->assertSame($companiesAfterFirst, Company::count());
        $this->assertSame($phonesAfterFirst, Phone::count());
        $this->assertSame(0, $second['companies_created']);
        $this->assertSame(0, $second['phones_created']);
    }
}
