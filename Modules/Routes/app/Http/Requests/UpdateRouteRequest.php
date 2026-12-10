<?php

namespace Modules\Routes\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Routes\Enums\RouteDifficulty;
use Modules\Routes\Models\Route;

class UpdateRouteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $route = $this->route('route');
        $user = $this->user();

        if (! $route instanceof Route || $user === null) {
            return false;
        }

        return $user->id === $route->created_by || $user->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'difficulty' => ['sometimes', 'required', Rule::enum(RouteDifficulty::class)],
            'path' => ['sometimes', 'required', 'array', 'min:2'],
            'path.*.lat' => ['required_with:path', 'numeric', 'between:-90,90'],
            'path.*.lng' => ['required_with:path', 'numeric', 'between:-180,180'],
        ];
    }
}
