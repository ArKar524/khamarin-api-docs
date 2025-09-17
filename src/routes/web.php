<?php

use Illuminate\Support\Facades\Route;
use Khamarin\ApiDocs\Livewire\ApiDocIndex;

Route::get('/api-docs', ApiDocIndex::class)->name('api-docs');
