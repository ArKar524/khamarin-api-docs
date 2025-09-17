<?php

namespace Khamarin\ApiDocs\Livewire;

use Khamarin\ApiDocs\Models\ApiProvider;
use Livewire\Component;

class ApiDocIndex extends Component
{
    public $providers;

    public function mount()
    {
        $this->providers = ApiProvider::all();
    }

    public function render()
    {
        return view('api-docs::livewire.api-doc-index');
    }

    public function deleteProvider(ApiProvider $provider)
    {
        $provider->delete();
        $this->providers = ApiProvider::all();
    }
}
