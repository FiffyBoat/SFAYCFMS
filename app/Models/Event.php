<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $fillable = ['name', 'event_date', 'status', 'description'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(EventTransaction::class);
    }
}
