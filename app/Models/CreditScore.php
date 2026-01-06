<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'participant_id',
        'request_id',
        'score',
        'rating',
        'score_breakdown',
        'request_data',
        'response_data',
        'status',
        'failure_reason',
    ];

    protected $casts = [
        'score_breakdown' => 'array',
        'request_data' => 'array',
        'response_data' => 'array',
    ];

    // Relationships
    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    // Accessors
    public function getIsCompletedAttribute()
    {
        return $this->status === 'completed';
    }

    public function getRatingColorAttribute()
    {
        return match($this->rating) {
            'A' => 'success',
            'B' => 'info',
            'C' => 'warning',
            'D' => 'danger',
            'E' => 'danger',
            default => 'gray',
        };
    }

    public function getRatingLabelAttribute()
    {
        return match($this->rating) {
            'A' => 'Excellent',
            'B' => 'Good',
            'C' => 'Fair',
            'D' => 'Poor',
            'E' => 'Very Poor',
            default => 'Unknown',
        };
    }
}
