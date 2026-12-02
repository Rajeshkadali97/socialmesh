<?php

declare(strict_types=1);

namespace App\Http\Requests\AccountSet;

use App\Models\AccountSet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', AccountSet::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceId = $this->user()?->current_workspace_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'connected_account_ids' => ['array'],
            'connected_account_ids.*' => ['string', Rule::exists('connected_accounts', 'id')->where('workspace_id', $workspaceId)],
        ];
    }
}
