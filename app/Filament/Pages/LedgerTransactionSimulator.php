<?php

namespace App\Filament\Pages;

use App\Models\GlAccount;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Services\LedgerService;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class LedgerTransactionSimulator extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?string $navigationLabel = 'Ledger Simulator';
    protected static ?string $navigationGroup = 'Accounting';
    protected static string $view = 'filament.pages.ledger-transaction-simulator';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'entry_date' => now(),
            'entries' => [
                ['type' => 'debit'],
                ['type' => 'credit'],
            ],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Textarea::make('description')
                    ->required()
                    ->label('Transaction Description')
                    ->placeholder('e.g., Loan disbursement to John Doe')
                    ->columnSpanFull(),

                DatePicker::make('entry_date')
                    ->required()
                    ->label('Transaction Date')
                    ->default(now()),

                Select::make('loan_id')
                    ->label('Link to Loan (Optional)')
                    ->options(Loan::all()->pluck('loan_number', 'id'))
                    ->searchable()
                    ->nullable(),

                Repeater::make('entries')
                    ->label('Journal Entries')
                    ->schema([
                        Select::make('gl_account_id')
                            ->label('GL Account')
                            ->options(GlAccount::where('is_active', true)
                                ->get()
                                ->mapWithKeys(fn($account) => [
                                    $account->id => "{$account->code} - {$account->name} ({$account->type})"
                                ]))
                            ->required()
                            ->searchable(),

                        Select::make('type')
                            ->options([
                                'debit' => 'Debit',
                                'credit' => 'Credit',
                            ])
                            ->required(),

                        TextInput::make('amount')
                            ->label('Amount ($)')
                            ->numeric()
                            ->required()
                            ->prefix('$')
                            ->step(0.01)
                            ->minValue(0.01),
                    ])
                    ->columns(3)
                    ->minItems(2)
                    ->addActionLabel('Add Entry')
                    ->columnSpanFull()
                    ->live()
                    ->afterStateUpdated(function ($state, $set) {
                        $this->validateBalance($state);
                    }),
            ])
            ->statePath('data');
    }

    protected function validateBalance($entries)
    {
        if (empty($entries)) {
            return;
        }

        $totalDebits = collect($entries)
            ->where('type', 'debit')
            ->sum('amount');

        $totalCredits = collect($entries)
            ->where('type', 'credit')
            ->sum('amount');

        $this->data['total_debits'] = $totalDebits;
        $this->data['total_credits'] = $totalCredits;
        $this->data['is_balanced'] = abs($totalDebits - $totalCredits) < 0.01;
    }

    public function submit()
    {
        $data = $this->form->getState();

        // Validate balance
        $totalDebits = collect($data['entries'])
            ->where('type', 'debit')
            ->sum('amount');

        $totalCredits = collect($data['entries'])
            ->where('type', 'credit')
            ->sum('amount');

        if (abs($totalDebits - $totalCredits) >= 0.01) {
            Notification::make()
                ->title('Transaction Not Balanced')
                ->body("Debits: \${$totalDebits}, Credits: \${$totalCredits}")
                ->danger()
                ->send();
            return;
        }

        try {
            // Convert amounts to cents
            $entries = collect($data['entries'])->map(function ($entry) {
                return [
                    'gl_account_id' => $entry['gl_account_id'],
                    'type' => $entry['type'],
                    'amount' => (int)($entry['amount'] * 100), // Convert to cents
                ];
            })->toArray();

            $ledgerService = new LedgerService();
            $ledgerService->recordTransaction(
                entries: $entries,
                description: $data['description'],
                date: Carbon::parse($data['entry_date']),
                transactionModel: null,
                loanId: $data['loan_id'] ?? null
            );

            Notification::make()
                ->title('Transaction Posted Successfully')
                ->body("Total: \${$totalDebits}")
                ->success()
                ->send();

            // Reset form
            $this->form->fill([
                'entry_date' => now(),
                'entries' => [
                    ['type' => 'debit'],
                    ['type' => 'credit'],
                ],
            ]);

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error Posting Transaction')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                LedgerEntry::query()
                    ->where('organization_id', auth()->user()->organization_id)
                    ->latest('created_at')
                    ->limit(20)
            )
            ->columns([
                TextColumn::make('batch_id')
                    ->label('Batch')
                    ->limit(8)
                    ->searchable(),
                TextColumn::make('entry_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('glAccount.name')
                    ->label('Account')
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'debit' => 'success',
                        'credit' => 'warning',
                    }),
                TextColumn::make('amount_in_dollars')
                    ->label('Amount')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(30)
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
