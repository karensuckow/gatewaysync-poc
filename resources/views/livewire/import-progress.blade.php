@php
    use App\Enums\ImportBatchStatus;
@endphp

<div class="p-6 bg-white rounded-xl shadow-sm border border-gray-100 max-w-xl mx-auto font-sans">    
    
    @if(in_array($importBatch->status, [ImportBatchStatus::PENDING, ImportBatchStatus::PREPARING, ImportBatchStatus::PROCESSING]))
        <div wire:poll.1s="updateProgress"></div>
    @endif

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-lg font-medium text-gray-800">File Upload</h3>
        
        <span class="text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider
            @if($importBatch->status === ImportBatchStatus::COMPLETED) bg-green-50 text-green-600
            @elseif($importBatch->status === ImportBatchStatus::COMPLETED_ERROR) bg-yellow-50 text-yellow-600
            @elseif($importBatch->status === ImportBatchStatus::FAILED || $importBatch->status === ImportBatchStatus::CANCELLED) bg-red-50 text-red-600
            @elseif($importBatch->status === ImportBatchStatus::PREPARING) bg-indigo-50 text-indigo-600
            @else bg-gray-50 text-gray-600 @endif"
        >
            {{ $importBatch->status->label() }}
        </span>
    </div>

    <div class="space-y-5">
        <!-- 1. Preparing file -->
        <div class="space-y-2 {{ in_array($importBatch->status, [ImportBatchStatus::PROCESSING, ImportBatchStatus::COMPLETED, ImportBatchStatus::COMPLETED_ERROR]) ? 'opacity-50' : '' }}">
            <div class="flex justify-between text-sm font-medium">
                <span class="flex items-center gap-2 {{ $importBatch->status === ImportBatchStatus::PREPARING ? 'text-indigo-700' : 'text-gray-500' }}">
                    @if($importBatch->status === ImportBatchStatus::PREPARING)
                        <svg class="animate-spin h-3.5 w-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Reading and preparing the file...
                    @elseif($importBatch->status === ImportBatchStatus::PENDING)
                        Queued, waiting for worker...
                    @else
                        <span class="text-green-600 font-bold">✓</span> File ready
                    @endif
                </span>
                <span class="{{ $importBatch->status === ImportBatchStatus::PREPARING ? 'text-indigo-700' : 'text-gray-500' }}">{{ $prepProgress }}%</span>
            </div>
            
            <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                <div class="bg-indigo-400 h-1.5 rounded-full transition-all duration-500 ease-out" 
                     style="width: {{ $prepProgress }}%"></div>
            </div>
        </div>

        <!-- 2. Insert on database -->
        <div class="space-y-2 {{ in_array($importBatch->status, [ImportBatchStatus::PENDING, ImportBatchStatus::PREPARING]) ? 'opacity-40 grayscale' : '' }}">
            <div class="flex justify-between text-sm font-medium">
                <span class="flex items-center gap-2 {{ $importBatch->status === ImportBatchStatus::PROCESSING ? 'text-slate-800' : 'text-gray-500' }}">
                    @if($importBatch->status === ImportBatchStatus::PROCESSING)
                        <svg class="animate-spin h-3.5 w-3.5 text-slate-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Processing transactions...
                    @elseif(in_array($importBatch->status, [ImportBatchStatus::COMPLETED, ImportBatchStatus::COMPLETED_ERROR]))
                        <span class="text-green-600 font-bold">✓</span> Import finished
                    @else
                        Waiting...
                    @endif
                </span>
                <span class="text-slate-800">{{ $progress }}%</span>
            </div>
            
            <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                <div class="bg-slate-800 h-1.5 rounded-full transition-all duration-500 ease-out" 
                     style="width: {{ $progress }}%"></div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="mt-6 pt-4 border-t border-gray-50">
        <div class="flex justify-between text-sm text-gray-500">
            <span>Expected rows:</span>
            <span class="font-medium text-gray-800">{{ number_format($importBatch->total_rows) }}</span>
        </div>
        
        @if (in_array($importBatch->status, [ImportBatchStatus::COMPLETED, ImportBatchStatus::COMPLETED_ERROR]))
            <div class="flex justify-between text-sm text-gray-500 mt-2">
                <span class="text-emerald-600">Successful rows: <strong class="font-medium">{{ number_format($importBatch->successful_rows) }}</strong></span>
                <span class="{{ $importBatch->failed_rows > 0 ? 'text-red-500' : 'text-gray-400' }}">
                    Failed rows: <strong class="font-medium">{{ number_format($importBatch->failed_rows) }}</strong>
                </span>
            </div>
            <div class="flex justify-between text-sm text-gray-500 mt-2">
                <span>
                    Total time: {{ $totalTime }}
                </span>
            </div>
        @endif
    </div>

    <!-- actions -->
    @if(in_array($importBatch->status, [ImportBatchStatus::PENDING, ImportBatchStatus::PREPARING, ImportBatchStatus::PROCESSING]))
        <div class="mt-5 flex justify-end">
            <button 
                wire:click="cancelImport"
                wire:confirm="Are you sure you want to cancel this import? The rows that have already been processed will be kept."
                class="text-xs font-medium text-red-400 hover:text-red-600 transition-colors"
            >
                Stop Import
            </button>
        </div>
    @endif
</div>