<?php

namespace App\Services\Kyc;

use App\Models\Participant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FazpassKycService implements KycServiceInterface
{
    private string $apiKey;
    private string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('services.kyc.fazpass.api_key');
        $this->apiUrl = config('services.kyc.fazpass.api_url');
    }

    public function verifyIdentity(Participant $participant): KycVerificationResult
    {
        try {
            $requestData = [
                'nik' => $participant->identification,
                'name' => $participant->full_name,
                'dob' => $participant->dob->format('Y-m-d'),
                'address' => $participant->address,
                'city' => $participant->city,
                'province' => $participant->province,
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl . '/kyc/verify', $requestData);

            if (!$response->successful()) {
                Log::error('Fazpass KYC API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return new KycVerificationResult(
                    success: false,
                    verificationId: 'FAZPASS-ERROR-' . time(),
                    status: 'failed',
                    failureReason: 'API request failed: ' . $response->status(),
                );
            }

            $data = $response->json();

            return new KycVerificationResult(
                success: $data['status'] === 'verified',
                verificationId: $data['verification_id'] ?? 'FAZPASS-' . time(),
                status: $data['status'] === 'verified' ? 'success' : 'failed',
                responseData: $data,
                failureReason: $data['status'] !== 'verified' ? ($data['message'] ?? 'Verification failed') : null,
            );
        } catch (\Exception $e) {
            Log::error('Fazpass KYC Exception', [
                'message' => $e->getMessage(),
                'participant_id' => $participant->id,
            ]);

            return new KycVerificationResult(
                success: false,
                verificationId: 'FAZPASS-EXCEPTION-' . time(),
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
            ])->get($this->apiUrl . '/kyc/status/' . $verificationId);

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
                status: $data['status'] ?? 'pending',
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
