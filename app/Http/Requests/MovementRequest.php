<?php

namespace App\Http\Requests;

use App\Actions\RecordMovement;
use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovementRequest extends FormRequest
{
    public function rules(): array
    {
        $isCount = $this->input('type') === MovementType::Count->value;

        return [
            'type' => ['required', Rule::enum(MovementType::class)],
            'quantity' => ['required', 'integer', $isCount ? 'min:0' : 'min:1', 'max:'.RecordMovement::MAX_STOCK],
            // A count corrects the balance, so it must say why.
            'note' => [Rule::requiredIf($isCount), 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['note.required' => 'Explain the reason for the count.'];
    }

    public function type(): MovementType
    {
        return $this->enum('type', MovementType::class);
    }
}
