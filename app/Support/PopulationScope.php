<?php

namespace App\Support;

use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;

class PopulationScope
{
    public function __construct(private readonly AdministrationScope $scope) {}

    public function allowsVillage(User $user, ?int $villageId): bool
    {
        return $villageId !== null && $this->scope->allowsVillage($user, $villageId);
    }

    public function allowsResident(User $user, Resident $resident): bool
    {
        if ($user->isCitizen()) {
            return $user->resident?->family_card_number === $resident->family_card_number;
        }

        return $this->allowsVillage($user, $resident->village_id);
    }

    public function allowsFamilyCard(User $user, FamilyCard $card): bool
    {
        if ($user->isCitizen()) {
            return $user->resident?->family_card_number === $card->number;
        }

        return $this->allowsVillage($user, $card->village_id);
    }
}
