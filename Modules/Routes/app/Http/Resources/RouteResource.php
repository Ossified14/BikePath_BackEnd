<?php

namespace Modules\Routes\Http\Resources;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Routes\Enums\RouteDifficulty;

class RouteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'distance' => (float) $this->distance,
            'difficulty' => $this->difficulty instanceof RouteDifficulty
                ? $this->difficulty->value
                : $this->difficulty,
            'path' => $this->path,
            'is_published' => (bool) $this->is_published,
            'created_by' => $this->created_by,
            'creator' => new UserResource($this->whenLoaded('creator')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
