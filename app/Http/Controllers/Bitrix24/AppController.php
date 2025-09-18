<?php

namespace App\Http\Controllers\Bitrix24;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class AppController extends Controller
{
    public function install(Request $request): JsonResponse
    {
        try {
            $domain = $request->input('DOMAIN');
            $authToken = $request->input('AUTH_ID');
            $refreshToken = $request->input('REFRESH_ID');
            $applicationToken = $request->input('APP_SID');

            // Store installation data
            $installData = [
                'domain' => $domain,
                'auth_token' => $authToken,
                'refresh_token' => $refreshToken,
                'application_token' => $applicationToken,
                'installed_at' => now(),
            ];

            // Save to database or storage
            Log::info('Bitrix24 app installed', $installData);

            return response()->json([
                'success' => true,
                'message' => 'Application installed successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Bitrix24 installation failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Installation failed'
            ], 500);
        }
    }

    public function uninstall(Request $request): JsonResponse
    {
        try {
            $domain = $request->input('DOMAIN');

            Log::info('Bitrix24 app uninstalled', ['domain' => $domain]);

            return response()->json([
                'success' => true,
                'message' => 'Application uninstalled successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Bitrix24 uninstallation failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Uninstallation failed'
            ], 500);
        }
    }

    public function placement(Request $request): JsonResponse
    {
        try {
            $placement = $request->input('PLACEMENT');
            $domain = $request->input('DOMAIN');

            $placementUrl = $this->getPlacementUrl($placement, $request);

            return response()->json([
                'success' => true,
                'placement_url' => $placementUrl
            ]);

        } catch (\Exception $e) {
            Log::error('Bitrix24 placement failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Placement failed'
            ], 500);
        }
    }

    private function getPlacementUrl(string $placement, Request $request): string
    {
        $baseUrl = config('app.url');

        return match($placement) {
            'CRM_LEAD_LIST_TOOLBAR' => "{$baseUrl}/bitrix24/crm/lead/toolbar",
            'CRM_DEAL_LIST_TOOLBAR' => "{$baseUrl}/bitrix24/crm/deal/toolbar",
            'CALL_CARD' => "{$baseUrl}/bitrix24/call/card",
            default => "{$baseUrl}/bitrix24/default"
        };
    }
}