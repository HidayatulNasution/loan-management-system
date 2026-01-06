<?php

namespace App\Services\Kyc;

use App\Models\Participant;
use Illuminate\Support\Str;

class MockKycService implements KycServiceInterface
{
    public function verifyIdentity(Participant $participant): KycVerificationResult
    {
        // Simulate API delay
        usleep(rand(500000, 2000000)); // 0.5-2 seconds

        // Generate mock verification ID
        $verificationId = 'MOCK-KYC-' . Str::uuid();

        // Predictable Testing Logic based on NIK start digits:
        // 32... -> Success (Normal)
        // 99... -> Identity Not Found (Fake)
        // 88... -> Data Mismatch (Biometric fail)
        // Others -> Standard 16-digit check
        
        $nik = $participant->identification;
        $isValidNikFormat = preg_match('/^\d{16}$/', $nik);

        if (!$isValidNikFormat) {
            return new KycVerificationResult(
                success: false,
                verificationId: $verificationId,
                status: 'failed',
                responseData: ['provider' => 'mock'],
                failureReason: 'Invalid NIK format. Expected 16 digits.',
            );
        }

        if (str_starts_with($nik, '99')) {
            return new KycVerificationResult(
                success: false,
                verificationId: $verificationId,
                status: 'failed',
                responseData: [
                    'provider' => 'mock',
                    'error_code' => 'ID_NOT_FOUND',
                    'details' => 'The provided NIK does not exist in the national registry (Dukcapil).'
                ],
                failureReason: 'Identity Not Found (Fake NIK / Not Registered)',
            );
        }

        if (str_starts_with($nik, '88')) {
            return new KycVerificationResult(
                success: false,
                verificationId: $verificationId,
                status: 'failed',
                responseData: [
                    'provider' => 'mock',
                    'error_code' => 'BIOMETRIC_MISMATCH',
                    'details' => 'Data found but biometric or photo verification failed to match.'
                ],
                failureReason: 'Data Mismatch (Identity exists but biometric failed)',
            );
        }

        // Default Success Case for valid 16 digits (unless special triggers above)
        return new KycVerificationResult(
            success: true,
            verificationId: $verificationId,
            status: 'success',
            responseData: [
                'provider' => 'mock',
                'verification_id' => $verificationId,
                'confidence_score' => rand(85, 99),
                'match_details' => [
                    'name_match' => true,
                    'dob_match' => true,
                    'address_match' => true,
                ],
                'verified_at' => now()->toIso8601String(),
            ],
        );

    }

    public function checkStatus(string $verificationId): KycVerificationResult
    {
        // Mock status check - always return success for mock
        return new KycVerificationResult(
            success: true,
            verificationId: $verificationId,
            status: 'success',
            responseData: [
                'provider' => 'mock',
                'verification_id' => $verificationId,
                'status' => 'completed',
            ],
        );
    }
}
