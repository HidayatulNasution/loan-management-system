<?php

namespace App\Services\Kyc;

use App\Models\Participant;

interface KycServiceInterface
{
    /**
     * Verify participant identity
     *
     * @param Participant $participant
     * @return KycVerificationResult
     */
    public function verifyIdentity(Participant $participant): KycVerificationResult;

    /**
     * Check verification status
     *
     * @param string $verificationId
     * @return KycVerificationResult
     */
    public function checkStatus(string $verificationId): KycVerificationResult;
}
