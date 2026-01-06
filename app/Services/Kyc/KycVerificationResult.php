<?php

namespace App\Services\Kyc;

use App\Models\Participant;

class KycVerificationResult
{
    public function __construct(
        public bool $success,
        public string $verificationId,
        public string $status, // 'pending', 'success', 'failed'
        public ?array $responseData = null,
        public ?string $failureReason = null,
    ) {}
}
