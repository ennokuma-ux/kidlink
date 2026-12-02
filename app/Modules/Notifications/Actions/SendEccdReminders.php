<?php

namespace App\Modules\Notifications\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\Notifications\Enums\NotificationType as Type;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SendEccdReminders
{
    // Reuses the current school year and the checklist schedule shown to staff.
    public function __construct(private ActiveSchoolYear $years, private EccdSchedule $schedule, private NotificationDelivery $delivery) {}

    // Processes ECCD reminders in bounded pages for active sections with a CDW.
    public function execute(): int
    {
        $year = $this->years->get();
        if ($year === null) {
            return 0;
        }

        $sent = 0;
        foreach ($year->sections()->whereHas('activeTeacher')->lazyById($this->delivery->chunkSize()) as $section) {
            $page = 1;
            do {
                $roster = $this->schedule->section($section, $page++);
                $sent += $this->deliverPage($section, $roster->getCollection());
            } while ($roster->hasMorePages());
        }

        return $sent;
    }

    // Locks the section during reminder deduplication and commits the notices with their deliveries.
    private function deliverPage(Section $section, Collection $roster): int
    {
        if ($roster->isEmpty()) {
            return 0;
        }

        return DB::transaction(
            // Prevents concurrent runs from sending the same window or cycle twice.
            function () use ($section, $roster): int {
                $section = Section::query()->lockForUpdate()->find($section->id);
                if ($section?->teacher_id === null) {
                    return 0;
                }

                $seen = DB::table('eccd_due_notices')->whereIn('student_id', $roster->pluck('student.id'))
                    ->get(['student_id', 'instrument', 'window_key', 'status'])->keyBy($this->key(...));
                $eligible = $this->eligibleTypes($section->teacher_id);

                return $this->writePage($section->teacher_id, $roster, $seen, $eligible);
            }
        );
    }

    // Reads the CDW's optional due and overdue settings once per batch.
    private function eligibleTypes(int $cdw): array
    {
        $recipient = User::query()->activeChildDevelopmentWorkers()->whereKey($cdw);

        return [
            DueStatus::Due->value => $this->delivery->eligible(clone $recipient, Type::EccdDue)->exists(),
            DueStatus::Overdue->value => $this->delivery->eligible(clone $recipient, Type::EccdOverdue)->exists(),
        ];
    }

    // Converts unseen schedule windows into inbox rows and their durable deduplication records.
    private function writePage(int $cdw, Collection $roster, Collection $seen, array $eligible): int
    {
        $sent = 0;
        foreach ($roster as $entry) {
            $child = $entry['student'];
            foreach ($entry['notices'] as [$instrument, $status, $window]) {
                $row = [
                    'student_id' => $child->id, 'instrument' => $instrument->value,
                    'window_key' => $window, 'status' => $status->value, 'notified_at' => now(),
                ];
                $key = $this->key((object) $row);
                if (! $eligible[$status->value] || $seen->has($key)
                    || DB::table('eccd_due_notices')->insertOrIgnore($row) === 0) {
                    continue;
                }

                $type = $status === DueStatus::Due ? Type::EccdDue : Type::EccdOverdue;
                $notice = $type->notice(['child' => $child->first_name], 'children.eccd.show', ['student' => $child->id],
                    'calendar', Student::class, $child->id, $key);
                $sent += $this->delivery->insert([$this->delivery->row($notice, $cdw)]);
            }
        }

        return $sent;
    }

    // Identifies one child, instrument, cycle or window and reminder state.
    private function key(object $notice): string
    {
        return implode(':', [$notice->student_id, $notice->instrument, $notice->window_key, $notice->status]);
    }
}
