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

    // Checks pagination, print caps, and text-only status marks in both reports.
    public function test_attendance_reports_print_a_capped_single_view(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.attendance.report_page_size' => 2]);
        $one = $this->enrolledChild(attributes: ['first_name' => 'Ava']);
        $two = $this->enrolledChild(attributes: ['first_name' => 'Bea']);
        $three = $this->enrolledChild(attributes: ['first_name' => 'Cora']);
        $this->publish([
            $one->id => ['status' => 'Present'],
            $two->id => ['status' => 'Absent'],
            $three->id => ['status' => 'Present'],
        ]);

        $this->get(route('admin.attendance.reports.daily', ['print' => 1]))->assertForbidden();
        $this->get(route('admin.attendance.reports.monthly', ['print' => 1]))->assertForbidden();
        $this->actingAs($this->account('super_admin'));

        $periods = [
            'admin.attendance.reports.daily' => ['date' => '2026-06-10'],
            'admin.attendance.reports.monthly' => ['month' => '2026-06'],
        ];
        $pagination = 'aria-label="'.__('school_year.pagination.pages').'"';

        foreach ($periods as $route => $period) {
            config(['kidlink.attendance.print_row_limit' => 200]);
            $filters = ['section' => $this->section->id] + $period;
            $reportUrl = route($route, $filters);
            $printUrl = route($route, $filters + ['print' => 1]);

            $this->get($reportUrl)->assertOk()->assertSee($one->name)->assertSee($two->name)->assertDontSee($three->name)
                ->assertSee($pagination, false)->assertSee($printUrl)->assertSee('target="_blank"', false)
                ->assertDontSee('function printAttendanceReport()', false);
            $this->get(route($route, $filters + ['page' => 2]))->assertOk()->assertSee($three->name)->assertDontSee($one->name);

            $printed = $this->get($printUrl)->assertOk()
                ->assertSee($one->name)->assertSee($two->name)->assertSee($three->name)
                ->assertDontSee($pagination, false)->assertSee($reportUrl)->assertSee(__('attendance.back_to_report'))
                ->assertSee("window.addEventListener('load', printAttendanceReport, { once: true })", false)
                ->assertSee('<div data-app-shell ', false)->assertSee('<div data-app-content ', false)
                ->assertSee('<div data-nav-overlay ', false)->assertSee('id="app-sidebar"', false)
                ->assertSee('data-app-header>', false)->assertSee('id="kl-offline"', false)->assertSee('id="kl-loader"', false)
                ->assertSee('css/print-attendance.css', false)->assertSeeText(__('attendance.marks.Present'))
                ->assertDontSee('body > div:first-child', false);
            $printCss = file_get_contents(public_path('css/print-attendance.css'));
            $this->assertStringContainsString('[data-report-card] [data-attendance-mark-icon] { display: none !important; }', $printCss);
            $this->assertStringContainsString('color: rgb(var(--kl-print-ink));', $printCss);
            $this->assertStringNotContainsString('body > div:first-child', $printCss);
            $this->assertSame(1, substr_count($printed->getContent(), 'window.print()'));

            config(['kidlink.attendance.print_row_limit' => 1]);
            $this->get(route($route, $filters + ['print' => 1, 'page' => 2]))->assertOk()
                ->assertSee($one->name)->assertDontSee($two->name)->assertDontSee($three->name)
                ->assertDontSee($pagination, false);

            $this->getJson(route($route, $filters + ['print' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('print');
        }
    }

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
            ->assertOk()->assertSee(__('attendance.daily_report'))->assertSee(__('attendance.signature_cdw'))->assertSee('css/print-attendance.css', false);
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
