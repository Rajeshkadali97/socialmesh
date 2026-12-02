<?php

declare(strict_types=1);

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['nullable', 'string', 'timezone'],
            'industry' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'logo_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:150'],
            'primary_contact_name' => ['nullable', 'string', 'max:120'],
            'primary_contact_email' => ['nullable', 'email', 'max:255'],
            'primary_contact_phone' => ['nullable', 'string', 'max:40'],
            'account_manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'brand_tone' => ['nullable', 'string', 'max:255'],
            'target_audience' => ['nullable', 'string', 'max:1000'],
            'brand_colors' => ['nullable', 'array'],
            'brand_colors.*' => ['string', 'max:32'],
            'content_guidelines' => ['nullable', 'string', 'max:5000'],
            'restricted_topics' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:active,paused,archived'],
            'started_at' => ['nullable', 'date'],
            'services' => ['nullable', 'array'],
            'services.*' => ['string', 'max:100'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
