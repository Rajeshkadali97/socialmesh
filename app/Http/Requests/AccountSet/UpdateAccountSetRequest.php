<?php

declare(strict_types=1);

namespace App\Http\Requests\AccountSet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('account_set'));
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
