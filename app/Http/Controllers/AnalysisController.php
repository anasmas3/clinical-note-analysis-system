<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Alerts (SDD screen 9, FR-32): open alerts by severity; the Doctor
 * acknowledges them, and CNAS records who did and when.
 */
class AnalysisController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function alerts(Request $request): View
    {
        $show = $request->query('show') === 'acknowledged' ? 'acknowledged' : 'open';
        $severity = in_array($request->query('severity'), Alert::SEVERITIES, true) ? $request->query('severity') : null;

        $alerts = Alert::with(['patient', 'note', 'acknowledgedBy'])
            ->when($show === 'open', fn ($q) => $q->open()->mostSevereFirst(), fn ($q) => $q->whereNotNull('acknowledged_at')->latest('acknowledged_at'))
            ->when($severity, fn ($q) => $q->where('severity', $severity))
            ->paginate(20)->withQueryString();

        $openCounts = Alert::open()->selectRaw('severity, COUNT(*) as total')->groupBy('severity')->pluck('total', 'severity');

        return view('alerts.index', compact('alerts', 'show', 'severity', 'openCounts'));
    }

    public function acknowledge(Request $request, Alert $alert): RedirectResponse
    {
        if ($alert->isOpen()) {
            $alert->update(['acknowledged_by' => $request->user()->id, 'acknowledged_at' => now()]);
            $this->audit->log('acknowledge', $alert);
        }

        return back()->with('status', 'Alert acknowledged: '.$alert->message.'.');
    }
}
