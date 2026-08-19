<?php

namespace App\Livewire;

use InvalidArgumentException;
use Throwable;
use App\Enums\GatewayType;
use App\Services\Gateways\GatewayFactory;
use App\Services\Imports\ImportDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

#[Layout('layouts.app')]
class GatewayImporter extends Component
{
    use WithFileUploads;

    public string $gateway;
    public TemporaryUploadedFile|UploadedFile|null $file = null;
    public int $importId;

    protected function rules(): array
    {
        return [
            'gateway' => ['required', new Enum(GatewayType::class)], 
            'file'    => ['required', 'file', 'mimes:csv,txt', 'max:51200'],
        ];
    }

    public function import(GatewayFactory $factory, ImportDispatcher $dispatcher): void
    {
        $this->validate();

        try {
            $gatewayEnum = GatewayType::from($this->gateway);
            $strategy = $factory->make($gatewayEnum);

            $filePath = $this->file->store('imports', 'local');
            $originalFileName = $this->file->getClientOriginalName();

            $absolutePath = Storage::disk('local')->path($filePath);

            $importBatch = $dispatcher->dispatch($absolutePath, $originalFileName, $strategy);

            $this->importId = $importBatch->id;

            $this->reset(['file']);
        } catch (InvalidArgumentException $e) {
            $this->addError('file', $e->getMessage());
        } catch (Throwable $e) {
            $this->addError('file', 'An error happened on preparing import: ' . $e->getMessage());
        }

    }

    public function render()
    {
        return view('livewire.gateway-importer', [
            'gateways' => GatewayType::cases() 
        ]);
    }
}