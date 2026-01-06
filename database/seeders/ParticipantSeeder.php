<?php

namespace Database\Seeders;

use App\Models\Participant;
use App\Models\Borrower;
use Illuminate\Database\Seeder;

class ParticipantSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Get first user's organization and branch for testing
        $user = \App\Models\User::first();
        
        if (!$user) {
            $this->command->warn('No users found. Please create a user first.');
            return;
        }

        $organizationId = $user->organization_id;
        $branchId = $user->branch_id;

        // Scenario 1: New participant - No KYC, no credit score
        Participant::create([
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'gender' => 'Male',
            'dob' => '1990-05-15',
            'occupation' => 'Software Engineer',
            'identification' => '3201234567890001',
            'mobile' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'address' => 'Jl. Sudirman No. 123',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'zipcode' => '12190',
            'organization_id' => $organizationId,
            'branch_id' => $branchId,
        ]);

        // Scenario 2: KYC verified participant
        Participant::create([
            'first_name' => 'Siti',
            'last_name' => 'Nurhaliza',
            'gender' => 'Female',
            'dob' => '1985-03-20',
            'occupation' => 'Teacher',
            'identification' => '3201234567890002',
            'mobile' => '081234567891',
            'email' => 'siti.nurhaliza@example.com',
            'address' => 'Jl. Thamrin No. 456',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'zipcode' => '40111',
            'kyc_status' => 'verified',
            'kyc_verified_at' => now()->subDays(5),
            'kyc_provider' => 'fazpass',
            'organization_id' => $organizationId,
            'branch_id' => $branchId,
        ]);

        // Scenario 3: Fully assessed participant (KYC + Credit Score)
        Participant::create([
            'first_name' => 'Ahmad',
            'last_name' => 'Wijaya',
            'gender' => 'Male',
            'dob' => '1988-07-10',
            'occupation' => 'Business Owner',
            'identification' => '3201234567890003',
            'mobile' => '081234567892',
            'email' => 'ahmad.wijaya@example.com',
            'address' => 'Jl. Asia Afrika No. 789',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'zipcode' => '60271',
            'kyc_status' => 'verified',
            'kyc_verified_at' => now()->subDays(10),
            'kyc_provider' => 'fazpass',
            'credit_score' => 850,
            'credit_rating' => 'A',
            'credit_score_status' => 'completed',
            'credit_score_updated_at' => now()->subDays(8),
            'organization_id' => $organizationId,
            'branch_id' => $branchId,
        ]);

        // Scenario 4: Failed KYC (Identity Not Found / Fake NIK)
        Participant::create([
            'first_name' => 'Fake',
            'last_name' => 'User (Fake NIK)',
            'gender' => 'Male',
            'dob' => '1995-11-25',
            'occupation' => 'Unknown',
            'identification' => '9901234567890001', // Trigger ID_NOT_FOUND
            'mobile' => '081234567893',
            'address' => 'Fake St. 99',
            'city' => 'Semarang',
            'province' => 'Jawa Tengah',
            'organization_id' => $organizationId,
            'branch_id' => $branchId,
        ]);

        // Scenario 4.1: Failed KYC (Biometric Mismatch)
        Participant::create([
            'first_name' => 'Stranger',
            'last_name' => 'Mismatch',
            'gender' => 'Female',
            'dob' => '1992-01-01',
            'occupation' => 'Actor',
            'identification' => '8801234567890002', // Trigger BIOMETRIC_MISMATCH
            'mobile' => '081234567894',
            'address' => 'Stuntman Row 88',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'organization_id' => $organizationId,
            'branch_id' => $branchId,
        ]);

        // Scenario 5: Participants with different occupations to test all Credit Rating Tiers
        $scoringTiers = [
            ['first' => 'Raja', 'last' => 'Sultan', 'job' => 'Sultan', 'nik' => '3201234567891001', 'desc' => 'Excellent (A)'],
            ['first' => 'Budi', 'last' => 'Manager', 'job' => 'Manager', 'nik' => '3201234567891002', 'desc' => 'Good (B)'],
            ['first' => 'Siti', 'last' => 'Staff', 'job' => 'Staff', 'nik' => '3201234567891003', 'desc' => 'Fair (C)'],
            ['first' => 'Andi', 'last' => 'Unemployed', 'job' => 'Unemployed', 'nik' => '3201234567891004', 'desc' => 'Poor (D)'],
            ['first' => 'Doni', 'last' => 'Bankrupt', 'job' => 'Bankrupt', 'nik' => '3201234567891005', 'desc' => 'Very Poor (E)'],
        ];

        foreach ($scoringTiers as $data) {
            Participant::create([
                'first_name' => $data['first'],
                'last_name' => $data['last'] . ' (' . $data['desc'] . ')',
                'gender' => 'Male',
                'dob' => '1985-01-01',
                'occupation' => $data['job'],
                'identification' => $data['nik'],
                'mobile' => '0899' . rand(100000, 999999),
                'email' => strtolower($data['first']) . '@test.com',
                'address' => 'Test Area',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'kyc_status' => 'pending', // To be verified manually in tests
                'organization_id' => $organizationId,
                'branch_id' => $branchId,
            ]);
        }


        // Scenario 6: Linked to borrower (if borrowers exist)
        $borrower = Borrower::first();
        if ($borrower) {
            Participant::create([
                'first_name' => $borrower->first_name,
                'last_name' => $borrower->last_name,
                'gender' => $borrower->gender,
                'dob' => $borrower->dob,
                'occupation' => $borrower->occupation,
                'identification' => $borrower->identification,
                'mobile' => $borrower->mobile,
                'email' => $borrower->email,
                'address' => $borrower->address,
                'city' => $borrower->city,
                'province' => $borrower->province,
                'zipcode' => $borrower->zipcode,
                'kyc_status' => 'verified',
                'kyc_verified_at' => now()->subDays(20),
                'kyc_provider' => 'fazpass',
                'credit_score' => 780,
                'credit_rating' => 'B',
                'credit_score_status' => 'completed',
                'credit_score_updated_at' => now()->subDays(18),
                'borrower_id' => $borrower->id,
                'organization_id' => $organizationId,
                'branch_id' => $branchId,
            ]);
        }

        $this->command->info('Participant test data seeded successfully!');
    }
}
