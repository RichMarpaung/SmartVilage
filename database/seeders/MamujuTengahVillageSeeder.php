<?php

namespace Database\Seeders;

use App\Models\CommunityUnit;
use App\Models\District;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MamujuTengahVillageSeeder extends Seeder
{
    public const REGENCY_CODE = '76.06';

    private const TOPOYO_HAMLETS = [
        'Dusun Topoyo',
        'Dusun Tabolang',
        'Dusun Bambamanurung',
    ];

    /**
     * Daftar resmi 5 kecamatan dan 54 desa di Kabupaten Mamuju Tengah berdasarkan kode Kemendagri.
     *
     * @return array<int, array{code: string, name: string, postal_code: string, villages: array<string, string>}>
     */
    public static function districts(): array
    {
        return [
            [
                'code' => '76.06.01',
                'name' => 'Tobadak',
                'postal_code' => '91463',
                'villages' => [
                    '76.06.01.2001' => 'Mahahe',
                    '76.06.01.2002' => 'Sulobaja',
                    '76.06.01.2003' => 'Tobadak',
                    '76.06.01.2004' => 'Palongaan',
                    '76.06.01.2005' => 'Batu Parigi',
                    '76.06.01.2006' => 'Bambadaru',
                    '76.06.01.2007' => 'Sejati',
                    '76.06.01.2008' => 'Saloadak',
                ],
            ],
            [
                'code' => '76.06.02',
                'name' => 'Pangale',
                'postal_code' => '91462',
                'villages' => [
                    '76.06.02.2001' => 'Polo Pangale',
                    '76.06.02.2002' => 'Pangale',
                    '76.06.02.2003' => 'Sartanamaju',
                    '76.06.02.2004' => 'Polo Lereng',
                    '76.06.02.2005' => 'Kuo',
                    '76.06.02.2006' => 'Polo Camba',
                    '76.06.02.2007' => 'Lamba-lamba',
                    '76.06.02.2008' => 'Kombiling',
                    '76.06.02.2009' => 'Lemo-Lemo',
                ],
            ],
            [
                'code' => '76.06.03',
                'name' => 'Budong-Budong',
                'postal_code' => '91461',
                'villages' => [
                    '76.06.03.2001' => 'Babana',
                    '76.06.03.2002' => 'Lumu',
                    '76.06.03.2003' => 'Pontanakayang',
                    '76.06.03.2004' => 'Salogatta',
                    '76.06.03.2005' => 'Kire',
                    '76.06.03.2006' => 'Tinali',
                    '76.06.03.2007' => 'Salumanurung',
                    '76.06.03.2008' => 'Pasapa',
                    '76.06.03.2009' => 'Bojo',
                    '76.06.03.2010' => 'Barakkang',
                    '76.06.03.2011' => 'Lembah Hada',
                ],
            ],
            [
                'code' => '76.06.04',
                'name' => 'Topoyo',
                'postal_code' => '91464',
                'villages' => [
                    '76.06.04.2001' => 'Budong-Budong',
                    '76.06.04.2002' => 'Topoyo',
                    '76.06.04.2003' => 'Tumbu',
                    '76.06.04.2004' => 'Kabubu',
                    '76.06.04.2005' => 'Waeputeh',
                    '76.06.04.2006' => 'Tangkou',
                    '76.06.04.2007' => 'Tabolang',
                    '76.06.04.2008' => 'Paraili',
                    '76.06.04.2009' => 'Salupangkang',
                    '76.06.04.2010' => 'Salupangkang IV',
                    '76.06.04.2011' => 'Tappilina',
                    '76.06.04.2012' => 'Bambamanurung',
                    '76.06.04.2013' => 'Salulekbo',
                    '76.06.04.2014' => 'Pangalloang',
                    '76.06.04.2015' => 'Sinabatta',
                ],
            ],
            [
                'code' => '76.06.05',
                'name' => 'Karossa',
                'postal_code' => '91460',
                'villages' => [
                    '76.06.05.2001' => 'Karossa',
                    '76.06.05.2002' => 'Tasokko',
                    '76.06.05.2003' => 'Lara',
                    '76.06.05.2004' => 'Kadaila',
                    '76.06.05.2005' => 'Kayu Calla',
                    '76.06.05.2006' => 'Lembah Hopo',
                    '76.06.05.2007' => 'Benggaulu',
                    '76.06.05.2008' => 'Suka Maju',
                    '76.06.05.2009' => 'Kambunong',
                    '76.06.05.2010' => 'Salubiro',
                    '76.06.05.2011' => 'Sanjango',
                ],
            ],
        ];
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            $province = Province::query()->updateOrCreate(
                ['code' => '76'],
                [
                    'uid' => Province::query()->where('code', '76')->value('uid') ?? (string) Str::ulid(),
                    'name' => 'SULAWESI BARAT',
                ],
            );

            $regency = Regency::query()->updateOrCreate(
                ['code' => self::REGENCY_CODE],
                [
                    'uid' => Regency::query()->where('code', self::REGENCY_CODE)->value('uid') ?? (string) Str::ulid(),
                    'province_id' => $province->id,
                    'name' => 'MAMUJU TENGAH',
                    'type' => 'kabupaten',
                ],
            );

            $existingDistricts = District::query()
                ->where('regency_id', $regency->id)
                ->get()
                ->keyBy('code');

            $existingVillages = Village::query()
                ->whereIn('district_id', $existingDistricts->pluck('id'))
                ->get()
                ->keyBy('code');

            $existingHamlets = Hamlet::query()
                ->whereIn('village_id', $existingVillages->pluck('id'))
                ->get()
                ->groupBy('village_id');

            $allHamletIds = $existingHamlets->flatten()->pluck('id');
            $existingRws = CommunityUnit::query()
                ->whereIn('hamlet_id', $allHamletIds)
                ->get()
                ->keyBy(fn (CommunityUnit $unit) => $unit->hamlet_id.'|'.$unit->number);

            $existingRts = NeighborhoodUnit::query()
                ->whereIn('hamlet_id', $allHamletIds)
                ->get()
                ->keyBy(fn (NeighborhoodUnit $unit) => $unit->hamlet_id.'|'.$unit->rt.'|'.$unit->rw);

            foreach (self::districts() as $districtData) {
                $existingDistrict = $existingDistricts->get($districtData['code']);
                $district = District::query()->updateOrCreate(
                    ['code' => $districtData['code']],
                    [
                        'uid' => $existingDistrict?->uid ?? (string) Str::ulid(),
                        'regency_id' => $regency->id,
                        'name' => $districtData['name'],
                    ],
                );

                foreach ($districtData['villages'] as $villageCode => $villageName) {
                    $existingVillage = $existingVillages->get($villageCode);
                    $village = Village::query()->updateOrCreate(
                        ['code' => $villageCode],
                        [
                            'uid' => $existingVillage?->uid ?? (string) Str::ulid(),
                            'district_id' => $district->id,
                            'name' => $villageName,
                            'type' => 'desa',
                        ],
                    );

                    $hamletNames = $villageCode === '76.06.04.2002'
                        ? self::TOPOYO_HAMLETS
                        : [
                            'Dusun '.$villageName.' Induk',
                            'Dusun '.$villageName.' Timur',
                            'Dusun '.$villageName.' Sejahtera',
                        ];

                    $villageHamlets = ($existingHamlets->get($village->id) ?? collect())->keyBy('name');

                    foreach ($hamletNames as $hamletName) {
                        $existingHamlet = $villageHamlets->get($hamletName);
                        $hamlet = Hamlet::query()->updateOrCreate(
                            ['village_id' => $village->id, 'name' => $hamletName],
                            [
                                'uid' => $existingHamlet?->uid ?? (string) Str::ulid(),
                                'is_active' => true,
                            ],
                        );

                        $rwKey = $hamlet->id.'|001';
                        $existingRw = $existingRws->get($rwKey);
                        $rw = CommunityUnit::query()->updateOrCreate(
                            ['hamlet_id' => $hamlet->id, 'number' => '001'],
                            [
                                'uid' => $existingRw?->uid ?? (string) Str::ulid(),
                                'name' => 'RW 001 '.$hamletName,
                                'is_active' => true,
                            ],
                        );

                        foreach (['001', '002'] as $rtNumber) {
                            $rtKey = $hamlet->id.'|'.$rtNumber.'|001';
                            $existingRt = $existingRts->get($rtKey);
                            NeighborhoodUnit::query()->updateOrCreate(
                                ['hamlet_id' => $hamlet->id, 'rt' => $rtNumber, 'rw' => '001'],
                                [
                                    'uid' => $existingRt?->uid ?? (string) Str::ulid(),
                                    'community_unit_id' => $rw->id,
                                    'is_active' => true,
                                ],
                            );
                        }
                    }
                }
            }
        });
    }
}
