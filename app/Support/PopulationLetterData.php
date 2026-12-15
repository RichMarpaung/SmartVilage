<?php

namespace App\Support;

use App\Models\Resident;
use Illuminate\Validation\ValidationException;

class PopulationLetterData
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function supportedTypes(): array
    {
        $types = [];
        foreach (PublicServiceCatalog::all() as $code => $item) {
            if ($code === 'SKTM') {
                continue;
            }
            $types[$code] = [
                'name' => $item['name'],
                'workflow' => strtolower($code),
            ];
        }

        return $types;
    }

    public function prepare(int $villageId, array $input): array
    {
        $type = $input['letter_type'] ?? 'DOMICILE';
        $catalog = PublicServiceCatalog::find($type);
        $name = $catalog['name'] ?? 'Surat Pelayanan';
        $extraFieldDefs = $catalog['extra_fields'] ?? [];

        $rules = [
            'resident_id' => 'required|integer',
            'purpose' => 'required|string|min:3|max:500',
            'subject' => 'nullable|string|max:255',
            'body' => 'nullable|string|max:30000',
            'business_name' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:255',
            'business_address' => 'nullable|string|max:500',
            'prospective_spouse_name' => 'nullable|string|max:255',
            'heir_notes' => 'nullable|string|max:1000',
            'income_amount' => 'nullable|string|max:100',
            'lost_item' => 'nullable|string|max:500',
            'land_location' => 'nullable|string|max:500',
            'land_area' => 'nullable|string|max:100',
            'attorney_name' => 'nullable|string|max:255',
            'attorney_nik' => 'nullable|string|max:30',
            'doc_type' => 'nullable|string|max:255',
        ];

        foreach ($extraFieldDefs as $field) {
            $key = $field['key'] ?? null;
            if ($key && ! isset($rules[$key])) {
                $rules[$key] = 'nullable|string|max:1000';
            }
        }

        $data = validator($input, $rules)->validate();

        $resident = Resident::where('village_id', $villageId)
            ->where('life_status', 'ALIVE')
            ->find($data['resident_id']);

        if (! $resident) {
            throw ValidationException::withMessages(['resident_id' => 'Pilih penduduk hidup dari desa penerbit surat.']);
        }

        if (blank($resident->nik) || blank($resident->current_address) || ! $resident->birth_date) {
            throw ValidationException::withMessages(['resident_id' => 'Lengkapi NIK, alamat, dan tanggal lahir pada Data Penduduk terlebih dahulu.']);
        }

        $snapshot = $resident->only([
            'full_name', 'nik', 'family_card_number', 'birth_place', 'gender', 'religion', 'occupation', 'current_address',
        ]);
        $snapshot['birth_date'] = $resident->birth_date->format('d-m-Y');

        $purpose = trim($data['purpose']);
        $subject = ! empty($data['subject']) ? trim($data['subject']) : $name;

        $extraFields = [];
        foreach ($extraFieldDefs as $field) {
            $key = $field['key'] ?? null;
            $val = $key ? trim((string) ($data[$key] ?? '')) : '';
            if ($key && $val !== '') {
                $extraFields[] = [
                    'key' => $key,
                    'label' => $field['label'] ?? $key,
                    'value' => $val,
                ];
            }
        }

        $defaultBodyParts = [
            $catalog['opening'] ?? "Pemerintah Desa menerangkan bahwa permohonan {$name} telah dicatat dengan rincian sebagai berikut:",
        ];
        if ($extraFields !== []) {
            $defaultBodyParts[] = implode("\n", array_map(
                fn (array $item): string => "{$item['label']}: {$item['value']}",
                $extraFields
            ));
        }
        $defaultBodyParts[] = "Keperluan: {$purpose}.";
        $defaultBody = implode("\n\n", $defaultBodyParts);

        $body = ! empty($data['body']) ? trim($data['body']) : match ($type) {
            'DOMICILE' => "Yang bertanda tangan di bawah ini menerangkan bahwa orang yang bersangkutan adalah benar-benar penduduk yang berdomisili dan bertempat tinggal di {$resident->current_address}.\n\nSurat keterangan ini diterbitkan untuk keperluan: {$purpose}.",
            'BUSINESS' => "Yang bertanda tangan di bawah ini menerangkan bahwa orang yang bersangkutan benar memiliki dan mengelola kegiatan usaha".(! empty($data['business_name']) ? " '{$data['business_name']}'" : '').(! empty($data['business_type']) ? " di bidang {$data['business_type']}" : '').(! empty($data['business_address']) ? " beralamat di {$data['business_address']}" : " di wilayah desa kami").".\n\nSurat keterangan ini diberikan untuk keperluan: {$purpose}.",
            'INCOME' => "Yang bertanda tangan di bawah ini menerangkan bahwa orang yang bersangkutan memiliki pekerjaan sebagai {$resident->occupation} dengan rata-rata penghasilan per bulan".(! empty($data['income_amount']) ? " sebesar {$data['income_amount']}" : '').".\n\nSurat keterangan ini diberikan untuk keperluan: {$purpose}.",
            'UNMARRIED' => "Yang bertanda tangan di bawah ini menerangkan bahwa nama yang bersangkutan sampai dengan saat ini tercatat belum pernah melangsungkan perkawinan (berstatus belum kawin) menurut data kependudukan desa.\n\nSurat keterangan ini diberikan untuk keperluan: {$purpose}.",
            'DEATH_CERT' => "Pemerintah Desa menerangkan bahwa telah menerima dan memverifikasi laporan kematian atas nama warga tersebut di atas yang telah meninggal dunia.\n\nSurat keterangan kematian ini diberikan untuk keperluan: {$purpose}.",
            'HEIR' => "Yang bertanda tangan di bawah ini menerangkan susunan ahli waris yang sah dari almarhum/almarhumah".(! empty($data['heir_notes']) ? " ({$data['heir_notes']})" : '').".\n\nSurat keterangan ini diberikan untuk keperluan: {$purpose}.",
            'LOSS' => "Pemerintah Desa menerangkan bahwa orang yang bersangkutan telah melaporkan kehilangan".(! empty($data['lost_item']) ? " berupa: {$data['lost_item']}" : ' dokumen/barang penting')." di wilayah desa.\n\nSurat keterangan ini diberikan sebagai pengantar laporan kepolisian untuk keperluan: {$purpose}.",
            'LAND' => "Pemerintah Desa menerangkan bahwa orang yang bersangkutan menguasai sebidang tanah".(! empty($data['land_location']) ? " yang terletak di {$data['land_location']}" : '').(! empty($data['land_area']) ? " seluas {$data['land_area']}" : '')." secara fisik dan tidak dalam sengketa.\n\nSurat keterangan ini diberikan untuk keperluan: {$purpose}.",
            'KTP_REQUEST' => "Yang bertanda tangan di bawah ini memberikan pengantar kepada yang bersangkutan untuk permohonan penerbitan / perekaman Kartu Tanda Penduduk Elektronik (KTP-el) di Dinas Dukcapil / Kecamatan.\n\nAlasan / Keperluan: {$purpose}.",
            'SKCK' => "Yang bertanda tangan di bawah ini memberikan rekomendasi dan pengantar bagi yang bersangkutan untuk pengurusan Surat Keterangan Catatan Kepolisian (SKCK) di Polsek / Polres.\n\nKeperluan: {$purpose}.",
            'MOVEMENT_REQ' => "Yang bertanda tangan di bawah ini memberikan pengantar pindah domisili bagi yang bersangkutan untuk pengurusan Surat Keterangan Pindah WNI (SKPWNI).\n\nAlasan / Alamat Tujuan: {$purpose}.",
            'MARRIAGE_INTRO' => "Yang bertanda tangan di bawah ini memberikan surat pengantar nikah kepada yang bersangkutan untuk pendaftaran pernikahan di KUA / Kantor Catatan Sipil".(! empty($data['prospective_spouse_name']) ? " dengan calon pasangan: {$data['prospective_spouse_name']}" : '').".\n\nKeperluan: {$purpose}.",
            'STMT_DOMICILE' => "Menyatakan dengan sesungguhnya bahwa yang bersangkutan berdomisili dan bertempat tinggal sah di alamat tersebut di atas dan terdaftar dalam arsip kependudukan desa.\n\nKeperluan pernyataan: {$purpose}.",
            'STMT_UNMARRIED' => "Menyatakan dengan sesungguhnya bahwa sampai saat ini belum pernah menikah baik secara hukum agama maupun negara.\n\nKeperluan pernyataan: {$purpose}.",
            'STMT_POOR' => "Menyatakan dengan sesungguhnya keadaan ekonomi rumah tangga yang bersangkutan tergolong keluarga kurang mampu.\n\nKeperluan pernyataan: {$purpose}.",
            'STMT_HEIR' => "Menyatakan dengan sesungguhnya hubungan dan kedudukan sebagai ahli waris yang sah dari almarhum/almarhumah.\n\nKeperluan pernyataan: {$purpose}.",
            'STMT_RESPONSIBLE' => "Menyatakan kesediaan bertanggung jawab penuh atas kebenaran data dan berkas yang disampaikan.\n\nUrusan / Kegiatan: {$purpose}.",
            'STMT_COMMITMENT' => "Menyatakan kesanggupan untuk memenuhi segala kewajiban dan ketentuan yang dipersyaratkan.\n\nKetentuan / Keperluan: {$purpose}.",
            'POWER_ATT_LAND' => "Memberikan kuasa khusus perwakilan transaksi atau pengurusan administrasi bidang tanah".(! empty($data['attorney_name']) ? " kepada: {$data['attorney_name']}" : '').(! empty($data['land_location']) ? " atas tanah di {$data['land_location']}" : '').".\n\nBatasan kuasa: {$purpose}.",
            'POWER_ATT_HEIR' => "Memberikan kuasa khusus dari para ahli waris".(! empty($data['attorney_name']) ? " kepada perwakilan: {$data['attorney_name']}" : '')." untuk pengurusan peninggalan pewaris.\n\nUrusan kuasa: {$purpose}.",
            'POWER_ATT_DOCS' => "Memberikan kuasa khusus".(! empty($data['attorney_name']) ? " kepada: {$data['attorney_name']}" : '').(! empty($data['doc_type']) ? " untuk mengambil berkas: {$data['doc_type']}" : ' untuk pengambilan dokumen resmi').".\n\nKeperluan: {$purpose}.",
            default => $defaultBody,
        };

        return [
            'letter_type' => $type,
            'resident_id' => $resident->id,
            'sktm_details' => [
                'purpose' => $purpose,
                'identity_snapshot' => $snapshot,
                'extra_fields' => $extraFields,
                'business_name' => $data['business_name'] ?? null,
                'business_type' => $data['business_type'] ?? null,
                'business_address' => $data['business_address'] ?? null,
                'prospective_spouse_name' => $data['prospective_spouse_name'] ?? null,
                'heir_notes' => $data['heir_notes'] ?? null,
                'income_amount' => $data['income_amount'] ?? null,
                'lost_item' => $data['lost_item'] ?? null,
                'land_location' => $data['land_location'] ?? null,
                'land_area' => $data['land_area'] ?? null,
                'attorney_name' => $data['attorney_name'] ?? null,
                'attorney_nik' => $data['attorney_nik'] ?? null,
                'doc_type' => $data['doc_type'] ?? null,
            ],
            'subject' => $subject,
            'recipient_name' => $resident->full_name,
            'recipient_address' => $resident->current_address,
            'body' => $body,
        ];
    }
}
