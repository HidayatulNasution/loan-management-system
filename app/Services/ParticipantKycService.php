<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\KycVerification;
use App\Services\Kyc\KycServiceFactory;
use Illuminate\Support\Facades\Log;

class ParticipantKycService
{
    /**
     * Verify participant KYC
     *
     * @param Participant $participant
     * @return KycVerification
     */
    public function verifyKyc(Participant $participant): KycVerification
    {
        try {
            $kycService = KycServiceFactory::make();
            $result = $kycService->verifyIdentity($participant);

            // Store verification record
            $verification = KycVerification::create([
                'participant_id' => $participant->id,
                'provider' => config('services.kyc.provider', 'mock'),
                'verification_id' => $result->verificationId,
                'status' => $result->status,
                'request_data' => [
                    'nik' => $participant->identification,
                    'name' => $participant->full_name,
                    'dob' => $participant->dob->format('Y-m-d'),
                ],
                'response_data' => $result->responseData,
                'failure_reason' => $result->failureReason,
                'verified_at' => $result->status === 'success' ? now() : null,
            ]);

            // Update participant KYC status
            if ($result->status === 'success') {
                $participant->update([
                    'kyc_status' => 'verified',
                    'kyc_verified_at' => now(),
                    'kyc_provider' => config('services.kyc.provider', 'mock'),
                ]);
            } else {
                $participant->update([
                    'kyc_status' => 'failed',
                ]);
            }

            return $verification;
        } catch (\Exception $e) {
            Log::error('KYC Verification Failed', [
                'participant_id' => $participant->id,
                'error' => $e->getMessage(),
            ]);

            // Try backup provider if available
            return $this->tryBackupProvider($participant, $e->getMessage());
        }
    }

    /**
     * Try backup KYC provider
     */
    private function tryBackupProvider(Participant $participant, string $primaryError): KycVerification
    {
        try {
            $backupService = KycServiceFactory::makeBackup();
            
            if (!$backupService) {
                // No backup available, create failed record
                return $this->createFailedVerification($participant, $primaryError);
            }

            $result = $backupService->verifyIdentity($participant);

            $verification = KycVerification::create([
                'participant_id' => $participant->id,
                'provider' => config('services.kyc.backup_provider'),
                'verification_id' => $result->verificationId,
                'status' => $result->status,
                'request_data' => [
                    'nik' => $participant->identification,
                    'name' => $participant->full_name,
                    'dob' => $participant->dob->format('Y-m-d'),
                    'note' => 'Backup provider used after primary failure',
                ],
                'response_data' => $result->responseData,
                'failure_reason' => $result->failureReason,
                'verified_at' => $result->status === 'success' ? now() : null,
            ]);

            if ($result->status === 'success') {
                $participant->update([
                    'kyc_status' => 'verified',
                    'kyc_verified_at' => now(),
                    'kyc_provider' => config('services.kyc.backup_provider'),
                ]);
            } else {
                $participant->update([
                    'kyc_status' => 'failed',
                ]);
            }

            return $verification;
        } catch (\Exception $e) {
            return $this->createFailedVerification($participant, "Primary: {$primaryError}. Backup: {$e->getMessage()}");
        }
    }

    /**
     * Create failed verification record
     */
    private function createFailedVerification(Participant $participant, string $reason): KycVerification
    {
        $verification = KycVerification::create([
            'participant_id' => $participant->id,
            'provider' => config('services.kyc.provider', 'unknown'),
            'verification_id' => 'FAILED-' . time(),
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);

        $participant->update([
            'kyc_status' => 'failed',
        ]);

        return $verification;
    }
}
