<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TopDawgAuthMiddleware
{
    /**
     * Handle an incoming request from TopDawg.
     *
     * This middleware validates the TopDawg API key from the Authorization header
     * and identifies the tenant to process the request in their database context.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Extract API key from Authorization header
        $authHeader = $request->header('Authorization');

        if (!$authHeader) {
            return response()->json([
                'success' => false,
                'error' => 'Missing Authorization header',
                'message' => 'Please provide API key in Authorization header as "Bearer <API_KEY>"'
            ], 401);
        }

        // Extract Bearer token
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid Authorization format',
                'message' => 'Authorization header must be in format: "Bearer <API_KEY>"'
            ], 401);
        }

        $apiKey = substr($authHeader, 7); // Remove "Bearer " prefix

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'error' => 'Empty API key',
                'message' => 'API key cannot be empty'
            ], 401);
        }

        // Look up tenant by TopDawg API key in main database
        try {
            $tenant = DB::connection('mysql')->table('tenants')
                ->where('topdawg_api_key', $apiKey)
                ->first();

            if (!$tenant) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invalid API key',
                    'message' => 'The provided API key is not valid'
                ], 401);
            }

            // Check if TopDawg integration is enabled for this tenant
            if (!$tenant->topdawg_enabled) {
                return response()->json([
                    'success' => false,
                    'error' => 'Integration disabled',
                    'message' => 'TopDawg integration is not enabled for this account'
                ], 403);
            }

            // Attach tenant information to the request
            $request->attributes->set('_tenant', $tenant);
            $request->attributes->set('_tenant_id', $tenant->id);
            $request->attributes->set('_tenant_code', $tenant->code);
            $request->attributes->set('_tenant_db', $tenant->db_name);

            // Set tenant database connection for this request
            if ($tenant->db_name) {
                config(['database.connections.tenant' => [
                    'driver' => $tenant->db_driver ?? 'mysql',
                    'host' => $tenant->db_host ?? env('DB_HOST'),
                    'port' => $tenant->db_port ?? env('DB_PORT'),
                    'database' => $tenant->db_name,
                    'username' => $tenant->db_username ?? env('DB_USERNAME'),
                    'password' => $tenant->db_password ?? env('DB_PASSWORD'),
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'strict' => true,
                    'engine' => null,
                ]]);
            }

            return $next($request);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Authentication failed',
                'message' => 'An error occurred during authentication',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
