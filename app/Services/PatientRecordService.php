<?php

namespace App\Services;

use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\VitalSign;
use Illuminate\Support\Collection;

/**
 * What a linked patient sees in the portal (FR-54), following the prototype's
 * PatientRecordService: only notes a doctor has reviewed, and only for the record
 * linked to the logged-in account. Findings a doctor removed are gone already;
 * negated and family findings (stored as negated) are left out.
 */
class PatientRecordService
{
    /**
     * @return array{patient: Patient, allergies: Collection, diagnoses: Collection, medications: Collection, vitals: Collection, notes: Collection}
     */
    public function for(Patient $patient): array
    {
        $notes = $patient->notes()
            ->where('status', ClinicalNote::STATUS_REVIEWED)
            ->with(['author', 'entities' => fn ($q) => $q->with('term')->where('is_negated', false)])
            ->latest('created_at')
            ->get();
        $entities = $notes->flatMap->entities;

        $diagnoses = $entities
            ->filter(fn ($e) => in_array($e->category, ['diagnosis', 'history'], true) && $e->term?->category === 'diagnosis')
            ->unique('term_id')->map(fn ($e) => $e->term->term)->sort()->values();

        // One line per medicine, preferring a mention that gives the dose
        $medications = $entities
            ->filter(fn ($e) => in_array($e->category, ['medication', 'treatment_plan'], true) && $e->term?->category === 'medication')
            ->sortByDesc(fn ($e) => $e->value !== null)->unique('term_id')
            ->map(fn ($e) => ['name' => ucfirst($e->term->term), 'dose' => FhirMapper::dose($e)])
            ->sortBy('name')->values();

        // The latest reading of each vital sign from a reviewed note
        $vitals = VitalSign::where('patient_id', $patient->id)
            ->whereIn('note_id', $notes->pluck('id'))
            ->orderByDesc('recorded_at')->get()
            ->unique('type')
            ->sortBy(fn ($v) => array_search($v->type, array_keys(self::VITAL_NAMES), true))->values();

        return [
            'patient' => $patient,
            'allergies' => $patient->allergies()->orderBy('substance')->get(),
            'diagnoses' => $diagnoses,
            'medications' => $medications,
            'vitals' => $vitals,
            'notes' => $notes,
        ];
    }

    public const VITAL_NAMES = [
        'bp' => 'Blood pressure', 'hr' => 'Heart rate', 'temp' => 'Temperature',
        'spo2' => 'Oxygen level', 'rr' => 'Breathing rate', 'glucose' => 'Blood sugar',
    ];

    public const NOTE_TYPES = [
        'progress' => 'Visit note', 'admission' => 'Hospital admission', 'discharge' => 'Hospital discharge', 'nursing' => 'Nursing note',
    ];
}
