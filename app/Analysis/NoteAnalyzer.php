<?php

namespace App\Analysis;

use App\Models\ClinicalNote;

/**
 * SDD 5.1-5.2: runs the whole pipeline on one note.
 * Times the run (analysis_ms) and saves everything in one transaction; on an
 * exception it sets the note's status to failed and keeps the note (FR-19).
 */
class NoteAnalyzer
{
    public function analyze(ClinicalNote $note): AnalysisResult
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
