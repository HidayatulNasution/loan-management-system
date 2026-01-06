<?php

namespace App\Filament\Resources\ParticipantResource\Pages;

use App\Filament\Resources\ParticipantResource;
use App\Services\ParticipantKycService;
use App\Services\CreditScoringService;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;

class ViewParticipant extends ViewRecord
{
    protected static string $resource = ParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            
            Actions\Action::make('verify_kyc')
                ->label('Verify KYC')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    try {
                        $kycService = app(ParticipantKycService::class);
                        $verification = $kycService->verifyKyc($this->record);
                        
                        if ($verification->status === 'success') {
                            Notification::make()
                                ->success()
                                ->title('KYC Verification Successful')
                                ->body("Identity verified for {$this->record->full_name}")
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('KYC Verification Failed')
                                ->body($verification->failure_reason ?? 'Verification failed')
                                ->send();
                        }
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title('Error')
                            ->body($e->getMessage())
                            ->send();
                    }
                })
                ->visible(fn () => $this->record->kyc_status !== 'verified'),
            
            Actions\Action::make('request_credit_score')
                ->label('Request Credit Score')
                ->icon('heroicon-o-chart-bar')
                ->color('info')
                ->requiresConfirmation()
                ->action(function () {
                    try {
                        $creditService = app(CreditScoringService::class);
                        $creditScore = $creditService->requestCreditScore($this->record);
                        
                        if ($creditScore->status === 'completed') {
                            Notification::make()
                                ->success()
                                ->title('Credit Score Completed')
                                ->body("Score: {$creditScore->score} ({$creditScore->rating})")
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('Credit Scoring Failed')
                                ->body($creditScore->failure_reason ?? 'Scoring failed')
                                ->send();
                        }
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title('Error')
                            ->body($e->getMessage())
                            ->send();
                    }
                })
                ->visible(fn () => $this->record->kyc_status === 'verified'),
        ];
    }
}
