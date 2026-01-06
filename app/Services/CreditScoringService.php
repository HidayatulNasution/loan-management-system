<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\CreditScore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CreditScoringService
{
    private string $apiKey;
    private string $apiUrl;
    private string $mode;

    public function __construct()
    {
        $this->mode = config('services.credit_scoring.mode', 'mock');
        $this->apiKey = config('services.credit_scoring.bpsdata.api_key');
        $this->apiUrl = config('services.credit_scoring.bpsdata.api_url');
    }

    /**
     * Request credit score for participant
     *
     * @param Participant $participant
     * @return CreditScore
     */
    public function requestCreditScore(Participant $participant): CreditScore
    {
        if ($this->mode === 'mock') {
            return $this->mockCreditScore($participant);
        }

        return $this->realCreditScore($participant);
    }

    /**
     * Mock credit scoring (for development)
     */
    private function mockCreditScore(Participant $participant): CreditScore
    {
        // Simulate API delay
        usleep(rand(800000, 2500000)); // 0.8-2.5 seconds

        $requestId = 'MOCK-CS-' . Str::uuid();

        // Predictable Testing Logic based on Occupation:
        $score = match($participant->occupation) {
            'Sultan'      => rand(900, 1000), // Excellent (A)
            'Manager'     => rand(700, 790),  // Good (B)
            'Staff'       => rand(450, 550),  // Fair (C)
            'Unemployed'  => rand(250, 350),  // Poor (D)
            'Bankrupt'    => rand(50, 150),   // Very Poor (E)
            default       => rand(300, 850),  // Random fallback
        };

        $rating = $this->calculateRating($score);

        $scoreBreakdown = [
            'identity_verification' => $score > 500 ? rand(80, 100) : rand(20, 59),
            'payment_history'       => $score > 700 ? rand(85, 99) : rand(10, 40),
            'credit_utilization'    => $score > 800 ? rand(90, 99) : rand(5, 30),
            'credit_age'            => rand(40, 95),
            'credit_mix'            => rand(50, 90),
        ];


        $creditScore = CreditScore::create([
            'participant_id' => $participant->id,
            'request_id' => $requestId,
            'score' => $score,
            'rating' => $rating,
            'score_breakdown' => $scoreBreakdown,
            'request_data' => [
                'nik' => $participant->identification,
                'name' => $participant->full_name,
                'dob' => $participant->dob->format('Y-m-d'),
            ],
            'response_data' => [
                'provider' => 'mock',
                'request_id' => $requestId,
                'score' => $score,
                'rating' => $rating,
                'breakdown' => $scoreBreakdown,
                'generated_at' => now()->toIso8601String(),
            ],
            'status' => 'completed',
        ]);

        // Update participant
        $participant->update([
            'credit_score' => $score,
            'credit_rating' => $rating,
            'credit_score_status' => 'completed',
            'credit_score_updated_at' => now(),
        ]);

        return $creditScore;
    }

    /**
     * Real credit scoring via BPSData API
     */
    private function realCreditScore(Participant $participant): CreditScore
    {
        $requestId = 'BPS-' . Str::uuid();

        try {
            $requestData = [
                'nik' => $participant->identification,
                'full_name' => $participant->full_name,
                'date_of_birth' => $participant->dob->format('Y-m-d'),
                'occupation' => $participant->occupation,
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
            ])->post($this->apiUrl . '/credit-score', $requestData);

            if (!$response->successful()) {
                Log::error('BPSData Credit Scoring API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return $this->createFailedCreditScore($participant, $requestId, 'API request failed: ' . $response->status());
            }

            $data = $response->json();
            $score = $data['score'] ?? 0;
            $rating = $this->calculateRating($score);

            $creditScore = CreditScore::create([
                'participant_id' => $participant->id,
                'request_id' => $data['request_id'] ?? $requestId,
                'score' => $score,
                'rating' => $rating,
                'score_breakdown' => $data['breakdown'] ?? [],
                'request_data' => $requestData,
                'response_data' => $data,
                'status' => 'completed',
            ]);

            // Update participant
            $participant->update([
                'credit_score' => $score,
                'credit_rating' => $rating,
                'credit_score_status' => 'completed',
                'credit_score_updated_at' => now(),
            ]);

            return $creditScore;
        } catch (\Exception $e) {
            Log::error('BPSData Credit Scoring Exception', [
                'message' => $e->getMessage(),
                'participant_id' => $participant->id,
            ]);

            return $this->createFailedCreditScore($participant, $requestId, 'Exception: ' . $e->getMessage());
        }
    }

    /**
     * Create failed credit score record
     */
    private function createFailedCreditScore(Participant $participant, string $requestId, string $reason): CreditScore
    {
        $creditScore = CreditScore::create([
            'participant_id' => $participant->id,
            'request_id' => $requestId,
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);

        $participant->update([
            'credit_score_status' => 'failed',
        ]);

        return $creditScore;
    }

    /**
     * Calculate rating from numeric score
     * A: 800-1000 (Excellent)
     * B: 600-799 (Good)
     * C: 400-599 (Fair)
     * D: 200-399 (Poor)
     * E: 0-199 (Very Poor)
     */
    public function calculateRating(int $score): string
    {
        return match(true) {
            $score >= 800 => 'A',
            $score >= 600 => 'B',
            $score >= 400 => 'C',
            $score >= 200 => 'D',
            default => 'E',
        };
    }
}
