<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FhirMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The simulated EHR integration (SDD 7.5 and screen 13, FR-40, FR-41): the FHIR REST API under /api/fhir,
 * and the Mock EHR page that shows what it sends and imports a sample bundle. Not connected to any
 * hospital system (SDD D7, NFR-29).
 */
class FhirController extends Controller
{
    private const FHIR_JSON = ['Content-Type' => 'application/fhir+json'];

    public function __construct(private FhirMapper $fhir, private AuditLogger $audit) {}

    // ------------------------------------------------------------- the API

    /** GET /api/fhir/Patient/{mrn} */
    public function patient(string $mrn): JsonResponse
    {
        $patient = Patient::where('mrn', $mrn)->first();

        return $patient ? $this->fhirJson($this->fhir->patient($patient)) : $this->outcome('not-found', "No patient with MRN $mrn.", 404);
    }

    /** GET /api/fhir/{Condition|MedicationStatement|Observation}?patient={mrn} */
    public function search(Request $request, string $type): JsonResponse
    {
        $mrn = (string) $request->query('patient');
        if ($mrn === '') {
            return $this->outcome('required', 'Add ?patient= with the patient\'s MRN.', 400);
        }
        $patient = Patient::where('mrn', $mrn)->first();

        return $patient ? $this->fhirJson($this->fhir->search($type, $patient)) : $this->outcome('not-found', "No patient with MRN $mrn.", 404);
    }

    /** POST /api/fhir/Bundle: notes made from the bundle are recorded under the API client's owner. */
    public function import(Request $request): JsonResponse
    {
        /** @var ApiClient $client */
        $client = $request->attributes->get('api_client');
        $owner = $client->creator;
        if (! $owner) {
            return $this->outcome('forbidden', 'This API key has no owner, so imported notes would have no author. Ask the admin for another key.', 403);
        }

        try {
            $result = $this->fhir->import($request->json()->all(), $owner);
        } catch (ValidationException $e) {
            return response()->json([
                'resourceType' => 'OperationOutcome',
                'issue' => array_map(fn ($m) => ['severity' => 'error', 'code' => 'invalid', 'diagnostics' => $m], $e->validator->errors()->all()),
            ], 422, self::FHIR_JSON);
        }

        return $this->fhirJson(['resourceType' => 'Bundle', 'type' => 'transaction-response', 'entry' => $result['entries']], 200);
    }

    // ------------------------------------------------------- the Mock EHR page

    public function page(Request $request): View
    {
        $patients = Patient::withCount('notes')->orderByDesc('notes_count')->orderBy('last_name')->get();
        $data = $request->validate([
            'patient' => ['nullable', 'string', 'exists:patients,mrn'],
            'type' => ['nullable', 'in:Patient,'.implode(',', FhirMapper::SEARCH_TYPES)],
        ]);
        $patient = isset($data['patient']) ? $patients->firstWhere('mrn', $data['patient']) : $patients->first();
        $type = $data['type'] ?? 'Condition';

        $response = null;
        if ($patient) {
            $response = $type === 'Patient' ? $this->fhir->patient($patient) : $this->fhir->search($type, $patient);
            $this->audit->log('view', $patient);
        }

        return view('ehr.index', [
            'patients' => $patients,
            'patient' => $patient,
            'type' => $type,
            'response' => $response,
            'resources' => $response === null ? [] : ($type === 'Patient' ? [$response] : array_column($response['entry'], 'resource')),
            'sample' => old('bundle', json_encode(FhirMapper::sampleBundle(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        ]);
    }

    /** The page's import form (doctors only: the admin reads, SDD 8.2). */
    public function importFromPage(Request $request): RedirectResponse
    {
        $request->validate(['bundle' => ['required', 'string', 'max:200000']]);
        $bundle = json_decode($request->input('bundle'), true);
        if (! is_array($bundle)) {
            throw ValidationException::withMessages(['bundle' => 'This is not valid JSON. Check the brackets and quotes, or load the sample again.']);
        }

        $result = $this->fhir->import($bundle, $request->user());
        $this->audit->log('api_import', null);

        $counts = $result['counts'];
        $patients = collect($result['patients'])->map(fn ($status, $mrn) => "MRN $mrn $status")->implode(', ');
        $message = 'Imported. '.($patients ? ucfirst($patients).'. ' : '')
            .sprintf('%d %s, %d %s and %d %s went into %d analysed %s.',
                $counts['Condition'], str('condition')->plural($counts['Condition']),
                $counts['MedicationStatement'], str('medication')->plural($counts['MedicationStatement']),
                $counts['Observation'], str('observation')->plural($counts['Observation']),
                count($result['notes']), str('note')->plural(count($result['notes'])))
            .($counts['skipped'] ? " {$counts['skipped']} other resources were skipped." : '');

        return redirect()->route('mock-ehr', ['patient' => array_key_first($result['patients']) ?? $request->query('patient')])
            ->with('status', $message)
            ->with('imported_notes', $result['notes']);
    }

    private function fhirJson(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status, self::FHIR_JSON, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function outcome(string $code, string $message, int $status): JsonResponse
    {
        return $this->fhirJson(['resourceType' => 'OperationOutcome', 'issue' => [['severity' => 'error', 'code' => $code, 'diagnostics' => $message]]], $status);
    }
}
