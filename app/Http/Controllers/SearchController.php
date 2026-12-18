<?php

namespace App\Http\Controllers;

use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Search (SDD screen 10, FR-36): notes by patient, date range, keyword
 * (full-text search on MySQL and MariaDB), finding and finding category.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'patient' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:200'],
            'finding' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'in:'.implode(',', ExtractedEntity::CATEGORIES)],
        ], ['to.after_or_equal' => 'The "to" date must be on or after the "from" date.']);
        $filters = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_filter($filters));

        $notes = null;
        if ($filters !== []) {
            $notes = ClinicalNote::with(['patient', 'author'])
                ->when($filters['patient'] ?? null, fn ($q, $text) => $q->whereHas('patient', fn ($p) => $p->search($text)))
                ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
                ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
                ->when($filters['q'] ?? null, fn ($q, $text) => $this->keyword($q, $text))
                ->when(isset($filters['finding']) || isset($filters['category']), fn ($q) => $q->whereHas('entities', function (Builder $e) use ($filters) {
                    $e->where('is_negated', false)
                        ->when($filters['category'] ?? null, fn ($e, $category) => $e->where('category', $category))
                        ->when($filters['finding'] ?? null, fn ($e, $text) => $e->where(fn ($w) => $w
                            ->where('entity_text', 'like', "%$text%")
                            ->orWhereHas('term', fn ($t) => $t->where('term', 'like', "%$text%"))));
                }))
                ->latest('created_at')
                ->paginate(15)->withQueryString();
        }

        return view('search.index', compact('notes', 'filters'));
    }

    /** Full-text search where the database has it (the FULLTEXT index on raw_text), LIKE otherwise. */
    private function keyword(Builder $query, string $text): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', $text));
            if ($words !== []) {
                $query->whereFullText('raw_text', implode(' ', array_map(fn ($w) => '+'.$w.'*', $words)), ['mode' => 'boolean']);

                return;
            }
        }
        $query->where('raw_text', 'like', '%'.$text.'%');
    }
}
