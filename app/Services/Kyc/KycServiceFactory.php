<?php

namespace App\Services\Kyc;

class KycServiceFactory
{
    /**
     * Create KYC service instance based on configuration
     *
     * @return KycServiceInterface
     * @throws \Exception
     */
    public static function make(): KycServiceInterface
    {
        $mode = config('services.kyc.mode', 'mock');
        $provider = config('services.kyc.provider', 'fazpass');

        // Mock mode always returns mock service
        if ($mode === 'mock') {
            return new MockKycService();
        }

        // Sandbox or production mode - use configured provider
        return match($provider) {
            'fazpass' => new FazpassKycService(),
            'vida' => new VidaKycService(),
            default => throw new \Exception("Unknown KYC provider: {$provider}"),
        };
    }

    /**
     * Create backup KYC service
     *
     * @return KycServiceInterface|null
     */
    public static function makeBackup(): ?KycServiceInterface
    {
        $mode = config('services.kyc.mode', 'mock');
        $backupProvider = config('services.kyc.backup_provider');

        if ($mode === 'mock' || !$backupProvider) {
            return null;
        }

        return match($backupProvider) {
            'fazpass' => new FazpassKycService(),
            'vida' => new VidaKycService(),
            default => null,
        };
    }
}
