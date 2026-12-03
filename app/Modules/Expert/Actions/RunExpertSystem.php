<?php

namespace App\Modules\Expert\Actions;

use App\Models\Student;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Events\ExpertRecommendationCreated;
use App\Modules\Expert\Facts\FactSet;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Services\InferenceEngine;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RunExpertSystem
{
    // Receives the active school year and the side-effect-free inference engine.
    public function __construct(private ActiveSchoolYear $years, private InferenceEngine $engine) {}

    // Processes an active-year cohort in bounded batches, optionally restricted by an event.
    public function execute(Trigger $trigger, ?array $studentIds = null, ?int $schoolYearId = null, ?int $actorId = null): int
    {
        $year = $this->years->get();
        if ($year === null || ($schoolYearId !== null && $schoolYearId !== $year->id)) {
            return 0;
        }

        $query = Enrollment::query()->where('school_year_id', $year->id);
        if ($studentIds !== null) {
            $query->whereIn('student_id', $studentIds);
        }

        return $this->cohort($query, $year, $trigger, $actorId);
    }

    // Streams enrolled students from submitted sheets without loading a whole roster into memory.
    public function fromSheet(AttendanceSheet $sheet): int
    {
        $year = $this->years->get();
        if ($year === null || $year->id !== $sheet->school_year_id) {
            return 0;
        }

        return $this->cohort(Enrollment::query()->where('school_year_id', $year->id)->whereIn('student_id',
            $sheet->records()->select('student_id')->getQuery()), $year, Trigger::AttendanceSubmitted);
    }

    // Loads the current rule base once and reports the number of children processed.
    private function cohort(Builder $query, SchoolYear $year, Trigger $trigger, ?int $actorId = null): int
    {
        $rules = ExpertRule::query()->where('active', true)->orderBy('id')->get();
        $today = CarbonImmutable::today();
        $count = 0;
        $size = max(1, config('kidlink.expert.chunk_size'));
        foreach ($query->lazyById($size)->chunk($size) as $chunk) {
            $processed = $this->batch($chunk->pluck('id')->all(), $year, $trigger, $rules, $today, $actorId);
            if ($processed === 0) {
                break;
            }
            $count += $processed;
        }

        return $count;
    }

    // Serializes concurrent generation for each child and loads each fact family once per batch.
    private function batch(array $ids, SchoolYear $year, Trigger $trigger, Collection $rules, CarbonImmutable $today, ?int $actorId): int
    {
        return DB::transaction(
            // Locks children in primary-key order before taking the evidence snapshot.
            function () use ($ids, $year, $trigger, $rules, $today, $actorId): int {
                $current = SchoolYear::query()->whereKey($year->id)->sharedLock()->first();
                if ($current?->status !== SchoolYearStatus::Active) {
                    return 0;
                }

                $enrollments = Enrollment::query()->whereKey($ids)->orderBy('id')->with('student')->get();
                Student::query()->whereKey($enrollments->pluck('student_id'))->orderBy('id')->lockForUpdate()->get(['id']);
                $facts = [];
                foreach (config('kidlink.expert.providers') as $provider) {
                    foreach (app($provider)->load($enrollments, $year, $today) as $student => $set) {
                        ($facts[$student] ??= new FactSet)->merge($set);
                    }
                }

                $history = $this->history($year, $enrollments);
                foreach ($enrollments as $enrollment) {
                    $firings = $this->engine->infer($facts[$enrollment->student_id] ?? new FactSet, $rules, config('kidlink.expert.max_passes'));
                    $this->reconcile($enrollment, $firings, $history->get($enrollment->student_id, collect()), $trigger, $actorId);
                }

                return $enrollments->count();
            }, config('kidlink.school_year.transaction_attempts'));
    }

    // Loads pending rows and the latest reviewed row for each rule and subject.
    private function history(SchoolYear $year, Collection $enrollments): Collection
    {
        $base = ExpertRecommendation::query()->where('school_year_id', $year->id)
            ->whereIn('student_id', $enrollments->pluck('student_id'));
        $reviews = (clone $base)->whereIn('status', [RecommendationStatus::Accepted->value, RecommendationStatus::FollowedUp->value, RecommendationStatus::Dismissed->value])
            ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY student_id, rule_id, subject ORDER BY reviewed_at DESC, id DESC) AS position');
        $latest = DB::query()->fromSub($reviews->toBase(), 'ranked_reviews')->where('position', 1)->select('id');

        return $base->where(
            // Keeps pending recommendations and the newest applicable decision only.
            fn (Builder $query) => $query->where('status', RecommendationStatus::Pending->value)->orWhereIn('id', $latest)
        )->orderByDesc('id')->lockForUpdate()->get()->groupBy('student_id');
    }

    // Refreshes active findings, respects decisions on unchanged evidence, and resolves stale findings.
    private function reconcile(Enrollment $enrollment, array $firings, Collection $history, Trigger $trigger, ?int $actorId): void
    {
        $pending = [];
        $reviewed = [];
        foreach ($history as $row) {
            $key = $row->rule_id.':'.$row->subject;
            if ($row->status === RecommendationStatus::Pending) {
                $pending[$key] = $row;
            } else {
                $reviewed[$key] = $row;
            }
        }

        foreach ($firings as ['rule' => $rule, 'subject' => $subject, 'matched' => $matched]) {
            if ($rule->recommendation === []) {
                continue;
            }

            $key = $rule->id.':'.$subject;
            [$snapshot, $evidenceKey] = $this->snapshot($matched);
            $current = $pending[$key] ?? null;
            unset($pending[$key]);
            if ($current === null && $this->suppressed($reviewed[$key] ?? null, $evidenceKey)) {
                continue;
            }

            if ($current !== null) {
                $snapshot['evaluation_ids'] = array_values(array_unique([...$current->facts_snapshot['evaluation_ids'], ...$snapshot['evaluation_ids']]));
            }

            $attributes = [
                'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(), 'severity' => $rule->severity,
                'facts_snapshot' => $snapshot, 'evidence_key' => $evidenceKey,
            ];
            if ($current !== null) {
                $current->update($attributes);

                continue;
            }

            $recommendation = ExpertRecommendation::create($attributes + [
                'student_id' => $enrollment->student_id, 'rule_id' => $rule->id, 'school_year_id' => $enrollment->school_year_id,
                'section_id' => $enrollment->section_id, 'subject' => $subject, 'status' => RecommendationStatus::Pending,
                'trigger' => $trigger,
            ]);
            ExpertRecommendationCreated::dispatch($recommendation, $actorId);
        }

        foreach ($pending as $row) {
            $row->update(['status' => RecommendationStatus::Resolved, 'resolved_at' => now()]);
        }
    }

    // Builds searchable evaluation links and a stable evidence identity from matched facts.
    private function snapshot(array $matched): array
    {
        $conditions = $tokens = $keys = [];
        foreach ($matched as $name => $fact) {
            $conditions[$name] = $fact->snapshot();
            $tokens += array_filter($fact->tokens,
                // Keeps only placeholder values available from this fact.
                fn (mixed $value): bool => $value !== null);
            if ($fact->key !== null) {
                $keys[$name] = $fact->key;
            }
        }

        $evaluations = [];
        array_walk_recursive($conditions,
            // Collects linked evaluation IDs from direct and derived evidence.
            function (mixed $value, string|int $key) use (&$evaluations): void {
                if ($key === 'evaluation_id') {
                    $evaluations[] = $value;
                }
            });

        return [
            ['conditions' => $conditions, 'tokens' => $tokens, 'evaluation_ids' => array_values(array_unique($evaluations))],
            $keys === [] ? null : hash('sha256', json_encode($keys, JSON_THROW_ON_ERROR)),
        ];
    }

    // Keeps a reviewed rule quiet until its evidence changes or an unkeyed snooze expires.
    private function suppressed(?ExpertRecommendation $review, ?string $key): bool
    {
        if ($review === null) {
            return false;
        }

        return $key !== null
            ? $review->evidence_key === $key
            : $review->evidence_key === null && $review->reviewed_at->addDays(config('kidlink.expert.snooze_days'))->isFuture();
    }
}
