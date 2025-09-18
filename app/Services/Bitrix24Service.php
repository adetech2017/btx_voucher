<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Bitrix24Service
{
    protected string $domain;
    protected string $accessToken;

    public function __construct(string $domain, string $accessToken)
    {
        $this->domain = $domain;
        $this->accessToken = $accessToken;
    }

    public function makeRequest(string $method, array $params = []): array
    {
        // For testing purposes, return mock data
        // if ($this->domain === 'localhost.bitrix24.com') {
        //     return $this->getMockData($method, $params);
        // }

        $url = "https://{$this->domain}/rest/{$method}";

        $response = Http::post($url, array_merge($params, [
            'auth' => $this->accessToken
        ]));

        if (!$response->successful()) {
            Log::error('Bitrix24 API request failed', [
                'method' => $method,
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            throw new \Exception("API request failed: {$response->status()}");
        }

        $data = $response->json();

        if (isset($data['error'])) {
            Log::error('Bitrix24 API error', [
                'method' => $method,
                'error' => $data['error']
            ]);

            throw new \Exception("API error: {$data['error']}");
        }

        return $data['result'] ?? [];
    }

    // CRM Methods
    public function getCrmLeads(array $filter = [], int $start = 0): array
    {
        return $this->makeRequest('crm.lead.list', [
            'filter' => $filter,
            'start' => $start
        ]);
    }

    public function getCrmDeals(array $filter = [], int $start = 0): array
    {
        return $this->makeRequest('crm.deal.list', [
            'filter' => $filter,
            'start' => $start
        ]);
    }

    public function createCrmLead(array $fields): array
    {
        return $this->makeRequest('crm.lead.add', [
            'fields' => $fields
        ]);
    }

    public function updateCrmLead(int $id, array $fields): array
    {
        return $this->makeRequest('crm.lead.update', [
            'id' => $id,
            'fields' => $fields
        ]);
    }

    // User Methods
    public function getCurrentUser(): array
    {
        // For testing purposes, return mock user data
        if ($this->domain === 'localhost.bitrix24.com') {
            return [
                'ID' => '2',
                'NAME' => 'Test',
                'LAST_NAME' => 'Employee',
                'EMAIL' => 'test.employee@company.com',
                'UF_DEPARTMENT' => '1',
                'UF_HEAD' => '1'
            ];
        }

        return $this->makeRequest('user.current');
    }

    public function getUsers(array $filter = []): array
    {
        return $this->makeRequest('user.get', [
            'filter' => $filter
        ]);
    }

    // Task Methods
    public function getTasks(array $filter = [], int $start = 0): array
    {
        return $this->makeRequest('tasks.task.list', [
            'filter' => $filter,
            'start' => $start
        ]);
    }

    public function createTask(array $fields): array
    {
        return $this->makeRequest('tasks.task.add', [
            'fields' => $fields
        ]);
    }

    // Catalog Methods
    public function getCatalogProducts(int $catalogId, array $filter = []): array
    {
        return $this->makeRequest('catalog.product.list', [
            'catalogId' => $catalogId,
            'filter' => $filter
        ]);
    }

    // Application Methods
    public function getAppInfo(): array
    {
        return $this->makeRequest('app.info');
    }

    public function installEvent(string $event, string $handler): array
    {
        return $this->makeRequest('event.bind', [
            'event' => $event,
            'handler' => $handler
        ]);
    }

    public function uninstallEvent(string $event, string $handler): array
    {
        return $this->makeRequest('event.unbind', [
            'event' => $event,
            'handler' => $handler
        ]);
    }

    protected function getMockData(string $method, array $params): array
    {
        switch ($method) {
            case 'user.get':
                $filter = $params['filter'] ?? [];
                if (isset($filter['ID'])) {
                    if ($filter['ID'] === '1') {
                        return [[
                            'ID' => '1',
                            'NAME' => 'Test',
                            'LAST_NAME' => 'Manager',
                            'EMAIL' => 'test.manager@company.com',
                            'UF_DEPARTMENT' => '1',
                            'UF_HEAD' => null
                        ]];
                    } elseif ($filter['ID'] === '2') {
                        return [[
                            'ID' => '2',
                            'NAME' => 'Test',
                            'LAST_NAME' => 'Employee',
                            'EMAIL' => 'test.employee@company.com',
                            'UF_DEPARTMENT' => '1',
                            'UF_HEAD' => '1'
                        ]];
                    }
                }
                return [];

            case 'department.get':
                return [
                    ['ID' => '1', 'NAME' => 'Development', 'HEAD' => '1'],
                    ['ID' => '2', 'NAME' => 'Finance', 'HEAD' => '3']
                ];

            default:
                return [];
        }
    }
}