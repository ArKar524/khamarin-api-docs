<div class="py-12" x-data="apiDocsPage({ providers: {{ json_encode($providers) }} })">
    <div class="max-w-8xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold mb-6 text-gray-900 dark:text-gray-100">API Documentation</h1>
                    <button wire:click="exportApiDocs" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 flex items-center shadow">
                        Export
                    </button>
                </div>

                <div class="flex flex-col md:flex-row md:h-[calc(100vh-15rem)]">
                    <!-- Sidebar -->
                    <div class="w-full md:w-1/3 md:pr-8 overflow-y-auto scrollbar-hide mb-8 md:mb-0">
                        <template x-for="provider in providers" :key="provider.id">
                            <div class="mb-6">
                                <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200" x-text="provider.name + ' (' + provider.version + ')'"></h2>
                                <ul class="mt-2">
                                    <template x-for="api in provider.api_list_registers" :key="api.id">
                                        <li>
                                            <a @click.prevent="selectApi(api, provider.base_url)" href="#" 
                                               class="block p-2 rounded-md text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700"
                                               :class="{ 'bg-gray-200 dark:bg-gray-700': selectedApi && selectedApi.id === api.id }">
                                                <span class="text-sm font-bold w-16 text-center rounded px-2 py-1 inline-block"
                                                      :class="{
                                                          'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': api.http_method === 'GET',
                                                          'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300': api.http_method === 'POST',
                                                          'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300': api.http_method === 'PUT',
                                                          'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300': api.http_method === 'DELETE',
                                                          'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300': !['GET', 'POST', 'PUT', 'DELETE'].includes(api.http_method)
                                                      }"
                                                      x-text="api.http_method"></span>
                                                      
                                                <span class="ml-2 font-mono text-sm text-gray-800 dark:text-gray-200" x-text="api.endpoint_url"></span>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>

                    <!-- Content -->
                    <div class="w-full md:w-2/3 md:pl-8 md:border-l border-gray-200 dark:border-gray-700 overflow-y-auto scrollbar-hide" x-data="{ showCopyAlert: false }" @notify.window="showCopyAlert = true; setTimeout(() => showCopyAlert = false, 1500)"> 
                        <template x-if="selectedApi">
                            <div>
                                <div class="mb-6 p-6 rounded-xl shadow-lg" :class="{
                                    'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-900': selectedApi.http_method === 'GET',
                                    'bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-900': selectedApi.http_method === 'POST',
                                    'bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-900': selectedApi.http_method === 'PUT',
                                    'bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-900': selectedApi.http_method === 'DELETE',
                                }">
                                    <div class="flex items-center mb-2">
                                        <span class="text-lg font-bold" :class="{
                                            'text-green-800 dark:text-green-300': selectedApi.http_method === 'GET',
                                            'text-blue-800 dark:text-blue-300': selectedApi.http_method === 'POST',
                                            'text-yellow-800 dark:text-yellow-300': selectedApi.http_method === 'PUT',
                                            'text-red-800 dark:text-red-300': selectedApi.http_method === 'DELETE',
                                        }" x-text="selectedApi.http_method"></span>
                                        <span class="ml-4 font-mono text-lg text-gray-800 dark:text-gray-200">
                                            {{-- <span x-text="baseUrl" :title="baseUrl" class="cursor-pointer underline decoration-dotted"></span> --}}
                                            <span x-text="selectedApi.endpoint_url"></span>
                                        </span>
                                    </div>
                                    <p class="text-base text-gray-700 dark:text-gray-300 mt-1 mb-4" x-text="selectedApi.description"></p>
                                </div>

                                <form @submit.prevent="execute" class="scrollbar-hide mb-8">
                                    <template x-if="hasParams('path') || hasParams('query') || hasParams('header')">
                                        <div class="mb-4">
                                            <h4 class="font-bold text-md mb-2 text-gray-900 dark:text-gray-100">Parameters</h4>
                                            <div class="space-y-3 p-4 border rounded-lg dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                                <template x-for="param in selectedApi.parameters" :key="param.id">
                                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-center">
                                                        <div class="font-semibold text-sm text-gray-800 dark:text-gray-200 sm:col-span-1">
                                                            <span x-text="param.name"></span>
                                                            <span x-show="param.required" class="text-red-500">*</span>
                                                        </div>
                                                        <div class="col-span-1 sm:col-span-2">
                                                            <input type="text" x-model="form[param.name]" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 text-sm" :placeholder="param.type">
                                                        </div>
                                                        <div class="text-sm text-gray-500 dark:text-gray-400 sm:col-span-1">
                                                            <span class="font-mono bg-gray-100 dark:bg-gray-700 p-1 rounded-sm text-xs" x-text="param.in"></span>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="selectedApi.body_data">
                                        <div class="mb-4">
                                            <h4 class="font-bold text-md mb-2 text-gray-900 dark:text-gray-100">Request Body</h4>
                                            <template x-if="bodySchema.properties">
                                                <div class="space-y-3 p-4 border rounded-lg dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                                    <template x-for="key in Object.keys(bodySchema.properties)" :key="key">
                                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-center">
                                                            <div class="font-semibold text-sm text-gray-800 dark:text-gray-200 sm:col-span-1">
                                                                <span x-text="key"></span>
                                                                <span x-show="bodySchema.required && bodySchema.required.includes(key)" class="text-red-500">*</span>
                                                            </div>
                                                            <div class="col-span-1 sm:col-span-3">
                                                                <input type="text" x-model="bodyForm[key]" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 text-sm" :placeholder="bodySchema.properties[key].type">
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!bodySchema.properties">
                                                <textarea x-model="body" rows="8" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-gray-900 text-white font-mono text-sm"></textarea>
                                            </template>
                                        </div>
                                    </template>

                                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center shadow" :disabled="loading">
                                        <svg x-show="loading" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span x-text="loading ? 'Executing...' : 'Execute'"></span>
                                    </button>
                                </form>

                                <div x-show="loading" class="mt-4 text-gray-500 dark:text-gray-400">Loading...</div>

                                <template x-if="response">
                                    <div class="mt-3">
                                        <h4 class="font-bold text-md mb-2 text-gray-900 dark:text-gray-100">Response</h4>
                                        <div class="border rounded-lg dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex flex-col max-h-[40rem]">
                                            <div class="p-2 bg-gray-100 dark:bg-gray-700/50 border-b dark:border-gray-700 flex justify-between items-center flex-shrink-0">
                                                <div>
                                                    <span class="font-bold text-sm mr-2">Status:</span>
                                                    <span class="text-sm font-bold" :class="{
                                                        'text-green-600': response.status >= 200 && response.status < 300,
                                                        'text-red-600': response.status >= 400,
                                                        'text-yellow-600': response.status >= 300 && response.status < 400,
                                                    }" x-text="response.status"></span>
                                                </div>
                                                <div class="flex items-center">
                                                    <button
                                                        type="button"
                                                        class="ml-2 px-2 py-1 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded hover:bg-gray-300 dark:hover:bg-gray-600 text-xs flex items-center relative"
                                                        @click="navigator.clipboard.writeText(JSON.stringify(response.data, null, 2)); $dispatch('notify', { message: 'Copied!' })"
                                                    >
                                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                            <path d="M5 15V5a2 2 0 012-2h10"></path>
                                                        </svg>
                                                        <span x-show="!showCopyAlert">Copy</span>
                                                        <span x-show="showCopyAlert">Copied!</span>
                                                    </button>
                                                </div>
                                            </div>
                                            <pre class="bg-gray-900 text-white p-4 rounded-b-lg text-sm overflow-auto relative flex-grow">
                                                <code x-text="JSON.stringify(response.data, null, 2)"></code>
                                            </pre>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="!selectedApi">
                            <div class="text-center text-gray-500 dark:text-gray-400 h-full flex items-center justify-center">
                                <div class="p-8 rounded-xl bg-gray-50 dark:bg-gray-800 shadow-lg">
                                    <p class="text-lg">Select an API endpoint from the left to view its details.</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
