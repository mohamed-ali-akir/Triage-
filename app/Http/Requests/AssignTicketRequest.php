<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends FormRequest
{
    /**
     * Checked before the rules: someone who may not assign this ticket gets a 403, and cannot
     * tell from the validation errors which user ids are active technicians.
     */
    public function authorize(): bool
    {
        return $this->user()->can($this->filled('assignee_id') ? 'assignTo' : 'assign', $this->route('ticket'));
    }

    /**
     * Without "assignee_id" the technician takes the ticket for themselves.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'assignee_id' => [
                'nullable',
                'integer',
                // A ticket is only given to an active technician.
                Rule::exists('users', 'id')->where('role', UserRole::Technician->value)->where('is_active', true),
            ],
        ];
    }
}
