<?php

namespace App\Services\Organization;

use App\Models\BusinessUnit;
use App\Models\DocumentSequence;
use App\Models\Entity;
use App\Models\NumberingProfile;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class DocumentNumberGenerator
{
    /**
     * Generate and reserve the next number atomically.
     *
     * Yearly reset currently follows the calendar year. Fiscal-year reset
     * requires an explicit Entity policy and is intentionally not inferred.
     */
    public function generate(
        NumberingProfile $profile,
        CarbonInterface $documentDate,
        ?BusinessUnit $businessUnit = null
    ): string {
        if (! $profile->exists || ! $profile->is_active) {
            throw new InvalidArgumentException('Profil penomoran tidak aktif atau belum tersimpan.');
        }

        if (! in_array($profile->reset_policy, ['never', 'yearly', 'monthly'], true)) {
            throw new InvalidArgumentException('Reset policy penomoran tidak dikenal.');
        }

        if (! in_array($profile->numbering_scope, ['entity', 'business_unit'], true)) {
            throw new InvalidArgumentException('Scope penomoran tidak dikenal.');
        }

        $entity = Entity::query()
            ->where('tenant_id', $profile->tenant_id)
            ->whereKey($profile->entity_id)
            ->first();

        if (! $entity) {
            throw new RuntimeException('Entity profil penomoran tidak ditemukan.');
        }

        if ($businessUnit !== null) {
            $validUnit = BusinessUnit::query()
                ->where('tenant_id', $profile->tenant_id)
                ->where('entity_id', $profile->entity_id)
                ->whereKey($businessUnit->id)
                ->first();

            if (! $validUnit) {
                throw new InvalidArgumentException('Business Unit tidak berada dalam Entity profil.');
            }

            $businessUnit = $validUnit;
        }

        if ($profile->numbering_scope === 'business_unit' && $businessUnit === null) {
            throw new InvalidArgumentException('Business Unit wajib untuk penomoran dengan scope BU.');
        }

        if ($profile->include_business_unit && $businessUnit === null) {
            throw new InvalidArgumentException('Business Unit wajib karena format nomor memuat kode BU.');
        }

        preg_match_all('/\\{([^}]+)\\}/', $profile->format_pattern, $matches);
        $supportedTokens = ['YYYY', 'MM', 'TYPE', 'ENTITY', 'BU', 'SEQ'];
        if (! in_array('SEQ', $matches[1], true)) {
            throw new InvalidArgumentException('Format nomor wajib memuat token {SEQ}.');
        }
        if (in_array('BU', $matches[1], true) && ! $profile->include_business_unit) {
            throw new InvalidArgumentException('Token {BU} memerlukan opsi include_business_unit.');
        }
        foreach ($matches[1] as $token) {
            if (! in_array($token, $supportedTokens, true)) {
                throw new InvalidArgumentException('Format nomor mengandung token yang tidak didukung: '.$token);
            }
        }

        $scopeKey = $profile->numbering_scope === 'business_unit'
            ? $businessUnit->id
            : 'ENTITY';

        $periodKey = match ($profile->reset_policy) {
            'never' => 'ALL',
            'yearly' => $documentDate->format('Y'),
            'monthly' => $documentDate->format('Ym'),
        };

        $nextNumber = DB::transaction(function () use ($profile, $scopeKey, $periodKey) {
            $now = now();

            DB::table('document_sequences')->upsert([[
                'id' => (string) Str::uuid(),
                'tenant_id' => $profile->tenant_id,
                'entity_id' => $profile->entity_id,
                'numbering_profile_id' => $profile->id,
                'business_unit_id' => $scopeKey === 'ENTITY' ? null : $scopeKey,
                'scope_key' => $scopeKey,
                'period_key' => $periodKey,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['numbering_profile_id', 'scope_key', 'period_key'], ['updated_at']);

            $sequence = DocumentSequence::query()
                ->where('numbering_profile_id', $profile->id)
                ->where('scope_key', $scopeKey)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        }, 5);

        $tokens = [
            '{YYYY}' => $documentDate->format('Y'),
            '{MM}' => $documentDate->format('m'),
            '{TYPE}' => $profile->document_type,
            '{ENTITY}' => $entity->code,
            '{BU}' => $profile->include_business_unit ? $businessUnit->code : '',
            '{SEQ}' => str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT),
        ];

        $number = strtr($profile->format_pattern, $tokens);

        if (preg_match('/\{[^}]+\}/', $number) === 1) {
            throw new InvalidArgumentException('Format nomor mengandung token yang tidak didukung.');
        }

        return $number;
    }
}
