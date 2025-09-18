<?php

namespace App\Http\Controllers\Bitrix24;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OAuthController extends Controller
{
    public function authorize(Request $request): JsonResponse
    {
        try {
            $domain = $request->input('domain');
            $clientId = config('bitrix24.client_id');
            $redirectUri = route('bitrix24.oauth.callback');

            $authUrl = "https://{$domain}/oauth/authorize/?" . http_build_query([
                'response_type' => 'code',
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'scope' => 'crm,catalog,lists,task,user,sonet_group',
            ]);

            return response()->json([
                'auth_url' => $authUrl
            ]);

        } catch (\Exception $e) {
            Log::error('OAuth authorization failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'error' => 'Authorization failed'
            ], 500);
        }
    }

    public function callback(Request $request): JsonResponse
    {
        try {
            $code = $request->input('code');
            $domain = $request->input('domain');
            $state = $request->input('state');

            if (!$code) {
                return response()->json(['error' => 'Authorization code not provided'], 400);
            }

            $tokenData = $this->exchangeCodeForToken($code, $domain);

            // Store tokens securely
            Log::info('OAuth callback successful', [
                'domain' => $domain,
                'access_token_received' => !empty($tokenData['access_token'])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Authorization successful'
            ]);

        } catch (\Exception $e) {
            Log::error('OAuth callback failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'error' => 'Authorization callback failed'
            ], 500);
        }
    }

    private function exchangeCodeForToken(string $code, string $domain): array
    {
        $response = Http::post("https://{$domain}/oauth/token/", [
            'grant_type' => 'authorization_code',
            'client_id' => config('bitrix24.client_id'),
            'client_secret' => config('bitrix24.client_secret'),
            'code' => $code,
            'redirect_uri' => route('bitrix24.oauth.callback'),
        ]);

        if (!$response->successful()) {
            throw new \Exception('Failed to exchange code for token');
        }

        return $response->json();
    }

    public function refreshToken(Request $request): JsonResponse
    {
        try {
            $refreshToken = $request->input('refresh_token');
            $domain = $request->input('domain');

            $response = Http::post("https://{$domain}/oauth/token/", [
                'grant_type' => 'refresh_token',
                'client_id' => config('bitrix24.client_id'),
                'client_secret' => config('bitrix24.client_secret'),
                'refresh_token' => $refreshToken,
            ]);

            if (!$response->successful()) {
                return response()->json(['error' => 'Token refresh failed'], 400);
            }

            $tokenData = $response->json();

            return response()->json([
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'],
                'expires_in' => $tokenData['expires_in']
            ]);

        } catch (\Exception $e) {
            Log::error('Token refresh failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'error' => 'Token refresh failed'
            ], 500);
        }
    }
}