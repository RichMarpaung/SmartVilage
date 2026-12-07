<?php

namespace App\Support;

use App\Models\CommunityUnit;
use App\Models\District;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Province;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use Illuminate\Support\Facades\Storage;

class ApplicationBranding
{
    public function for(User $user): ?array
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return null;
        }

        if ($user->scope_type === 'province') {
            return $this->province(Province::find($user->scope_id));
        }

        if ($user->scope_type === 'regency') {
            return $this->regency(Regency::with('province')->find($user->scope_id));
        }

        if ($user->scope_type === 'district') {
            return $this->regency(District::with('regency.province')->find($user->scope_id)?->regency);
        }

        $villageId = match ($user->scope_type) {
            'village' => $user->scope_id,
            'hamlet' => Hamlet::find($user->scope_id)?->village_id,
            'community_unit' => CommunityUnit::with('hamlet')->find($user->scope_id)?->hamlet?->village_id,
            'neighborhood_unit' => NeighborhoodUnit::with('hamlet')->find($user->scope_id)?->hamlet?->village_id,
            default => $user->isCitizen() ? $user->resident?->village_id : null,
        };

        return $villageId ? $this->village(Village::with('district.regency.province')->find($villageId)) : null;
    }

    private function village(?Village $village): ?array
    {
        if (! $village) {
            return null;
        }

        $path = VillageProfileVersion::where('village_id', $village->id)->where('is_current', true)->where('status', 'APPROVED')->value('logo_path');
        if ($path && Storage::disk('public')->exists($path)) {
            $image = VillageLetterPresentation::image($path, 'public') ?: Storage::disk('public')->url($path);

            return ['src' => $image, 'alt' => 'Logo '.ucfirst(strtolower($village->type)).' '.$village->name];
        }

        return $this->regency($village->district?->regency);
    }

    private function regency(?Regency $regency): ?array
    {
        if (! $regency) {
            return null;
        }

        if ($image = VillageLetterPresentation::image($regency->logo_path)) {
            return ['src' => $image, 'alt' => 'Logo '.ucfirst(strtolower($regency->type)).' '.$regency->name];
        }

        return $this->province($regency->province);
    }

    private function province(?Province $province): ?array
    {
        if ($province && $image = VillageLetterPresentation::image($province->logo_path)) {
            return ['src' => $image, 'alt' => 'Logo Provinsi '.$province->name];
        }

        return null;
    }
}
