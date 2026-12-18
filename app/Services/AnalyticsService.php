<?php

namespace App\Services;

use App\Models\AnalysisFeedback;
use App\Models\AuditLog;
use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\NoteFile;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

/**
 * The figures on the Analytics page (FR-11, SDD screen 17) for a date range:
 * analysis performance, user engagement and system usage.
 */
class AnalyticsService
{
    /** Ranges up to this many days are counted per day, longer ones per month. */
    private const DAILY_UP_TO = 62;

    /** @return array<string, mixed> */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $in = fn (Builder $query, string $column = 'created_at') => $query->whereBetween($column, [$from->startOfDay(), $to->endOfDay()]);

        $ratings = $in(AnalysisFeedback::query());
        $entities = $in(ExtractedEntity::query()->where('category', '!=', 'vital'))->count();
        $corrections = $in(AuditLog::query()->where('table_name', 'extracted_entities')->whereIn('action', ['create', 'update', 'delete']))->count();
        // Removed findings no longer exist, so they are added back to the total
        $entities += $in(AuditLog::query()->where('table_name', 'extracted_entities')->where('action', 'delete'))->count();
        $notes = $in(ClinicalNote::query());

        $byAuthor = (clone $notes)->with('author.role')->get()->groupBy('author_id')
            ->map(fn ($group) => ['user' => $group->first()->author, 'notes' => $group->count()])
            ->sortByDesc('notes')->values();

        return [
            'performance' => [
                'ratings' => (clone $ratings)->count(),
                'accuracy' => (clone $ratings)->avg('accuracy_rating'),
                'usefulness' => (clone $ratings)->avg('usefulness_rating'),
                'entities' => $entities,
                'corrections' => $corrections,
                'correctedShare' => $entities > 0 ? min(100, $corrections / $entities * 100) : null,
                'avgMs' => (clone $notes)->whereNotNull('analysis_ms')->avg('analysis_ms'),
                'failed' => (clone $notes)->where('status', ClinicalNote::STATUS_FAILED)->count(),
            ],
            'engagement' => [
                'activeUsers' => $in(AuditLog::query()->where('action', 'login'))->distinct()->count('user_id'),
                'notesPerUser' => $byAuthor->take(8),
                'authors' => $byAuthor->count(),
                'threads' => $in(ForumThread::query())->count(),
                'posts' => $in(ForumPost::query())->count(),
            ],
            'usage' => [
                'perMonth' => $to->diffInDays($from, true) > self::DAILY_UP_TO,
                'notes' => $this->perPeriod($from, $to, (clone $notes)->pluck('created_at')),
                'analyses' => $this->perPeriod($from, $to, $in(AuditLog::query()->where('action', 'analyze'))->pluck('created_at')),
                'uploads' => $in(NoteFile::query())->pluck('original_name')
                    ->countBy(fn ($name) => '.'.(strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'other'))
                    ->sortDesc()->all(),
                'typed' => (clone $notes)->doesntHave('files')->count(),
            ],
        ];
    }

    /**
     * Counts per day (or per month for long ranges), with a zero for empty days.
     *
     * @param  iterable<\DateTimeInterface>  $dates
     * @return array<string, int> label => count
     */
    private function perPeriod(CarbonImmutable $from, CarbonImmutable $to, iterable $dates): array
    {
        $monthly = $to->diffInDays($from, true) > self::DAILY_UP_TO;
        [$key, $label, $step] = $monthly ? ['Y-m', 'M Y', '1 month'] : ['Y-m-d', 'j M', '1 day'];

        $counts = [];
        foreach (CarbonPeriod::create($monthly ? $from->startOfMonth() : $from, $step, $to) as $day) {
            $counts[$day->format($key)] = ['label' => $day->format($label), 'count' => 0];
        }
        foreach ($dates as $date) {
            $k = $date->format($key);
            if (isset($counts[$k])) {
                $counts[$k]['count']++;
            }
        }

        return array_column($counts, 'count', 'label');
    }
}
