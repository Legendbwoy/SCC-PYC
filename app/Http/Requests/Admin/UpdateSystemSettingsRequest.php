<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\Shared\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SystemSetting::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:180'],
            'short_name' => ['required', 'string', 'max:32'],
            'parish_name' => ['required', 'string', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
            'contact_phones' => ['nullable', 'array', 'max:10'],
            'contact_phones.*' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable', 'string', 'max:120'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'x_url' => ['nullable', 'url', 'max:255'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'pre_event_checkin_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'monthly_dues_ghs' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'minimum_payment_ghs' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'max_single_cash_ghs' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'max_online_payment_ghs' => ['nullable', 'numeric', 'min:1', 'max:500000'],
            'payment_tiers' => ['nullable', 'array', 'max:20'],
            'payment_tiers.*.label' => ['nullable', 'string', 'max:80'],
            'payment_tiers.*.employment_match' => ['nullable', 'string', 'in:any,working,student,unemployed'],
            'payment_tiers.*.min_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'payment_tiers.*.max_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'payment_tiers.*.min_payment_ghs' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'payment_tiers.*.max_cash_ghs' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'payment_tiers.*.max_online_ghs' => ['nullable', 'numeric', 'min:1', 'max:500000'],
            'allow_partial_payments' => ['nullable', 'boolean'],
            'allow_advance_payments' => ['nullable', 'boolean'],
            'invitation_ttl_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'require_member_approval' => ['nullable', 'boolean'],
            'reference_prefix' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'enforce_admin_2fa' => ['nullable', 'boolean'],
            'idle_timeout_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'idle_countdown_seconds' => ['nullable', 'integer', 'min:15', 'max:300'],
            'birthday_celebration_enabled' => ['nullable', 'boolean'],
            'default_bible_translation' => ['nullable', 'string', 'in:dra,kjv,nkjv,nlt,niv,esv,web,asv'],
            'rosary_openai_api_key' => ['nullable', 'string', 'max:255'],
            'clear_rosary_openai_api_key' => ['nullable', 'boolean'],
            'google_sheets_service_account_json' => ['nullable', 'string', 'max:16000'],
            'clear_google_sheets_service_account_json' => ['nullable', 'boolean'],
        ];
    }
}
