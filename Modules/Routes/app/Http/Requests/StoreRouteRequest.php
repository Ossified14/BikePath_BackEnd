<?php

namespace Modules\Routes\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Routes\Enums\RouteDifficulty;

class StoreRouteRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'difficulty' => ['required', Rule::enum(RouteDifficulty::class)],
            'path' => ['required', 'array', 'min:2'],
            'path.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'path.*.lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
