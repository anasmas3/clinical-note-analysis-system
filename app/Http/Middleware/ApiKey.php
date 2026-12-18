<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the X-API-Key header of the simulated FHIR API against api_clients (SDD 7.5, FR-40).
 * Unknown or inactive keys get 401, and every call is written to the audit log.
 */
class ApiKey
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-API-Key');
        $client = $key === '' ? null : ApiClient::findActiveByKey($key);

        if (! $client) {
            $this->audit->log('api_denied', null, null);

            return response()->json([
                'resourceType' => 'OperationOutcome',
                'issue' => [['severity' => 'error', 'code' => 'security', 'diagnostics' => 'Send a valid API key in the X-API-Key header.']],
            ], 401, ['Content-Type' => 'application/fhir+json']);
        }

        $client->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_client', $client);

        $response = $next($request);
        $this->audit->log($request->isMethod('GET') ? 'api_read' : 'api_import', $client, null);

        return $response;
    }
}
