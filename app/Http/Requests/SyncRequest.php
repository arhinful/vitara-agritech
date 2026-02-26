<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'communities' => ['array'],
            'communities.*.external_id' => ['required', 'uuid'],
            'communities.*.name' => ['required', 'string'],
            'communities.*.metadata' => ['nullable', 'array'],
            'communities.*.updated_at' => ['required', 'date'],

            'farmers' => ['array'],
            'farmers.*.external_id' => ['required', 'uuid'],
            'farmers.*.community_external_id' => ['required', 'uuid'],
            'farmers.*.name' => ['required', 'string'],
            'farmers.*.metadata' => ['nullable', 'array'],
            'farmers.*.updated_at' => ['required', 'date'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $communities = $this->input('communities', []);
            $farmers = $this->input('farmers', []);

            if (empty($communities) && empty($farmers)) {
                $validator->errors()->add(
                    'payload',
                    'The sync payload must contain at least one community or farmer.'
                );
            }
        });
    }
}
