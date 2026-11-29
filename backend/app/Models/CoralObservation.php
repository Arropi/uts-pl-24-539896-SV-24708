<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoralObservation extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'coral_observations';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'coral_colony_id',
        'user_id',
        'tanggal_observasi',
        'suhu_air_celsius',
        'persentase_hidup',
        'catatan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suhu_air_celsius' => 'float',
            'persentase_hidup' => 'integer',
        ];
    }

    public function colony(): BelongsTo
    {
        return $this->belongsTo(CoralColony::class, 'coral_colony_id');
    }

    public function observer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
