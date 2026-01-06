<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Participant extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'participant_number',
        'first_name',
        'last_name',
        'gender',
        'dob',
        'occupation',
        'identification',
        'mobile',
        'email',
        'address',
        'city',
        'province',
        'zipcode',
        'kyc_status',
        'kyc_verified_at',
        'kyc_provider',
        'credit_score_status',
        'credit_score',
        'credit_rating',
        'credit_score_updated_at',
        'borrower_id',
        'organization_id',
        'branch_id',
    ];

    protected $casts = [
        'dob' => 'date',
        'kyc_verified_at' => 'datetime',
        'credit_score_updated_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll();
    }

    // Relationships
    public function kycVerifications()
    {
        return $this->hasMany(KycVerification::class);
    }

    public function creditScores()
    {
        return $this->hasMany(CreditScore::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function latestKycVerification()
    {
        return $this->hasOne(KycVerification::class)->latestOfMany();
    }

    public function latestCreditScore()
    {
        return $this->hasOne(CreditScore::class)->latestOfMany();
    }

    // Accessors
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getIsKycVerifiedAttribute()
    {
        return $this->kyc_status === 'verified';
    }

    public function getHasCreditScoreAttribute()
    {
        return $this->credit_score_status === 'completed';
    }

    // Auto-generate participant number on creation
    protected static function booted(): void
    {
        static::creating(function ($participant) {
            if (empty($participant->participant_number)) {
                $participant->participant_number = static::generateParticipantNumber();
            }
        });

        // Multi-tenancy global scope (following Borrower pattern)
        static::addGlobalScope('org', function (Builder $query) {
            if (auth()->check()) {
                $query->where('organization_id', auth()->user()->organization_id)
                    ->where('branch_id', auth()->user()->branch_id)
                    ->orWhere('organization_id', '=', NULL);
            }
        });
    }

    public static function generateParticipantNumber(): string
    {
        $date = now()->format('Ymd');
        $lastParticipant = static::withoutGlobalScope('org')
            ->where('participant_number', 'like', "PART-{$date}-%")
            ->orderBy('participant_number', 'desc')
            ->first();

        if ($lastParticipant) {
            $lastNumber = (int) substr($lastParticipant->participant_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('PART-%s-%04d', $date, $newNumber);
    }
}
