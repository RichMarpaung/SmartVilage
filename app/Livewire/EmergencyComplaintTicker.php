<?php

namespace App\Livewire;

use App\Models\Complaint;
use App\Support\ComplaintScope;
use Livewire\Component;

class EmergencyComplaintTicker extends Component
{
    public function render()
    {
        $user = auth()->user();
        $alerts = $user?->hasPermission('pengaduan.view')
            ? app(ComplaintScope::class)->apply($user, Complaint::query())->with(['category', 'village', 'assignments'])
                ->where('urgency', 'EMERGENCY')->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED'])
                ->orderBy('response_due_at')->limit(20)->get() : collect();

        return view('livewire.emergency-complaint-ticker', ['alerts' => $alerts]);
    }
}
