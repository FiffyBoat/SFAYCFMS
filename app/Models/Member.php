<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $fillable = ['membership_no', 'first_name', 'last_name', 'phone', 'email', 'date_joined', 'status', 'emergency_contact', 'last_reminded_at'];

    protected function casts(): array
    {
        return ['date_joined' => 'date', 'last_reminded_at' => 'datetime'];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function duesAssessments(): HasMany
    {
        return $this->hasMany(DuesAssessment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
