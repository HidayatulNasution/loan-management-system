<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KycVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'participant_id',
        'provider',
        'verification_id',
        'status',
        'request_data',
        'response_data',
        'failure_reason',
        'verified_at',
    ];

    protected $casts = [
        'request_data' => 'array',
        'response_data' => 'array',
        'verified_at' => 'datetime',
    ];

    // Relationships
    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    // Accessors
    public function getIsSuccessAttribute()
    {
        return $this->status === 'success';
    }

    public function getProviderNameAttribute()
    {
        return ucfirst($this->provider);
    }
}
