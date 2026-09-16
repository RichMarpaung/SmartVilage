<?php

namespace App\Observers;

use App\Actions\RecordUserActivity;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\SpecialPopulationRecord;
use Illuminate\Database\Eloquent\Model;

class AuditPopulationModelObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'CREATED', null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $before = collect($model->getOriginal())->only(array_keys($model->getChanges()))->all();
        $this->record($model, 'UPDATED', $before, $model->getChanges());
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'DELETED', $model->getOriginal(), null);
    }

    private function record(Model $model, string $event, ?array $before, ?array $after): void
    {
        $actor = auth()->user();
        if (! $actor) {
            return;
        }
        if ($model instanceof FamilySocioeconomicProfile) {
            foreach (['health_notes', 'notes'] as $field) {
                if (array_key_exists($field, $before ?? [])) {
                    $before[$field] = '[REDACTED]';
                }
                if (array_key_exists($field, $after ?? [])) {
                    $after[$field] = '[REDACTED]';
                }
            }
        }
        $prefix = match (true) {
            $model instanceof FamilyCard => 'FAMILY_CARD',
            $model instanceof FamilySocioeconomicProfile => 'FAMILY_SOCIOECONOMIC_PROFILE',
            $model instanceof SpecialPopulationRecord => 'SPECIAL_POPULATION_RECORD',
            default => class_basename($model),
        };
        $villageId = $model->getAttribute('village_id')
            ?: $model->getRelationValue('familyCard')?->village_id
            ?: $model->getRelationValue('resident')?->village_id;
        app(RecordUserActivity::class)->handle($actor, $prefix.'_'.$event, class_basename($model).' '.strtolower($event).'.', $model, $before, $after, $villageId);
    }
}
