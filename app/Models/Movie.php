<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Movie extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'year',
        'title',
        'studios',
        'winner'
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'winner' => 'boolean',
        ];
    }

    public function producers(): BelongsToMany
    {
        return $this->belongsToMany(Producer::class);
    }
}
