<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Modules\Enrollment\Actions\CopyLegacyEnrollments;
use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CopyLegacyIntake
{
    private const STUDENT_FIELDS = [
        'id', 'parent_id', 'date_of_birth', 'father_name', 'father_contact', 'mother_name', 'mother_contact',
        'academic_year', 'class_name', 'enrolled_date', 'status', 'siblings_count',
    ];

    // Receives the enrollment importer used by the legacy migration and approvals.
    public function __construct(private CopyLegacyEnrollments $enrollments, private ParentChildLinks $links) {}

    // Copies historical intake details in bounded batches during the migration.
    public function backfill(): void
    {
        DB::table('students')->select(self::STUDENT_FIELDS)->chunkById(
            config('kidlink.enrollment.backfill_batch_size'),
            fn (Collection $students) => $this->copy($students, backfill: true),
        );
    }

    // Normalizes a newly approved legacy request outside the migration's rollback scope.
    public function forApprovedChild(Student $student, array $parentIds): void
    {
        $rows = DB::table('students')->where('id', $student->id)->get(self::STUDENT_FIELDS);
        $rows->first()->parent_id = $parentIds[0] ?? null;
        $this->copy($rows, backfill: false, approvedChild: $student, approvedParents: $parentIds);
        $this->links->replaceParents($student, $parentIds);
    }

    // Loads the parent candidates once per batch and copies guardians and enrollments.
    private function copy(Collection $students, bool $backfill, ?Student $approvedChild = null, array $approvedParents = []): void
    {
        $studentIds = $students->pluck('id');
        $parentLinks = DB::table('parent_student')->whereIn('student_id', $studentIds)->get()->groupBy('student_id');
        $parentIds = $students->pluck('parent_id')->merge($parentLinks->flatten(1)->pluck('parent_id'))
            ->merge($approvedParents)->filter()->unique();
        $parents = DB::table('users')->where('role', 'parent')->whereIn('id', $parentIds)
            ->orderBy('id')->lockForUpdate()->get(['id', 'first_name', 'last_name'])->keyBy('id');
        $guardianIds = DB::table('guardians')->whereIn('user_id', $parents->keys())->pluck('id', 'user_id');
        $copiedLinks = DB::table('guardian_student')->whereIn('student_id', $studentIds)
            ->where('legacy_imported', true)->get(['student_id', 'relationship'])->groupBy('student_id');

        foreach ($students as $student) {
            $candidates = $parentLinks->get($student->id, collect())->pluck('parent_id')
                ->merge($approvedParents)->prepend($student->parent_id)->filter();
            $this->copyGuardians(
                $student,
                $parents->only($candidates->all()),
                $copiedLinks->get($student->id, collect())->pluck('relationship'),
                $guardianIds,
                $backfill,
                $approvedChild,
            );
        }

        $this->enrollments->copy($students, $backfill);
    }

    // Preserves each supplied father or mother and connects an unambiguous known login.
    private function copyGuardians(object $student, Collection $parents, Collection $copied, Collection $guardianIds, bool $backfill, ?Student $approvedChild): void
    {
        $guardians = [];
        foreach ([GuardianRelationship::Father->value, GuardianRelationship::Mother->value] as $relationship) {
            $name = Str::squish((string) $student->{$relationship.'_name'});
            $contact = trim((string) $student->{$relationship.'_contact'});
            if ($name !== '' || $contact !== '') {
                $parent = $this->matchingParent($name, $parents);
                $guardians[$relationship] = [$name, $contact, $parent];
                if ($parent !== null) {
                    $parents->forget($parent['user']->id);
                }
            }
        }

        $primary = array_key_first($guardians);
        foreach ($guardians as $relationship => [$name, $contact, $parent]) {
            if ($parent !== null && (int) $parent['user']->id === (int) $student->parent_id) {
                $primary = $relationship;
                break;
            }
        }

        foreach ($guardians as $relationship => [$name, $contact, $parent]) {
            if ($copied->contains($relationship)) {
                continue;
            }

            $guardianId = $this->copyGuardian($name, $contact, $parent, $guardianIds, $backfill);
            if ($approvedChild !== null) {
                $this->links->linkGuardian($approvedChild, Guardian::findOrFail($guardianId), [
                    'relationship' => $relationship, 'is_primary' => $relationship === $primary,
                ]);

                continue;
            }

            DB::table('guardian_student')->insertOrIgnore([
                'student_id' => $student->id,
                'guardian_id' => $guardianId,
                'relationship' => $relationship,
                'is_primary' => $relationship === $primary,
                'legacy_imported' => $backfill,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    // Matches a supplied name against only the child's existing login associations.
    private function matchingParent(string $name, Collection $parents): ?array
    {
        $name = $this->comparisonName($name);
        $matches = [];
        foreach ($parents as $parent) {
            $first = preg_quote($this->comparisonName($parent->first_name), '/');
            $last = preg_quote($this->comparisonName($parent->last_name), '/');

            if ($first === '' || $last === '') {
                continue;
            }

            if (preg_match("/^(?:$first $last|$last $first)$/iuD", $name) === 1) {
                $matches[] = ['user' => $parent, 'middle' => null];
            } elseif (preg_match("/^(?:$first (.+) $last|$last $first (.+))$/iuD", $name, $parts) === 1) {
                $matches[] = ['user' => $parent, 'middle' => ($parts[1] !== '' ? $parts[1] : $parts[2])];
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    // Reuses a confirmed guardian login or adds the details preserved by the legacy form.
    private function copyGuardian(string $name, string $contact, ?array $parent, Collection $guardianIds, bool $backfill): int
    {
        $parentId = $parent['user']->id ?? null;
        if ($parentId !== null && $guardianIds->has($parentId)) {
            return (int) $guardianIds->get($parentId);
        }

        [$first, $last, $middle] = $this->nameParts($name, $parent);
        $guardianId = DB::table('guardians')->insertGetId([
            'user_id' => $parentId,
            'first_name' => $first,
            'last_name' => $last,
            'middle_name' => $middle,
            'contact' => $contact === '' ? null : $contact,
            'legacy_imported' => $backfill,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($parentId !== null) {
            $guardianIds->put($parentId, $guardianId);
        }

        return $guardianId;
    }

    // Separates a legacy name without discarding tokens or assuming an unknown middle name.
    private function nameParts(string $name, ?array $parent): array
    {
        if ($parent !== null) {
            return [$parent['user']->first_name, $parent['user']->last_name, $parent['middle']];
        }

        if (str_contains($name, ',')) {
            [$last, $given] = explode(',', $name, 2);

            return [trim($given), trim($last), null];
        }

        $parts = explode(' ', $name);
        $last = count($parts) > 1 ? array_pop($parts) : '';

        return [implode(' ', $parts), $last, null];
    }

    // Normalizes punctuation and spacing only for matching legacy names.
    private function comparisonName(?string $value): string
    {
        return Str::squish(str_replace([',', '.'], ' ', (string) $value));
    }
}
