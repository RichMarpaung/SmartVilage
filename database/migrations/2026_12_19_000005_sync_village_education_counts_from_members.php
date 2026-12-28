<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $counts = DB::table('village_education_members')
            ->selectRaw("institution_id, SUM(CASE WHEN member_type = 'TEACHER' THEN 1 ELSE 0 END) as teacher_total, SUM(CASE WHEN member_type = 'STUDENT' THEN 1 ELSE 0 END) as student_total")
            ->groupBy('institution_id')
            ->get()
            ->keyBy('institution_id');

        DB::table('village_education_institutions')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($institutions) use ($counts): void {
                foreach ($institutions as $institution) {
                    $row = $counts->get($institution->id);

                    DB::table('village_education_institutions')
                        ->where('id', $institution->id)
                        ->update([
                            'teacher_count' => $row ? (int) $row->teacher_total : 0,
                            'student_count' => $row ? (int) $row->student_total : 0,
                        ]);
                }
            });
    }

    public function down(): void
    {
        //
    }
};
