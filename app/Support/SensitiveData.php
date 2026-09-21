<?php

namespace App\Support;

final class SensitiveData
{
    private const REDACTED_KEYS = [
        'password', 'password_confirmation', 'current_password', 'remember_token',
        'file_content', 'payload', 'document_content',
        'health_notes', 'clinical_notes', 'diagnosis', 'correction_reason',
        'sktm_details', 'identity_snapshot', 'eligibility_notes', 'proposal_notes', 'verification_notes',
        'decision_notes', 'review_note', 'social_assistance_notes',
        'tax_identifier', 'contact_phone_override', 'contact_email_override',
        'external_identity_reason', 'contact_override_reason',
    ];

    private const MASKED_IDENTIFIER_KEYS = [
        'nik', 'family_card_number', 'no_kk', 'father_nik', 'mother_nik',
        'reporter_nik', 'subject_identifier', 'passport_number',
        'residence_permit_number', 'document_number', 'npwp',
    ];

    public static function maskIdentifier(?string $value, int $visibleStart = 4, int $visibleEnd = 4): string
    {
        if (blank($value)) {
            return '-';
        }

        $value = (string) $value;
        $length = mb_strlen($value);
        if ($length <= $visibleStart + $visibleEnd) {
            return str_repeat('•', max(4, $length));
        }

        return mb_substr($value, 0, $visibleStart)
            .str_repeat('•', $length - $visibleStart - $visibleEnd)
            .mb_substr($value, -$visibleEnd);
    }

    public static function sanitizePayload(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        return collect($payload)->mapWithKeys(function (mixed $value, string|int $key): array {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                return [$key => '[REDACTED]'];
            }
            if (in_array($normalizedKey, self::MASKED_IDENTIFIER_KEYS, true)) {
                return [$key => self::maskIdentifier(is_scalar($value) ? (string) $value : null)];
            }
            if (is_array($value)) {
                return [$key => self::sanitizePayload($value)];
            }

            return [$key => $value];
        })->all();
    }

    public static function sanitizeText(string $value): string
    {
        $value = preg_replace('/\b\d{16}\b/u', '[MASKED_IDENTIFIER]', $value) ?? $value;

        return preg_replace('/(?i)(password|token|secret|authorization)(\s*[:=]\s*)[^\s,;]+/u', '$1$2[REDACTED]', $value) ?? $value;
    }
}
