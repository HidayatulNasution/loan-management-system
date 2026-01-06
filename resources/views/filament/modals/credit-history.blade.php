<div class="space-y-4">
    <div class="text-sm text-gray-600 dark:text-gray-400">
        Credit Score History for <strong>{{ $participant->full_name }}</strong>
    </div>

    @if($participant->creditScores->count() > 0)
        <div class="space-y-3">
            @foreach($participant->creditScores as $creditScore)
                <div class="p-4 rounded-lg border @if($creditScore->status === 'completed') border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-950 @elseif($creditScore->status === 'failed') border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-950 @else border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900 @endif">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                @if($creditScore->status === 'completed')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium @if($creditScore->rating === 'A') bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100 @elseif($creditScore->rating === 'B') bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100 @elseif($creditScore->rating === 'C') bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100 @else bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100 @endif">
                                        {{ $creditScore->rating }} - {{ $creditScore->rating_label }}
                                    </span>
                                    <span class="text-lg font-bold">{{ $creditScore->score }}</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                        {{ ucfirst($creditScore->status) }}
                                    </span>
                                @endif
                            </div>
                            
                            <div class="text-sm space-y-1">
                                <div>
                                    <span class="font-medium">Request ID:</span>
                                    <span class="text-gray-600 dark:text-gray-400">{{ $creditScore->request_id }}</span>
                                </div>
                                
                                @if($creditScore->status === 'completed' && $creditScore->score_breakdown)
                                    <div class="mt-3">
                                        <span class="font-medium text-xs">Score Breakdown:</span>
                                        <div class="grid grid-cols-2 gap-2 mt-2">
                                            @foreach($creditScore->score_breakdown as $factor => $value)
                                                <div class="flex justify-between text-xs">
                                                    <span class="text-gray-600 dark:text-gray-400">{{ ucwords(str_replace('_', ' ', $factor)) }}:</span>
                                                    <span class="font-medium">{{ $value }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                
                                @if($creditScore->failure_reason)
                                    <div class="text-red-600 dark:text-red-400">
                                        <span class="font-medium">Reason:</span>
                                        {{ $creditScore->failure_reason }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $creditScore->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-8 text-gray-500 dark:text-gray-400">
            No credit score history available
        </div>
    @endif
</div>
