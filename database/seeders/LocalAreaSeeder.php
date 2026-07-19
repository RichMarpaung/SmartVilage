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
        $village = Village::where('code', '73.12.02.2005')->firstOrFail();

        $hamlets = [
            'Dusun Lonrong' => [1 => 4],
            'Dusun Jampu' => [1 => 4, 2 => 3],
            'Dusun Lenrang' => [1 => 3, 2 => 2],
        ];

        foreach ($hamlets as $name => $neighborhoods) {
            $hamlet = Hamlet::updateOrCreate(
                ['village_id' => $village->id, 'name' => $name],
                ['uid' => Hamlet::where('village_id', $village->id)->where('name', $name)->value('uid') ?? (string) Str::ulid(), 'name' => $name],
            );

            $rtSequence = 1;
            foreach ($neighborhoods as $rwNumber => $rtCount) {
                for ($index = 0; $index < $rtCount; $index++) {
                    $rt = str_pad((string) $rtSequence++, 3, '0', STR_PAD_LEFT);
                    $rw = str_pad((string) $rwNumber, 3, '0', STR_PAD_LEFT);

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
}
