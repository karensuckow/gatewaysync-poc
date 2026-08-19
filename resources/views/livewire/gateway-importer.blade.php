<div class="max-w-2xl mx-auto p-6 bg-white rounded-xl shadow-sm border border-gray-100 font-sans">
    
    @if(!$importId)
        
        <h2 class="text-xl font-semibold text-gray-800 mb-6">Gateway Importing</h2>

        <!-- 1. Wrap the form with Alpine (x-data) and map Livewire upload events -->
        <form 
            wire:submit="import" 
            class="space-y-6"
            x-data="{ isUploading: false, progress: 0, uploadError: false }"
            x-on:livewire-upload-start="isUploading = true, uploadError = false"
            x-on:livewire-upload-finish="isUploading = false"
            x-on:livewire-upload-error="isUploading = false, uploadError = true"
            x-on:livewire-upload-progress="progress = $event.detail.progress"
        >
            
            <div>
                <label for="gateway" class="block text-sm font-medium text-gray-700 mb-1">
                    Select the Gateway
                </label>
                <select 
                    id="gateway" 
                    wire:model="gateway" 
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 text-sm"
                >
                    <option value="">Select an option</option>
                    @foreach ($gateways as $gateway)
                        <option value="{{ $gateway }}">{{ $gateway->label() }}</option>
                    @endforeach
                </select>
                @error('gateway') 
                    <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> 
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    CSV File
                </label>
                
                <div class="border-2 border-dashed border-gray-200 rounded-lg p-8 text-center hover:border-slate-400 transition-colors bg-gray-50">
                    <input type="file" wire:model="file" id="csvFile" class="hidden" accept=".csv,.txt" />
                    
                    <label for="csvFile" class="cursor-pointer flex flex-col items-center">
                        <svg class="w-10 h-10 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        
                        <span class="text-sm font-medium text-slate-700">
                            @if($file)
                                <span class="text-slate-900 font-bold">{{ $file->getClientOriginalName() }}</span>
                            @else
                                Click to select or drop the CSV File
                            @endif
                        </span>
                    </label>
                </div>

                <!-- 2. The upload progress bar connected to Alpine -->
                <div x-show="isUploading" class="mt-4" style="display: none;" x-transition>
                    <div class="flex justify-between text-xs font-medium text-gray-500 mb-1">
                        <span>Uploading file to server...</span>
                        <span x-text="progress + '%'"></span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-slate-500 h-1.5 rounded-full transition-all duration-150 ease-out" 
                             x-bind:style="'width: ' + progress + '%'"></div>
                    </div>
                </div>

                @error('file') 
                    <div class="mt-2 p-3 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs rounded">
                        {{ $message }}
                    </div>
                @enderror
                <div x-show="uploadError" class="mt-2 text-sm text-red-600" style="display: none;">
                    The file could not be uploaded. It might be too large.
                </div>
            </div>


            <div class="flex justify-end pt-2">
                <button 
                    type="submit" 
                    x-bind:disabled="isUploading"
                    class="px-6 py-2.5 bg-slate-800 text-white text-sm font-medium rounded-lg hover:bg-slate-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                    wire:loading.attr="disabled"
                >

                    <svg wire:loading wire:target="import" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    
                    <span wire:loading.remove wire:target="import">Process Import</span>
                    <span wire:loading wire:target="import">Validating and preparing...</span>
                </button>
            </div>
        </form>

    @else
        
        <livewire:import-progress :importId="$importId" />

        <div class="mt-8 text-center border-t border-gray-100 pt-6">
            <button 
                wire:click="$set('importId', null)" 
                class="text-sm font-medium text-slate-500 hover:text-slate-800 transition-colors"
            >
                &larr; Start a new import
            </button>
        </div>

    @endif

</div>