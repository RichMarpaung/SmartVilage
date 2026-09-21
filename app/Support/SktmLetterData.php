<?php

namespace App\Support;

use App\Models\Resident;
use Illuminate\Validation\ValidationException;

class SktmLetterData
{
    public function prepare(int $villageId, array $input): array
    {
        $data = validator($input, [
            'resident_id' => 'required|integer',
            'purpose' => 'required|string|min:5|max:500',
            'economic_condition' => 'required|string|min:5|max:1000',
            'supporting_reference' => 'required|string|min:5|max:1000',
        ])->validate();
        $resident = Resident::where('village_id', $villageId)->where('life_status', 'ALIVE')->find($data['resident_id']);
        if (! $resident) {
            throw ValidationException::withMessages(['resident_id' => 'Pilih penduduk hidup dari desa penerbit surat.']);
        }
        if (blank($resident->nik) || blank($resident->current_address) || ! $resident->birth_date) {
            throw ValidationException::withMessages(['resident_id' => 'Lengkapi NIK, alamat, dan tanggal lahir pada Data Penduduk terlebih dahulu.']);
        }
        $snapshot = $resident->only(['full_name', 'nik', 'family_card_number', 'birth_place', 'gender', 'religion', 'occupation', 'current_address']);
        $snapshot['birth_date'] = $resident->birth_date->format('d-m-Y');

        return [
            'letter_type' => 'SKTM', 'resident_id' => $resident->id,
            'sktm_details' => [...$data, 'identity_snapshot' => $snapshot],
            'subject' => 'Surat Keterangan Tidak Mampu',
            'recipient_name' => $resident->full_name, 'recipient_address' => $resident->current_address,
            'body' => 'Keperluan: '.$data['purpose']."\nKondisi ekonomi: ".$data['economic_condition']."\nDasar keterangan: ".$data['supporting_reference'],
        ];
    }
}
