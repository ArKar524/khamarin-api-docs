<?php

namespace Khamarin\ApiDocs\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionMethod;
use Illuminate\Foundation\Http\FormRequest;
use ReflectionNamedType;

class ApiScanner
{
    protected $request;
    private $apiIdCounter = 1;
    private $paramIdCounter = 1;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function scan()
    {
        $scannedProvider = [
            'id' => 'local-api',
            'name' => 'Local API',
            'version' => '1.0.0',
            'base_url' => $this->request->getSchemeAndHttpHost(),
            'api_list_registers' => [],
        ];

        $routes = Route::getRoutes();
        $apiRoutes = [];


        foreach ($routes as $route) {
            if (in_array('api', $route->middleware())) {
                $uri = $route->uri();
                $methods = array_diff($route->methods(), ['HEAD', 'OPTIONS']);

                foreach ($methods as $method) {
                    $action = $route->getAction();
                    $apiId = $this->apiIdCounter++;
                    
                    $controllerInfo = ['parameters' => [], 'body_data' => null, 'response_data' => null];
                    if (isset($action['controller'])) {
                        $controllerInfo = $this->extractInfoFromController($action, $apiId);
                    }

                    $apiData = [
                        'id' => $apiId,
                        'api_provider_id' => $scannedProvider['id'],
                        'http_method' => strtoupper($method),
                        'endpoint_url' => '/' . $uri,
                        'description' => $this->getRouteDescription($action),
                        'body_data' => $controllerInfo['body_data'] ? json_encode($controllerInfo['body_data']) : null,
                        'response_example' => $controllerInfo['response_data'] ? json_encode($controllerInfo['response_data']) : null,
                        'is_active' => true,
                        'is_deprecated' => false,
                        'created_at' => now()->toDateTimeString(),
                        'updated_at' => now()->toDateTimeString(),
                        'parameters' => array_merge(
                            $this->extractParamsFromRoute($route, $apiId),
                            // $controllerInfo['parameters']
                        ),
                    ];
                    
                    $apiRoutes[] = $apiData;
                }
            }
        }
        
        $scannedProvider['api_list_registers'] = $apiRoutes;
        // dd($scannedProvider);
        return $scannedProvider;
    }

    private function getRouteDescription(array $action): string
    {
        if (isset($action['controller'])) {
            list($controller, $method) = explode('@', $action['controller']);
            if (class_exists($controller) && method_exists($controller, $method)) {
                $reflection = new ReflectionMethod($controller, $method);
                $docComment = $reflection->getDocComment();
                if ($docComment && preg_match('/^\s*\*\s*([^@\n]+)/m', $docComment, $matches)) {
                    return trim($matches[1]);
                }
            }
        }
        if (isset($action['as'])) {
            return ucfirst(str_replace(['.', '_'], ' ', $action['as']));
        }
        if (isset($action['uses']) && is_string($action['uses'])) {
            return "Endpoint for " . Str::after($action['uses'], '@');
        }
        return 'No description available.';
    }

    private function extractParamsFromRoute($route, $apiId): array
    {
        $parameters = [];
        preg_match_all('/\{([^\/\}]+)\}/', $route->uri(), $matches);
        
        foreach ($matches[1] as $key => $paramName) {
            $isOptional = Str::endsWith($paramName, '?');
            $name = rtrim($paramName, '?');
            
            $parameters[] = [
                'id' => $this->paramIdCounter++,
                'api_list_register_id' => $apiId,
                'name' => $name,
                'in' => 'path',
                'type' => 'string',
                'required' => !$isOptional,
                'example' => '',
                'description' => 'Parameter from URL path.',
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ];
        }
        return $parameters;
    }

    private function extractInfoFromController(array $action, $apiId): array
    {
        $info = ['parameters' => [], 'body_data' => null, 'response_data' => null];
        list($controller, $method) = explode('@', $action['controller']);

        if (!class_exists($controller) || !method_exists($controller, $method)) {
            return $info;
        }

        $reflection = new ReflectionMethod($controller, $method);
        $docComment = $reflection->getDocComment();

        // Extract @param from docblock for query and header params
        if ($docComment) {
            preg_match_all('/@param\s+((?:(string|int|integer|bool|boolean|float|double|array|mixed)\s+)?)\$([\w\d_]+)\s+(required\s+)?(?:in\s+(query|header)\s+)?(.*)/', $docComment, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $info['parameters'][] = [
                    'id' => $this->paramIdCounter++,
                    'api_list_register_id' => $apiId,
                    'name' => $match[3],
                    'in' => $match[5] ?? 'query', // Default to query if not specified
                    'type' => $match[2] ?: 'string',
                    'required' => !empty(trim($match[4])),
                    'example' => '',
                    'description' => trim($match[6]),
                    'created_at' => now()->toDateTimeString(),
                    'updated_at' => now()->toDateTimeString(),
                ];
            }
        }

        // Extract FormRequest for body schema
        foreach ($reflection->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if (is_subclass_of($typeName, FormRequest::class)) {
                    $info['body_data'] = $this->extractSchemaFromFormRequest(new $typeName());
                }
            }
        }

        // Extract @response from docblock
        if ($docComment && preg_match('/@response\s+({.*?})/s', $docComment, $matches)) {
            $responseJson = $matches[1];
            $bodyData = json_decode($responseJson, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $info['response_data'] = $bodyData;
            }
        }
        
        return $info;
    }

    private function extractSchemaFromFormRequest(FormRequest $formRequest): ?array
    {
        if (!method_exists($formRequest, 'rules')) {
            return null;
        }

        $rules = $formRequest->rules();
        $schema = [
            'type' => 'object',
            'properties' => [],
            'required' => [],
        ];

        foreach ($rules as $paramName => $rule) {
            $ruleset = is_string($rule) ? explode('|', $rule) : $rule;
            
            $schema['properties'][$paramName] = [
                'type' => $this->determineTypeFromRules($ruleset),
            ];

            if (in_array('required', $ruleset)) {
                $schema['required'][] = $paramName;
            }
        }

        return !empty($schema['properties']) ? $schema : null;
    }

    private function determineTypeFromRules(array $ruleset): string
    {
        if (in_array('integer', $ruleset)) return 'integer';
        if (in_array('numeric', $ruleset)) return 'number';
        if (in_array('boolean', $ruleset)) return 'boolean';
        if (in_array('array', $ruleset)) return 'array';
        if (in_array('file', $ruleset) || in_array('image', $ruleset)) return 'file';
        return 'string'; // Default
    }

    // public function getRouteByRequest(Request $request)
    // {
    //     $routes = Route::getRoutes();
    //     $matchedRoute = null;

    //     foreach ($routes as $route) {
    //         if ($route->uri() === trim($request->path, '/') && in_array(strtoupper($request->method), $route->methods())) {
    //             $matchedRoute = $route;
    //             break;
    //         }
    //     }

    //     return $matchedRoute;
    // }
}
