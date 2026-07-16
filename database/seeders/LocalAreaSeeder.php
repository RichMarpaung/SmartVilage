<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LocalAreaSeeder extends Seeder
{
    /**
     * Seed local hamlet and RT/RW data.
     */
    public function run(): void
    {
        $village = Village::where('code', '73.06.01.2018')->firstOrFail();

        $hamlets = [
            'Dusun Katangka',
            'Dusun Paccinongan',
        ];

        foreach ($hamlets as $name) {
            $hamlet = Hamlet::updateOrCreate(
                ['village_id' => $village->id, 'name' => $name],
                ['uid' => Hamlet::where('village_id', $village->id)->where('name', $name)->value('uid') ?? (string) Str::ulid(), 'name' => $name],
            );

            foreach ([['001', '001'], ['002', '001']] as [$rt, $rw]) {
                NeighborhoodUnit::updateOrCreate(
                    ['hamlet_id' => $hamlet->id, 'rt' => $rt, 'rw' => $rw],
                    [
                        'uid' => NeighborhoodUnit::where('hamlet_id', $hamlet->id)->where('rt', $rt)->where('rw', $rw)->value('uid') ?? (string) Str::ulid(),
                        'rt' => $rt,
                        'rw' => $rw,
                    ],
                );
            }
        }
    }
}
