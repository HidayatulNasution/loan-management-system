<div class="space-y-4">
    <div class="text-sm text-gray-600 dark:text-gray-400">
        KYC Verification History for <strong>{{ $participant->full_name }}</strong>
    </div>

    @if($participant->kycVerifications->count() > 0)
        <div class="space-y-3">
            @foreach($participant->kycVerifications as $verification)
                <div class="p-4 rounded-lg border @if($verification->status === 'success') border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-950 @elseif($verification->status === 'failed') border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-950 @else border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900 @endif">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium @if($verification->status === 'success') bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100 @elseif($verification->status === 'failed') bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100 @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 @endif">
                                    {{ ucfirst($verification->status) }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $verification->provider_name }}
                                </span>
                            </div>
                            
                            <div class="text-sm space-y-1">
                                <div>
                                    <span class="font-medium">Verification ID:</span>
                                    <span class="text-gray-600 dark:text-gray-400">{{ $verification->verification_id }}</span>
                                </div>
                                
                                @if($verification->verified_at)
                                    <div>
                                        <span class="font-medium">Verified At:</span>
                                        <span class="text-gray-600 dark:text-gray-400">{{ $verification->verified_at->format('d M Y, H:i') }}</span>
                                    </div>
                                @endif
                                
                                @if($verification->failure_reason)
                                    <div class="text-red-600 dark:text-red-400">
                                        <span class="font-medium">Reason:</span>
                                        {{ $verification->failure_reason }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $verification->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-8 text-gray-500 dark:text-gray-400">
            No KYC verification history available
        </div>
    @endif
</div>
