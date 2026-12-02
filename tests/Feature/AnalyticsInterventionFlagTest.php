<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EccdRecord;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\Trigger;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

final class AnalyticsInterventionFlagTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Shows missing data as factual coverage gaps in both staff dashboards.
    public function test_missing_records_do_not_create_an_intervention(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['first_name' => 'Blank', 'class_name' => '1-3 years old']);
        $archived = $this->enrolledChild(attributes: ['first_name' => 'Archived', 'is_active' => false]);
        app(RunExpertSystem::class)->execute(Trigger::Nightly);

        foreach (['teacher' => $this->worker, 'admin' => $this->account('super_admin')] as $role => $actor) {
            $response = $this->actingAs($actor)->get('/'.$role.'/analytics?scope=all')->assertOk()
                ->assertSee(__('expert.missing_attendance'))->assertSee(__('expert.missing_games'))
                ->assertSee(__('expert.missing_eccd'))->assertSee(__('expert.full_list'))->assertDontSee($archived->name);
            $this->assertCount(0, $response->viewData('recommendations'));
            $this->assertSame([$child->id], $response->viewData('missingRecords')->getCollection()->pluck('id')->all());
        }
    }

    // Checks the same submitted attendance values in the trend, summary, and child table.
    public function test_attendance_consumers_share_the_submitted_rate(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        foreach (['Present', 'Late', 'Absent', 'Excused', 'Absent'] as $offset => $status) {
            $date = '2026-06-0'.($offset + 1);
            $submitted = $offset < 4;
            $sheet = AttendanceSheet::create(['section_id' => $this->section->id, 'school_year_id' => $this->year->id, 'date' => $date,
                'status' => $submitted ? SheetStatus::Submitted : SheetStatus::Draft,
                'submitted_by' => $submitted ? $this->worker->id : null, 'submitted_at' => $submitted ? now() : null]);
            Attendance::create(['student_id' => $child->id, 'status' => $status, 'date' => $date,
                'marked_by' => $this->worker->id, 'attendance_sheet_id' => $sheet->id]);
        }
        $this->legacy($child, 'Absent', '2026-06-08');
        $analytics = app(AnalyticsService::class);
        $this->assertSame(67, $analytics->attendanceRateTrend([$child->id], 1)[0]['rate']);
        $this->assertSame(67, $analytics->summary([$child->id])['attendance_rate']);
        $this->assertSame(67, $analytics->attendanceByStudent(collect([$child]), 1)[0]['rate']);
    }

    // Counts only one finalized result per child in the active year and uses its scaled and standard bands.
    public function test_eccd_bands_count_latest_finalized_results_only(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        EccdRecord::create(['student_id' => $child->id, 'domain' => 'Fine Motor', 'indicator' => 'Threads beads',
            'status' => 'Achieved', 'assessed_by' => $this->worker->id]);
        $earlier = $this->storedEccdEvaluation($child, ['tested_on' => '2026-06-05']);
        $this->storedEccdDomain($child, 'Fine Motor', scaled: 3, evaluation: $earlier);

        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, 92);
        $latest = $this->storedEccdEvaluation($child, ['sequence' => 2, 'tested_on' => '2026-06-08',
            'standard_score' => 92, 'interpretation_band' => $band->id]);
        $this->storedEccdDomain($child, 'Fine Motor', scaled: 11, evaluation: $latest);
        $draft = $this->storedEccdEvaluation($child, ['sequence' => 3, 'tested_on' => '2026-06-10', 'status' => EvaluationStatus::Draft]);
        $this->storedEccdDomain($child, 'Fine Motor', scaled: 19, evaluation: $draft);

        $analytics = app(AnalyticsService::class);
        $distribution = $analytics->eccdBands([$child->id]);
        $domain = array_search('Fine Motor', $distribution['domains'], true);
        $this->assertNotFalse($domain);
        $this->assertSame(1, collect($distribution['scaled'])->firstWhere('label', '7 - 13')['data'][$domain]);
        $this->assertSame(1, collect($distribution['scaled'])->pluck('data')->flatten()->sum());
        $this->assertSame(1, $distribution['standard']['80 - 119']);
        $this->assertSame(1, array_sum($distribution['standard']));
    }
}
