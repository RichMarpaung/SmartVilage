<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administration_book_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('book_type', 32);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['village_id', 'book_type', 'year'], 'administration_book_sequence_unique');
        });

        Schema::create('general_agenda_entries', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('sequence');
            $table->string('direction', 12);
            $table->foreignId('incoming_letter_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('outgoing_letter_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('event_date');
            $table->timestamps();
            $table->unique(['village_id', 'year', 'sequence'], 'general_agenda_sequence_unique');
            $table->unique('incoming_letter_id');
            $table->unique('outgoing_letter_id');
            $table->index(['village_id', 'event_date']);
        });

        Schema::create('expedition_register_entries', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('letter_distribution_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('sequence');
            $table->timestamps();
            $table->unique(['village_id', 'year', 'sequence'], 'expedition_register_sequence_unique');
        });

        Schema::create('promulgation_register_entries', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('village_regulation_id')->constrained()->cascadeOnDelete();
            $table->string('publication_type', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('sequence');
            $table->date('promulgated_at');
            $table->timestamps();
            $table->unique(['village_id', 'year', 'sequence'], 'promulgation_register_sequence_unique');
            $table->unique(['village_regulation_id', 'publication_type'], 'promulgation_source_unique');
            $table->index(['village_id', 'promulgated_at']);
        });

        $this->backfill();
    }

    private function backfill(): void
    {
        DB::table('villages')->orderBy('id')->pluck('id')->each(function (int $villageId): void {
            $agendaRows = collect();
            DB::table('incoming_letters')->where('village_id', $villageId)->whereNotNull('agenda_sequence')
                ->get(['id', 'received_date'])->each(fn ($row) => $agendaRows->push([
                    'direction' => 'INCOMING', 'source_id' => $row->id, 'event_date' => $row->received_date,
                ]));
            DB::table('outgoing_letters as letters')->where('letters.village_id', $villageId)
                ->join('letter_distributions as distributions', 'distributions.outgoing_letter_id', '=', 'letters.id')
                ->groupBy('letters.id')->selectRaw('letters.id, MIN(distributions.distributed_at) as event_date')
                ->get()->each(fn ($row) => $agendaRows->push([
                    'direction' => 'OUTGOING', 'source_id' => $row->id, 'event_date' => $row->event_date,
                ]));

            $this->insertChronological($villageId, 'GENERAL_AGENDA', $agendaRows, function (array $row, int $year, int $sequence) use ($villageId): void {
                DB::table('general_agenda_entries')->insert([
                    'uid' => (string) Str::ulid(), 'village_id' => $villageId, 'year' => $year,
                    'sequence' => $sequence, 'direction' => $row['direction'],
                    'incoming_letter_id' => $row['direction'] === 'INCOMING' ? $row['source_id'] : null,
                    'outgoing_letter_id' => $row['direction'] === 'OUTGOING' ? $row['source_id'] : null,
                    'event_date' => Carbon::parse($row['event_date'])->toDateString(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            });

            $distributions = DB::table('letter_distributions as distributions')
                ->join('outgoing_letters as letters', 'letters.id', '=', 'distributions.outgoing_letter_id')
                ->where('letters.village_id', $villageId)->get(['distributions.id as source_id', 'distributions.distributed_at as event_date']);
            $this->insertChronological($villageId, 'EXPEDITION', $distributions, function (array $row, int $year, int $sequence) use ($villageId): void {
                DB::table('expedition_register_entries')->insert([
                    'uid' => (string) Str::ulid(), 'village_id' => $villageId,
                    'letter_distribution_id' => $row['source_id'], 'year' => $year, 'sequence' => $sequence,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });

            $publications = collect();
            DB::table('village_regulations')->where('village_id', $villageId)->get()->each(function ($regulation) use ($publications): void {
                if ($regulation->village_gazette_number && $regulation->village_gazette_promulgated_at) {
                    $publications->push(['source_id' => $regulation->id, 'publication_type' => 'GAZETTE', 'event_date' => $regulation->village_gazette_promulgated_at]);
                }
                if ($regulation->village_news_number && $regulation->village_news_promulgated_at) {
                    $publications->push(['source_id' => $regulation->id, 'publication_type' => 'NEWS', 'event_date' => $regulation->village_news_promulgated_at]);
                }
            });
            $this->insertChronological($villageId, 'PROMULGATION', $publications, function (array $row, int $year, int $sequence) use ($villageId): void {
                DB::table('promulgation_register_entries')->insert([
                    'uid' => (string) Str::ulid(), 'village_id' => $villageId,
                    'village_regulation_id' => $row['source_id'], 'publication_type' => $row['publication_type'],
                    'year' => $year, 'sequence' => $sequence, 'promulgated_at' => Carbon::parse($row['event_date'])->toDateString(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        });
    }

    private function insertChronological(int $villageId, string $bookType, iterable $rows, callable $insert): void
    {
        $counters = [];
        collect($rows)->map(fn ($row) => (array) $row)
            ->sortBy(fn (array $row) => sprintf('%s|%s|%020d', $row['event_date'], $row['direction'] ?? $row['publication_type'] ?? '', $row['source_id']))
            ->each(function (array $row) use (&$counters, $insert): void {
                $year = (int) Carbon::parse($row['event_date'])->format('Y');
                $insert($row, $year, $counters[$year] = ($counters[$year] ?? 0) + 1);
            });
        foreach ($counters as $year => $current) {
            DB::table('administration_book_sequences')->updateOrInsert(
                ['village_id' => $villageId, 'book_type' => $bookType, 'year' => $year],
                ['current_number' => $current, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promulgation_register_entries');
        Schema::dropIfExists('expedition_register_entries');
        Schema::dropIfExists('general_agenda_entries');
        Schema::dropIfExists('administration_book_sequences');
    }
};
