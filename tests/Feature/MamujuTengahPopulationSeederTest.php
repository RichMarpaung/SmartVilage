<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Livewire\FamilyCards;
use App\Livewire\PopulationResidents;
use App\Models\CommunityUnit;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MamujuTengahFamilyDemoSeeder;
use Database\Seeders\MamujuTengahOpdSeeder;
use Database\Seeders\MamujuTengahVillageAccountSeeder;
use Database\Seeders\MamujuTengahVillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MamujuTengahPopulationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_and_family_seeders_cover_all_five_districts_and_fifty_four_villages_with_at_least_five_families_each(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(MamujuTengahVillageSeeder::class);
        $this->seed(MamujuTengahFamilyDemoSeeder::class);
        $this->seed(MamujuTengahOpdSeeder::class);

        $regency = Regency::query()->where('code', MamujuTengahVillageSeeder::REGENCY_CODE)->firstOrFail();

        $districts = District::query()
            ->where('regency_id', $regency->id)
            ->orderBy('code')
            ->get();

        $this->assertCount(5, $districts);

        $expectedCounts = [
            'Tobadak' => 8,
            'Pangale' => 9,
            'Budong-Budong' => 11,
            'Topoyo' => 15,
            'Karossa' => 11,
        ];

        $villages = Village::query()
            ->whereIn('district_id', $districts->pluck('id'))
            ->with('district')
            ->get();

        $this->assertCount(54, $villages);
        $this->assertSame(0, $villages->where('type', 'kelurahan')->count());

        foreach ($districts as $district) {
            $this->assertSame(
                $expectedCounts[$district->name],
                $villages->where('district_id', $district->id)->count(),
                "Jumlah desa di Kecamatan {$district->name} tidak sesuai.",
            );
        }

        $sulobaja = $villages->firstWhere('code', '76.06.01.2002');
        $this->assertNotNull($sulobaja);
        $this->assertSame('Sulobaja', $sulobaja->name);

        $villageIds = $villages->pluck('id');
        $hamletsByVillage = Hamlet::query()->whereIn('village_id', $villageIds)->get()->groupBy('village_id');
        $cardsByVillage = FamilyCard::query()
            ->whereIn('village_id', $villageIds)
            ->with(['head', 'members'])
            ->get()
            ->groupBy('village_id');

        foreach ($villages as $village) {
            $villageHamlets = $hamletsByVillage->get($village->id) ?? collect();
            $this->assertGreaterThanOrEqual(3, $villageHamlets->count(), "Dusun di Desa {$village->name} kurang dari 3.");

            $rwCount = CommunityUnit::query()->whereIn('hamlet_id', $villageHamlets->pluck('id'))->count();
            $rtCount = NeighborhoodUnit::query()
                ->whereIn('hamlet_id', $villageHamlets->pluck('id'))
                ->whereNotNull('community_unit_id')
                ->count();

            $this->assertGreaterThanOrEqual(3, $rwCount, "RW di Desa {$village->name} kurang dari 3.");
            $this->assertGreaterThanOrEqual(6, $rtCount, "RT di Desa {$village->name} kurang dari 6.");

            $villageCards = $cardsByVillage->get($village->id) ?? collect();
            $this->assertGreaterThanOrEqual(5, $villageCards->count(), "Jumlah KK di Desa {$village->name} kurang dari 5.");

            $seededCards = $villageCards->filter(fn (FamilyCard $card) => $card->number !== '7606041005180001');
            $this->assertCount(5, $seededCards, "Desa {$village->name} harus memiliki 5 KK hasil MamujuTengahFamilyDemoSeeder.");

            foreach ($seededCards as $card) {
                $this->assertSame('ACTIVE', $card->status);
                $this->assertNotNull($card->head);
                $this->assertSame('HEAD', $card->head->family_relationship);
                $this->assertTrue($card->members->contains('family_relationship', 'HEAD'));
                $this->assertTrue($card->members->contains('family_relationship', 'WIFE'));
                $this->assertTrue($card->members->contains('family_relationship', 'CHILD'));
                $this->assertGreaterThanOrEqual(4, $card->members->count());

                foreach ($card->members as $member) {
                    $this->assertSame(16, strlen($member->nik));
                    $this->assertSame('VERIFIED', $member->verification_status);
                    $this->assertSame('ALIVE', $member->life_status);
                    $this->assertNotNull($member->photo_path);
                    Storage::disk('local')->assertExists($member->photo_path);
                }
            }
        }

        // Verify idempotency when re-running both seeders
        $cardsBefore = FamilyCard::query()->whereIn('village_id', $villageIds)->count();
        $residentsBefore = Resident::withTrashed()->whereIn('village_id', $villageIds)->count();

        $this->seed(MamujuTengahVillageSeeder::class);
        $this->seed(MamujuTengahFamilyDemoSeeder::class);

        $this->assertSame($cardsBefore, FamilyCard::query()->whereIn('village_id', $villageIds)->count());
        $this->assertSame($residentsBefore, Resident::withTrashed()->whereIn('village_id', $villageIds)->count());

        // Verify regency admin of Mamuju Tengah can browse seeded KK and residents
        $admin = User::query()->where('username', 'admin_mamuju_tengah')->firstOrFail()->useActiveRole('admin_kabupaten');
        $this->actingAs($admin);
        session(['smart_village_role' => 'regency', 'smart_village_role_code' => 'admin_kabupaten']);

        Livewire::test(FamilyCards::class)
            ->assertViewHas('stats', fn (array $stats) => $stats['total'] === $cardsBefore && $stats['withoutHead'] === 0);

        Livewire::test(PopulationResidents::class)
            ->call('selectRegionFilter', 'district:'.$sulobaja->district_id)
            ->call('selectRegionFilter', 'village:'.$sulobaja->id)
            ->assertViewHas('stats', fn (array $stats) => $stats['verified'] === 23);
    }

    public function test_village_account_seeder_creates_district_and_executive_village_accounts_for_all_fifty_four_villages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(MamujuTengahOpdSeeder::class);
        $this->seed(MamujuTengahVillageAccountSeeder::class);
        $this->seed(MamujuTengahVillageAccountSeeder::class);

        $districts = District::query()->where('code', 'like', '76.06.%')->get();
        $villages = Village::query()->whereIn('district_id', $districts->pluck('id'))->get();

        $this->assertCount(5, $districts);
        $this->assertCount(54, $villages);

        foreach ($districts as $district) {
            $slug = Str::slug($district->name, '_');
            $camat = User::query()->where('email', "admin.kec.{$slug}@mamujutengah.test")->first();
            $this->assertNotNull($camat);
            $this->assertSame('district', $camat->scope_type);
            $this->assertSame($district->id, $camat->scope_id);
            $this->assertTrue($camat->hasRole('admin_kecamatan'));
        }

        foreach ($villages as $village) {
            $slug = Str::slug($village->name, '_');
            foreach (MamujuTengahVillageAccountSeeder::villageAccountRoles() as $roleMeta) {
                $email = "{$roleMeta['prefix']}.{$slug}@mamujutengah.test";
                $account = User::query()->where('email', $email)->first();
                $this->assertNotNull($account, "Akun {$email} belum terbuat.");
                $this->assertSame('village', $account->scope_type);
                $this->assertSame($village->id, $account->scope_id);
                $this->assertTrue($account->hasRole($roleMeta['role']));
            }
        }

        $authenticator = app(AuthenticatePortalUser::class);
        [$operatorSulobaja, $operatorRoleCode, $portal] = $authenticator->handle('operator.sulobaja@mamujutengah.test', 'password');
        $this->assertSame('village', $portal);
        $this->assertSame('operator_desa', $operatorRoleCode);

        [$kadesSulobaja, $kadesRoleCode, $kadesPortal] = $authenticator->handle('kades.sulobaja@mamujutengah.test', 'password');
        $this->assertSame('village', $kadesPortal);
        $this->assertSame('kepala_desa', $kadesRoleCode);
    }
}
