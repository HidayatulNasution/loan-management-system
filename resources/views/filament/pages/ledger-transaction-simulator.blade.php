<div>
    <x-filament-panels::page>
        <div class="space-y-6">
            {{-- Transaction Form --}}
            <x-filament::section>
                <x-slot name="heading">
                    Create Journal Entry
                </x-slot>
                <x-slot name="description">
                    Simulate a double-entry bookkeeping transaction. Total debits must equal total credits.
                </x-slot>

                <form wire:submit="submit">
                    {{ $this->form }}

                    {{-- Balance Summary --}}
                    @if(isset($data['total_debits']) || isset($data['total_credits']))
                        <div class="mt-4 p-4 rounded-lg {{ ($data['is_balanced'] ?? false) ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20' }}">
                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <div>
                                    <span class="font-semibold">Total Debits:</span>
                                    <span class="ml-2">${{ number_format($data['total_debits'] ?? 0, 2) }}</span>
                                </div>
                                <div>
                                    <span class="font-semibold">Total Credits:</span>
                                    <span class="ml-2">${{ number_format($data['total_credits'] ?? 0, 2) }}</span>
                                </div>
                                <div>
                                    <span class="font-semibold">Status:</span>
                                    <span class="ml-2 {{ ($data['is_balanced'] ?? false) ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ ($data['is_balanced'] ?? false) ? '✓ Balanced' : '✗ Not Balanced' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="mt-6">
                        <x-filament::button type="submit" size="lg">
                            Post Transaction
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>

            {{-- Recent Transactions Table --}}
            <x-filament::section>
                <x-slot name="heading">
                    Recent Transactions
                </x-slot>
                <x-slot name="description">
                    Last 20 ledger entries posted
                </x-slot>

                {{ $this->table }}
            </x-filament::section>
        </div>
    </x-filament-panels::page>
</div>
