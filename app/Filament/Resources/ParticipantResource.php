<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ParticipantResource\Pages;
use App\Models\Participant;
use App\Services\ParticipantKycService;
use App\Services\CreditScoringService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;

class ParticipantResource extends Resource
{
    protected static ?string $model = Participant::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    
    protected static ?string $navigationGroup = 'Customers';

    protected static ?string $navigationLabel = 'Participants';

    protected static ?int $navigationSort = 1; // Position above Borrowers

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Personal Information')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('first_name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('last_name')
                                    ->required()
                                    ->maxLength(255),
                            ]),
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('gender')
                                    ->required()
                                    ->options([
                                        'Male' => 'Male',
                                        'Female' => 'Female',
                                    ]),
                                Forms\Components\DatePicker::make('dob')
                                    ->label('Date of Birth')
                                    ->required()
                                    ->maxDate(now()->subYears(18))
                                    ->displayFormat('d/m/Y'),
                                Forms\Components\TextInput::make('occupation')
                                    ->maxLength(255),
                            ]),
                        Forms\Components\TextInput::make('identification')
                            ->label('NIK / KTP')
                            ->required()
                            ->maxLength(16)
                            ->minLength(16)
                            ->numeric()
                            ->helperText('16-digit National ID number'),
                    ]),

                Forms\Components\Section::make('Contact Information')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('mobile')
                                    ->required()
                                    ->tel()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->maxLength(255),
                            ]),
                        Forms\Components\Textarea::make('address')
                            ->required()
                            ->rows(3),
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('city')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('province')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('zipcode')
                                    ->maxLength(10),
                            ]),
                    ]),

                Forms\Components\Section::make('Status Information')
                    ->schema([
                        Forms\Components\Placeholder::make('kyc_status')
                            ->label('KYC Status')
                            ->content(fn (?Participant $record) => $record ? ucfirst($record->kyc_status) : 'Pending'),
                        Forms\Components\Placeholder::make('credit_score')
                            ->label('Credit Score')
                            ->content(fn (?Participant $record) => $record && $record->credit_score 
                                ? "{$record->credit_score} ({$record->credit_rating})" 
                                : 'Not assessed'),
                    ])
                    ->hidden(fn (?Participant $record) => $record === null),

                Forms\Components\Section::make('Borrower Link')
                    ->schema([
                        Forms\Components\Select::make('borrower_id')
                            ->relationship('borrower', 'first_name')
                            ->searchable()
                            ->preload()
                            ->helperText('Optional: Link to existing borrower'),
                    ])
                    ->hidden(fn (?Participant $record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('participant_number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('identification')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mobile')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('kyc_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'expired' => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                Tables\Columns\TextColumn::make('credit_score')
                    ->label('Score')
                    ->sortable()
                    ->toggleable()
                    ->formatStateUsing(fn (?int $state, Participant $record) => 
                        $state ? "{$state} ({$record->credit_rating})" : '-'
                    )
                    ->badge()
                    ->color(fn (?int $state, Participant $record): string => 
                        $record->credit_rating ? match($record->credit_rating) {
                            'A' => 'success',
                            'B' => 'info',
                            'C' => 'warning',
                            'D' => 'danger',
                            'E' => 'danger',
                            default => 'gray',
                        } : 'gray'
                    ),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('kyc_status')
                    ->options([
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'failed' => 'Failed',
                        'expired' => 'Expired',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('credit_rating')
                    ->options([
                        'A' => 'A - Excellent',
                        'B' => 'B - Good',
                        'C' => 'C - Fair',
                        'D' => 'D - Poor',
                        'E' => 'E - Very Poor',
                    ])
                    ->multiple(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    
                    Tables\Actions\Action::make('verify_kyc')
                        ->label('Verify KYC')
                        ->icon('heroicon-o-shield-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Verify KYC')
                        ->modalDescription(fn (Participant $record) => "Verify identity for {$record->full_name}?")
                        ->action(function (Participant $record) {
                            try {
                                $kycService = app(ParticipantKycService::class);
                                $verification = $kycService->verifyKyc($record);
                                
                                if ($verification->status === 'success') {
                                    Notification::make()
                                        ->success()
                                        ->title('KYC Verification Successful')
                                        ->body("Identity verified for {$record->full_name}")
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
                        ->visible(fn (Participant $record) => $record->kyc_status !== 'verified'),
                    
                    Tables\Actions\Action::make('request_credit_score')
                        ->label('Request Credit Score')
                        ->icon('heroicon-o-chart-bar')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Request Credit Score')
                        ->modalDescription(fn (Participant $record) => "Request credit score for {$record->full_name}?")
                        ->action(function (Participant $record) {
                            try {
                                $creditService = app(CreditScoringService::class);
                                $creditScore = $creditService->requestCreditScore($record);
                                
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
                        ->visible(fn (Participant $record) => $record->kyc_status === 'verified'),
                    
                    Tables\Actions\Action::make('view_kyc_history')
                        ->label('KYC History')
                        ->icon('heroicon-o-clock')
                        ->modalContent(fn (Participant $record) => view('filament.modals.kyc-history', ['participant' => $record]))
                        ->modalWidth('3xl')
                        ->slideOver(),
                    
                    Tables\Actions\Action::make('view_credit_history')
                        ->label('Credit History')
                        ->icon('heroicon-o-document-chart-bar')
                        ->modalContent(fn (Participant $record) => view('filament.modals.credit-history', ['participant' => $record]))
                        ->modalWidth('3xl')
                        ->slideOver(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_verify_kyc')
                        ->label('Verify KYC')
                        ->icon('heroicon-o-shield-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $kycService = app(ParticipantKycService::class);
                            $successCount = 0;
                            $failCount = 0;
                            
                            foreach ($records as $record) {
                                try {
                                    $verification = $kycService->verifyKyc($record);
                                    if ($verification->status === 'success') {
                                        $successCount++;
                                    } else {
                                        $failCount++;
                                    }
                                } catch (\Exception $e) {
                                    $failCount++;
                                }
                            }
                            
                            Notification::make()
                                ->success()
                                ->title('Bulk KYC Verification Complete')
                                ->body("Success: {$successCount}, Failed: {$failCount}")
                                ->send();
                        }),
                    
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Personal Information')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('participant_number'),
                                Infolists\Components\TextEntry::make('full_name'),
                            ]),
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('gender'),
                                Infolists\Components\TextEntry::make('dob')
                                    ->label('Date of Birth')
                                    ->date(),
                                Infolists\Components\TextEntry::make('occupation')
                                    ->default('Not specified'),
                            ]),
                        Infolists\Components\TextEntry::make('identification')
                            ->label('NIK / KTP'),
                    ]),

                Infolists\Components\Section::make('Contact Information')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('mobile'),
                                Infolists\Components\TextEntry::make('email')
                                    ->default('Not provided'),
                            ]),
                        Infolists\Components\TextEntry::make('address'),
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('city'),
                                Infolists\Components\TextEntry::make('province'),
                                Infolists\Components\TextEntry::make('zipcode')
                                    ->default('-'),
                            ]),
                    ]),

                Infolists\Components\Section::make('Verification Status')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('kyc_status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'verified' => 'success',
                                        'pending' => 'warning',
                                        'failed' => 'danger',
                                        'expired' => 'gray',
                                    }),
                                Infolists\Components\TextEntry::make('kyc_verified_at')
                                    ->dateTime()
                                    ->default('Not verified'),
                            ]),
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('credit_score')
                                    ->default('Not assessed'),
                                Infolists\Components\TextEntry::make('credit_rating')
                                    ->badge()
                                    ->color(fn (?string $state): string => match($state) {
                                        'A' => 'success',
                                        'B' => 'info',
                                        'C' => 'warning',
                                        'D' => 'danger',
                                        'E' => 'danger',
                                        default => 'gray',
                                    })
                                    ->default('Not assessed'),
                            ]),
                    ]),

                Infolists\Components\Section::make('Linked Borrower')
                    ->schema([
                        Infolists\Components\TextEntry::make('borrower.full_name')
                            ->label('Borrower Name')
                            ->default('Not linked'),
                    ])
                    ->visible(fn (Participant $record) => $record->borrower_id !== null),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListParticipants::route('/'),
            'create' => Pages\CreateParticipant::route('/create'),
            'view' => Pages\ViewParticipant::route('/{record}'),
            'edit' => Pages\EditParticipant::route('/{record}/edit'),
        ];
    }
}
