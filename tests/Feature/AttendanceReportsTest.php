<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class AttendanceReportsTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Checks date scope, section scope and SQL totals for all status types and each child.
    public function test_daily_register_and_monthly_totals_match_the_published_rows(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.media.disk' => 'local']);
        Storage::fake('local');
        $this->centerSetting('attendance_grace_days', 1);
        $one = $this->enrolledChild(attributes: ['first_name' => 'Ava']);
        $two = $this->enrolledChild(attributes: ['first_name' => 'Bea']);
        $otherSection = $this->section($this->year, $this->worker, ['name' => 'Daisies']);
        $other = $this->enrolledChild($otherSection, ['first_name' => 'Nora']);

        $this->publish([$one->id => ['status' => 'Present'], $two->id => ['status' => 'Absent']]);
        $this->publish([$one->id => ['status' => 'Late', 'arrival_time' => '08:45'], $two->id => ['status' => 'Excused', 'reason' => 'Appointment', 'proof' => UploadedFile::fake()->image('proof.jpg')]], '2026-06-09');
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$other->id => ['status' => 'Absent']], $otherSection))->assertRedirect();
        $this->legacy($one, 'Present', '2026-06-01');
        $this->legacy($one, 'Excused', '2026-07-01');
        $this->legacy($this->child($this->worker), 'Absent', '2026-06-01');

        $this->get(route('admin.attendance.reports.daily'))->assertForbidden();
        $this->get(route('admin.attendance.reports.monthly'))->assertForbidden();
        $this->actingAs($this->account('super_admin'));

        $daily = $this->get(route('admin.attendance.reports.daily', ['section' => $this->section->id, 'date' => '2026-06-10']))
            ->assertOk()->assertSee(__('attendance.daily_report'))->assertSee(__('attendance.signature_cdw'))->assertSee('@media print', false);
        $this->assertSame([$one->id, $two->id], $daily->viewData('rows')->pluck('student_id')->all());
        $this->assertSame(['Present', 'Absent'], $daily->viewData('rows')->pluck('status')->all());
        $draftDay = $this->get(route('admin.attendance.reports.daily', ['section' => $otherSection->id, 'date' => '2026-06-10']))
            ->assertOk()->assertSee(__('attendance.empty_report'));
        $this->assertSame(0, $draftDay->viewData('rows')->total());

        config(['kidlink.attendance.report_page_size' => 1]);
        $params = ['section' => $this->section->id, 'month' => '2026-06'];
        $monthly = $this->get(route('admin.attendance.reports.monthly', $params))->assertOk()->assertSee(__('attendance.monthly_report'));
        $this->assertEquals(['present' => 1, 'late' => 1, 'absent' => 1, 'excused' => 1, 'recorded' => 4], (array) $monthly->viewData('totals'));
        $this->assertSame(67, $monthly->viewData('rate'));
        $this->assertSame(2, $monthly->viewData('children')->total());
        $first = $monthly->viewData('children')->items()[0];
        $this->assertSame($one->id, $first->id);
        $this->assertEquals([1, 1, 0, 0, 2, 100], [$first->present, $first->late, $first->absent, $first->excused, $first->recorded, $first->rate]);

        $second = $this->get(route('admin.attendance.reports.monthly', $params + ['page' => 2]))->assertOk()->viewData('children')->items()[0];
        $this->assertSame($two->id, $second->id);
        $this->assertEquals([0, 0, 1, 1, 2], [$second->present, $second->late, $second->absent, $second->excused, $second->recorded]);
    }
}
