<?php

namespace Modules\Routes\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Routes\Database\Factories\RouteFactory;
use Modules\Routes\Enums\RouteDifficulty;

#[Fillable(['name', 'description', 'distance', 'difficulty', 'path', 'created_by'])]
class Route extends Model
{
    /** @use HasFactory<RouteFactory> */
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): RouteFactory
    {
        return RouteFactory::new();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance' => 'float',
            'difficulty' => RouteDifficulty::class,
            'path' => 'array',
        ];
    }

    /**
     * Get the user who created this route.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
