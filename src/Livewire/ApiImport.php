<?php

namespace Khamarin\ApiDocs\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Khamarin\ApiDocs\Models\ApiProvider;
use Khamarin\ApiDocs\Models\ApiListRegister;
use Khamarin\ApiDocs\Models\ApiParameter;
use Illuminate\Support\Facades\DB;

class ApiImport extends Component
{
    use WithFileUploads;

    public $apiDocument;

    public function rules()
    {
        return [
            'apiDocument' => 'required|file|mimes:json,yaml,yml|max:10240', // 10MB Max
        ];
    }

    public function import()
    {
        $this->validate();

        $content = file_get_contents($this->apiDocument->getRealPath());
        $data = json_decode($content, true);

        $isPostman = isset($data['info']['schema']) && str_contains($data['info']['schema'], 'getpostman.com');

        if ($isPostman) {
            $this->importPostmanCollection($data);
        } else {
            $this->importOpenApi($data);
        }

        session()->flash('message', 'API document imported successfully.');

        // Reset the file input
        $this->apiDocument = null;
    }

    private function importPostmanCollection($data)
    {
        DB::transaction(function () use ($data) {
            $baseUrl = '';
            if (isset($data['item'][0]['request']['url'])) {
                $urlParts = $data['item'][0]['request']['url'];
                if (is_array($urlParts)) {
                    $baseUrl = ($urlParts['protocol'] ?? 'http') . '://' . implode('.', $urlParts['host']);
                } else {
                    $parsedUrl = parse_url($urlParts);
                    $baseUrl = ($parsedUrl['scheme'] ?? 'http') . '://' . ($parsedUrl['host'] ?? '');
                }
            }

            $provider = ApiProvider::create([
                'name' => $data['info']['name'],
                'base_url' => $baseUrl,
                'version' => $data['info']['version'] ?? 'N/A',
            ]);

            foreach ($data['item'] as $item) {
                $this->processPostmanItem($item, $provider->id);
            }
        });
    }

    private function processPostmanItem($item, $providerId)
    {
        if (isset($item['item'])) { // It's a folder
            foreach ($item['item'] as $childItem) {
                $this->processPostmanItem($childItem, $providerId);
            }
        } else { // It's a request
            if (!isset($item['request']) || !isset($item['request']['url'])) {
                return; // Skip item if it's not a valid request with a URL
            }

            $request = $item['request'];
            $urlData = $request['url'];
            $endpoint = is_array($urlData) ? '/' . implode('/', $urlData['path']) : parse_url($urlData, PHP_URL_PATH);

            $apiList = ApiListRegister::create([
                'api_provider_id' => $providerId,
                'endpoint_url' => $endpoint,
                'http_method' => $request['method'],
                'description' => $item['name'] . (isset($request['description']) ? "\n" . (is_array($request['description']) ? $request['description']['content'] : $request['description']) : ''),
                'body_data' => isset($request['body']) ? json_encode($request['body']) : null,
                'response_example' => isset($item['response'][0]) ? json_encode($item['response'][0]['body']) : null,
            ]);

            if (isset($urlData['query'])) {
                foreach ($urlData['query'] as $param) {
                    ApiParameter::create([
                        'api_list_register_id' => $apiList->id,
                        'name' => $param['key'],
                        'in' => 'query',
                        'type' => 'string', // Postman doesn't strongly type query params
                        'required' => true, // Cannot determine from Postman file, assuming true
                        'example' => $param['value'] ?? null,
                        'description' => $param['description'] ?? null,
                    ]);
                }
            }
        }
    }

    private function importOpenApi($data)
    {
        DB::transaction(function () use ($data) {
            $provider = ApiProvider::create([
                'name' => $data['info']['title'],
                'base_url' => $data['servers'][0]['url'],
                'version' => $data['info']['version'],
            ]);

            foreach ($data['paths'] as $endpoint => $path) {
                foreach ($path as $method => $details) {
                    $apiList = ApiListRegister::create([
                        'api_provider_id' => $provider->id,
                        'endpoint_url' => $endpoint,
                        'http_method' => strtoupper($method),
                        'description' => $details['summary'] ?? $details['description'] ?? null,
                        'body_data' => isset($details['requestBody']) ? json_encode($details['requestBody']) : null,
                        'response_example' => isset($details['responses']) ? json_encode($details['responses']) : null,
                    ]);

                    if (isset($details['parameters'])) {
                        foreach ($details['parameters'] as $param) {
                            ApiParameter::create([
                                'api_list_register_id' => $apiList->id,
                                'name' => $param['name'],
                                'in' => $param['in'],
                                'type' => $param['schema']['type'] ?? null,
                                'required' => $param['required'] ?? false,
                                'example' => $param['example'] ?? null,
                                'description' => $param['description'] ?? null,
                            ]);
                        }
                    }
                }
            }
        });
    }

    public function render()
    {
        return view('api-docs::livewire.api-import');
    }
}
