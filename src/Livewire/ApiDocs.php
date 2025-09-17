<?php

namespace Khamarin\ApiDocs\Livewire;

use Khamarin\ApiDocs\Models\ApiProvider;
use Khamarin\ApiDocs\Services\ApiScanner;
use Illuminate\Support\Facades\Request;
use Livewire\Component;

class ApiDocs extends Component
{
    public  $provider;
    public $exportable = false;

    public function mount($provider,Request $request,ApiScanner $apiScanner)
    {
        if($provider === 'live') {
            $this->provider = $apiScanner->scan();
            $this->exportable = true;
        }else{
            $this->provider = ApiProvider::with('apiListRegisters.parameters')->findOrFail($provider);
            $this->exportable = false;
        }

    }

    public function render()
    {
        return view('api-docs::livewire.api-docs', [
            'providers' => [$this->provider]
        ]);
    }


    public function exportApiDocs(Request $request, ApiScanner $apiScanner)
    {
        $scannedData = $apiScanner->scan();

        $openApiSpec = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => $scannedData['name'],
                'version' => $scannedData['version'],
                'description' => 'This is a dynamically generated OpenAPI specification for the local project API.',
            ],
            'servers' => [
                [
                    'url' => $scannedData['base_url'],
                    'description' => 'Local Development Server',
                ],
            ],
            'paths' => [],
        ];

        foreach ($scannedData['api_list_registers'] as $api) {
            $path = $api['endpoint_url'];
            $method = strtolower($api['http_method']);

            if (!isset($openApiSpec['paths'][$path])) {
                $openApiSpec['paths'][$path] = [];
            }

            $operation = [
                'summary' => $api['description'],
                'operationId' => $method . str_replace(['/', '{', '}'], ['', '', ''], $path),
                'tags' => [$this->getTagName($path)],
                'parameters' => [],
                'responses' => [],
            ];

            // Parameters
            if (!empty($api['parameters'])) {
                foreach ($api['parameters'] as $param) {
                    $operation['parameters'][] = [
                        'name' => $param['name'],
                        'in' => $param['in'],
                        'required' => $param['required'],
                        'description' => $param['description'],
                        'schema' => [
                            'type' => $param['type'],
                        ],
                    ];
                }
            }

            // Request Body
            if ($api['body_data']) {
                $bodyData = json_decode($api['body_data'], true);
                if ($bodyData && isset($bodyData['properties'])) {
                    $operation['requestBody'] = [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => $bodyData,
                            ],
                        ],
                    ];
                }
            }

            // Responses
            $responseExample = $api['response_example'] ? json_decode($api['response_example'], true) : null;
            $operation['responses']['200'] = [
                'description' => 'Successful operation',
            ];

            if ($responseExample) {
                $operation['responses']['200']['content'] = [
                    'application/json' => [
                        'example' => $responseExample,
                    ],
                ];
            }

            $openApiSpec['paths'][$path][$method] = $operation;
        }
        $projectName = config('app.name', 'laravel');
        $projectName = str_replace('/', '-', $projectName); // sanitize for filename

        return response()->streamDownload(function () use ($openApiSpec) {
            echo json_encode($openApiSpec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        },
        "{$projectName}.json",
          [
            'Content-Type' => 'application/json',
        ]);
    }

    private function getTagName($path)
    {
        $parts = explode('/', trim($path, '/'));
        return ucfirst($parts[1] ?? 'default');
    }
}
