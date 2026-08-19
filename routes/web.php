<?php

use App\Livewire\GatewayImporter;
use Illuminate\Support\Facades\Route;

Route::get('/', GatewayImporter::class)->name('gatewayimporter');
