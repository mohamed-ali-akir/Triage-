<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TriageTicketRequest extends FormRequest
{
    /**
     * Checked before the rules: someone who may not triage this ticket gets a 403, and cannot
     * tell from the validation errors which category ids are active.
     */
    public function authorize(): bool
    {
        return $this->user()->can('triage', $this->route('ticket'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Only an active category can be chosen.
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ];
    }
}
