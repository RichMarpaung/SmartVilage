<?php

namespace Database\Seeders;

use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageOrganization;
use Illuminate\Database\Seeder;

class VillageOrganizationEnhancementSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::where('name', 'like', '%Tobadak%')->first() ?? Village::first();
        if (! $village) {
            return;
        }

        // Hapus entri duplikat berjenis OTHER yang bernama sama jika sudah ada entri bertipe AQUACULTURE_GROUP
        $pokdakanSpecific = VillageOrganization::where('village_id', $village->id)
            ->where('name', 'Pokdakan Mina Sejahtera Tobadak')
            ->where('type', '!=', 'OTHER')
            ->first();
        if ($pokdakanSpecific) {
            VillageOrganization::where('village_id', $village->id)
                ->where('name', 'Pokdakan Mina Sejahtera Tobadak')
                ->where('type', 'OTHER')
                ->delete();
        }

        $parcelOffice = VillageLandParcel::where('village_id', $village->id)->where('parcel_number', 'TBD-PEM-001')->value('id');
        $actorId = User::where('scope_id', $village->id)->value('id') ?? User::value('id');
        $positionId = Position::where('is_active', true)->orderByDesc('sort_order')->value('id');
        $residents = Resident::where('village_id', $village->id)->where('life_status', 'ALIVE')->orderBy('id')->take(20)->get();

        $orgs = VillageOrganization::where('village_id', $village->id)->orderBy('id')->get();
        $residentCursor = 0;

        foreach ($orgs as $index => $org) {
            $offsetLat = -2.1476500 + (($index % 5) * 0.00025);
            $offsetLng = 119.3398500 + ((intdiv($index, 5)) * 0.00035);

            $org->update([
                'office_address' => $org->office_address ?: 'Sekretariat '.$org->name.', Desa '.$village->name,
                'latitude' => $org->latitude ?? $offsetLat,
                'longitude' => $org->longitude ?? $offsetLng,
                'village_land_parcel_id' => $org->village_land_parcel_id ?: $parcelOffice,
            ]);

            if ($positionId && $residents->isNotEmpty() && $org->assignments()->where('status', 'ACTIVE')->count() === 0) {
                $roles = ['Ketua', 'Sekretaris', 'Bendahara'];
                foreach ($roles as $roleName) {
                    $resident = $residents[$residentCursor % $residents->count()];
                    $residentCursor++;

                    VillageOfficialAssignment::create([
                        'village_id' => $village->id,
                        'village_organization_id' => $org->id,
                        'position_id' => $positionId,
                        'resident_id' => $resident->id,
                        'source_type' => 'RESIDENT',
                        'official_name' => $resident->full_name,
                        'position_name' => $roleName,
                        'appointment_type' => 'DEFINITIVE',
                        'appointment_decision_number' => $org->legal_basis_number ?: ('SK-'.$org->type.'/'.now()->year),
                        'appointment_decision_date' => $org->established_at ?: now()->toDateString(),
                        'started_at' => $org->established_at ?: now()->toDateString(),
                        'status' => 'ACTIVE',
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]);
                }
            }
        }
    }
}
