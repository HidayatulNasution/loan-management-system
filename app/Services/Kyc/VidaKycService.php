<?php

namespace App\Services\Kyc;

use App\Models\Participant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VidaKycService implements KycServiceInterface
{
    private string $apiKey;
    private string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('services.kyc.vida.api_key');
        $this->apiUrl = config('services.kyc.vida.api_url');
    }

    public function verifyIdentity(Participant $participant): KycVerificationResult
    {
        try {
            $requestData = [
                'identity_number' => $participant->identification,
                'full_name' => $participant->full_name,
                'date_of_birth' => $participant->dob->format('Y-m-d'),
                'address' => [
                    'street' => $participant->address,
                    'city' => $participant->city,
                    'province' => $participant->province,
                    'postal_code' => $participant->zipcode,
                ],
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl . '/kyc/verify', $requestData);

            if (!$response->successful()) {
                Log::error('VIDA KYC API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return new KycVerificationResult(
                    success: false,
                    verificationId: 'VIDA-ERROR-' . time(),
                    status: 'failed',
                    failureReason: 'API request failed: ' . $response->status(),
                );
            }

            $data = $response->json();

            return new KycVerificationResult(
                success: $data['verification_status'] === 'approved',
                verificationId: $data['transaction_id'] ?? 'VIDA-' . time(),
                status: $data['verification_status'] === 'approved' ? 'success' : 'failed',
                responseData: $data,
                failureReason: $data['verification_status'] !== 'approved' ? ($data['reason'] ?? 'Verification failed') : null,
            );
        } catch (\Exception $e) {
            Log::error('VIDA KYC Exception', [
                'message' => $e->getMessage(),
                'participant_id' => $participant->id,
            ]);

            return new KycVerificationResult(
                success: false,
                verificationId: 'VIDA-EXCEPTION-' . time(),
                status: 'failed',
                failureReason: 'Exception: ' . $e->getMessage(),
            );
        }
    }

    public function checkStatus(string $verificationId): KycVerificationResult
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->get($this->apiUrl . '/kyc/transaction/' . $verificationId);

            if (!$response->successful()) {
                return new KycVerificationResult(
                    success: false,
                    verificationId: $verificationId,
                    status: 'failed',
                    failureReason: 'Status check failed: ' . $response->status(),
                );
            }

            $data = $response->json();

            return new KycVerificationResult(
                success: true,
                verificationId: $verificationId,
                status: $data['verification_status'] ?? 'pending',
                responseData: $data,
            );
        } catch (\Exception $e) {
            return new KycVerificationResult(
                success: false,
                verificationId: $verificationId,
                status: 'failed',
                failureReason: 'Exception: ' . $e->getMessage(),
            );
        }
    }
}
