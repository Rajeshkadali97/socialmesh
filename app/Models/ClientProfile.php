<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'workspace_id',
        'industry',
        'website',
        'logo_url',
        'description',
        'location',
        'primary_contact_name',
        'primary_contact_email',
        'primary_contact_phone',
        'account_manager_id',
        'brand_tone',
        'target_audience',
        'brand_colors',
        'content_guidelines',
        'restricted_topics',
        'status',
        'started_at',
        'services',
        'internal_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'brand_colors' => 'array',
            'services' => 'array',
            'started_at' => 'date',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }
}
