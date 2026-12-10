<?php

namespace App\Http\Requests;

use App\Models\Application;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * GET /stats?du=2026-07-01&au=2026-12-31&application=CRM (§ 10).
 * Par défaut : les 6 derniers mois, mois en cours compris.
 */
class StatistiquesRequest extends FormRequest
{
    /** Au-delà, les séries mensuelles deviennent illisibles. */
    public const MOIS_MAXIMUM = 36;

    public function authorize(): bool
    {
        return $this->user()->can('viewStats', Ticket::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'du' => ['sometimes', 'date_format:Y-m-d'],
            'au' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:du'],
            'application' => ['sometimes', 'string', 'exists:applications,code'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                if ($this->du()->startOfMonth()->diffInMonths($this->au(), true) >= self::MOIS_MAXIMUM) {
                    $validator->errors()->add('au', 'La période ne peut pas dépasser '.self::MOIS_MAXIMUM.' mois.');
                }
            },
        ];
    }

    public function du(): CarbonImmutable
    {
        $du = $this->input('du');

        return $du
            ? CarbonImmutable::createFromFormat('!Y-m-d', $du, config('tickets.fuseau'))
            : CarbonImmutable::now(config('tickets.fuseau'))->subMonthsNoOverflow(5)->startOfMonth();
    }

    public function au(): CarbonImmutable
    {
        $au = $this->input('au');

        return $au
            ? CarbonImmutable::createFromFormat('!Y-m-d', $au, config('tickets.fuseau'))
            : CarbonImmutable::now(config('tickets.fuseau'))->startOfDay();
    }

    public function application(): ?Application
    {
        $code = $this->validated('application');

        return $code ? Application::where('code', $code)->firstOrFail() : null;
    }
}
