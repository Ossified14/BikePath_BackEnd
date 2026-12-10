<?php

namespace Modules\Reports\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Reports\Database\Factories\ReportFactory;
use Modules\Reports\Enums\ReportStatus;

#[Fillable([
    'reporter_id',
    'latitude',
    'longitude',
    'address',
    'photo_path',
    'description',
    'status',
    'verified_by',
    'verified_at',
])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * Default attribute values for newly instantiated reports.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ReportStatus::Pending->value,
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): ReportFactory
    {
        return ReportFactory::new();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'status' => ReportStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Get the user who submitted this report.
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Get the admin who verified or rejected this report.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
