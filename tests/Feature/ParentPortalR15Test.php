<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Models\Attendance;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\SchoolYear\Models\Section;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ParentPortalR15Test extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Shows submitted monthly attendance, the last finalized band and the latest scored game.
    public function test_dashboard_summarizes_published_records_for_the_selected_child(): void
    {
        $this->travelTo(Carbon::parse('2026-07-15 10:00'));
        [$parent, $child, $section] = $this->family();
        $this->mark($child, $section, '2026-07-15', AttendanceStatus::Late, arrival: '08:25');
        $this->mark($child, $section, '2026-07-14', AttendanceStatus::Present);
        $this->mark($child, $section, '2026-07-13', AttendanceStatus::Excused);
        $this->mark($child, $section, '2026-07-10', AttendanceStatus::Absent);
        $this->mark($child, $section, '2026-07-09', AttendanceStatus::Present, SheetStatus::Draft);
        $this->mark($child, $section, '2026-06-30', AttendanceStatus::Present);

        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, 100);
        $published = $this->storedEccdEvaluation($child, ['tested_on' => '2026-07-10', 'standard_score' => 100, 'interpretation_band' => $band->id]);
        foreach (EccdDomain::where('instrument', $published->instrument)->get() as $domain) {
            $published->scores()->create(['domain_id' => $domain->id, 'raw' => $domain->item_count, 'scaled' => 10]);
        }
        $this->storedEccdEvaluation($child, ['tested_on' => '2026-07-13', 'sequence' => 2, 'status' => EvaluationStatus::Draft]);

        $this->game($child, 'letters', 31, '2026-07-08');
        $this->game($child, 'colors-sort', 92, '2026-07-14');

        $page = $this->actingAs($parent)->get(route('parent.dashboard', ['child_id' => $child->id]))->assertOk()
            ->assertSee('data-today-attendance', false)->assertSee(AttendanceStatus::Late->label())
            ->assertSee('2 of 4')->assertSee($band->label)->assertSee('7 domains with scaled scores')
            ->assertSee(GameCatalog::game('colors-sort')['name'])->assertSee('92%')
            ->assertSee('08:25')->assertSee('value="10" max="19"', false);
        $this->assertSame(AttendanceStatus::Late, $page->viewData('register')['status']);
        $this->assertSame($published->id, $page->viewData('assessment')['evaluation']->id);
        $this->assertSame(92, $page->viewData('latestGame')['accuracy']);
    }

    // Rejects foreign profile and milestone IDs and keeps dashboard, results and attendance scoped.
    public function test_parent_pages_keep_foreign_profiles_marks_and_chart_data_out(): void
    {
        $this->travelTo(Carbon::parse('2026-07-15 10:00'));
        [$parent, $child, $section] = $this->family();
        $sibling = Student::factory()->create(['first_name' => 'LinkedSibling']);
        $sibling->parents()->attach($parent);
        $other = User::factory()->create(['first_name' => 'UnrelatedGuardian']);
        $foreign = Student::factory()->create(['first_name' => 'UnrelatedChild', 'teacher_id' => $section->teacher_id]);
        $this->linkGuardian($foreign, $other)->update(['first_name' => 'UnrelatedGuardian']);
        $this->mark($foreign, $section, '2026-07-15', AttendanceStatus::Late, arrival: '09:37');
        $this->game($foreign, 'colors-sort', 97, '2026-07-15');

        $term = $section->schoolYear->assessmentTerms()->firstOrFail();
        $outside = $this->storedEccdEvaluation($foreign, ['tested_on' => '2026-07-15', 'assessment_term_id' => $term->id, 'examiner_name' => 'UnrelatedExaminer']);
        $this->storedEccdDomain($foreign, 'Gross Motor', scaled: 19, evaluation: $outside);
        $inside = $this->storedEccdEvaluation($child, ['tested_on' => '2026-07-14', 'assessment_term_id' => $term->id]);
        $this->storedEccdDomain($child, 'Gross Motor', scaled: 11, evaluation: $inside);

        $this->actingAs($parent)->withCookie('kidlink_device_token', 'parent-r15-scope');
        $query = ['child_id' => $foreign->id];
        $dashboard = $this->get(route('parent.dashboard', $query))->assertOk()->assertSee($child->name)
            ->assertSee('LinkedSibling')->assertDontSee('UnrelatedChild')->assertDontSee('97%')->assertDontSee('09:37');
        $this->assertNull($dashboard->viewData('latestGame'));
        $this->assertSame([], $dashboard->viewData('scoreTrend')->all());
        $search = $this->get(route('parent.dashboard', ['child_search' => 'LinkedSibling']))->assertOk();
        $this->assertSame([$sibling->id], $search->viewData('children')->getCollection()->modelKeys());
        $search = $this->get(route('parent.dashboard', ['child_search' => 'UnrelatedChild']))->assertOk()
            ->assertSee(__('child.no_matching_children'));
        $this->assertSame(0, $search->viewData('children')->total());
        $results = $this->get(route('parent.results.index', $query))->assertOk()->assertSee('parent-term-scores', false)
            ->assertDontSee('UnrelatedChild')->assertDontSee('97%');
        $domainColor = config('kidlink.theme.brand.green');
        $results->assertSee('stroke="'.$domainColor.'"', false);
        $this->assertSame($domainColor, $results->viewData('assessment')['chart']['columns'][0]['color']);
        $this->assertSame($inside->id, $results->viewData('assessment')['evaluation']->id);
        $this->assertSame([11, null, null, null, null, null, null], $results->viewData('assessment')['terms']->first()['values']);
        $this->get(route('parent.attendance.index', $query))->assertOk()->assertViewHas('total', 0)->assertDontSee('09:37');
        $this->get(route('parent.children.index'))->assertOk()->assertSee('LinkedSibling')->assertDontSee('UnrelatedChild');
        $this->get(route('parent.children.show', $child))->assertOk()->assertSee(__('profiling.primary_guardian'))->assertDontSee('UnrelatedGuardian');
        $this->get(route('parent.children.show', $foreign))->assertForbidden();
        $this->get(route('parent.milestones.index', $query))->assertNotFound();
        $this->get(route('parent.interventions.index', $query))->assertNotFound();

        $this->actingAs($section->teacher)->get(route('parent.dashboard'))->assertForbidden();
    }

    // Distinguishes achieved, credited, absent and unadministered items in the official checklist.
    public function test_milestone_cards_render_the_published_checklist_marks(): void
    {
        [$parent, $child] = $this->family();
        $evaluation = $this->storedEccdEvaluation($child);
        $domain = EccdDomain::where('instrument', $evaluation->instrument)->where('key', 'gross_motor')->firstOrFail();
        $items = $domain->items()->limit(4)->get();
        foreach ([Mark::Present, Mark::CreditedSkip, Mark::Absent, Mark::NotAdministered] as $index => $mark) {
            $evaluation->marks()->create(['item_id' => $items[$index]->id, 'mark' => $mark, 'comment' => $mark === Mark::Absent ? 'Observed during assessment.' : null]);
        }
        $this->storedEccdDomain($child, 'Gross Motor', scaled: 10, evaluation: $evaluation);

        $this->actingAs($parent)->get(route('parent.milestones.index'))->assertOk()->assertSeeInOrder([
            'data-milestone-achieved="true"', e($items[0]->text),
            'data-milestone-achieved="true"', e($items[1]->text),
            'data-milestone-achieved="false"', e($items[2]->text),
            'data-milestone-achieved="false"', e($items[3]->text),
        ], false);
    }

    // Pages scored game results and keeps the selected child and game filter in the navigation.
    public function test_game_history_paginates_without_truncating_the_summary(): void
    {
        config(['kidlink.parent.score_page_size' => 1]);
        [$parent, $child] = $this->family();
        $this->game($child, 'letters', 81, '2026-07-01');
        $otherLevel = $child->gameScores()->firstOrFail()->replicate();
        $otherLevel->level = 2;
        $otherLevel->percentage = 91;
        $otherLevel->updated_at = '2026-07-02';
        $otherLevel->save();
        $query = ['child_id' => $child->id, 'game' => 'letters'];

        $page = $this->actingAs($parent)->withCookie('kidlink_device_token', 'parent-r15-pagination')
            ->get(route('parent.results.index', $query))->assertOk()
            ->assertSee('rel="next"', false)->assertSee('91%');
        $this->assertSame(2, $page->viewData('history')->total());
        $this->assertSame(86, (int) $page->viewData('stats')->average);
        $next = $this->get(route('parent.results.index', $query + ['games_page' => 2]))->assertOk();
        $this->assertSame(81, $next->viewData('history')->items()[0]['accuracy']);
    }

    // Keeps linked-child pages usable before any attendance, assessment or game result exists.
    public function test_parent_pages_render_their_empty_states(): void
    {
        [$parent, $child] = $this->family();
        $this->actingAs($parent)->withCookie('kidlink_device_token', 'parent-r15-empty');

        $this->get(route('parent.dashboard'))->assertOk()->assertSee(__('parent_ui.not_recorded'))->assertSee(__('parent_ui.not_assessed'));
        $this->get(route('parent.results.index'))->assertOk()->assertSee(__('eccd_checklist.no_finalized'))
            ->assertSee(__('parent_ui.no_game_scores', ['name' => $child->first_name]));
        $this->get(route('parent.attendance.index'))->assertOk()->assertSee(__('parent_ui.no_attendance_month'));
        $this->get(route('parent.milestones.index'))->assertOk()->assertSee(__('eccd_checklist.no_finalized'));
        $this->get(route('parent.children.index'))->assertOk()->assertSee(__('parent_ui.classroom_details'))->assertSee(__('eccd_checklist.no_finalized'));
        $this->get(route('parent.details.edit'))->assertOk()->assertSee(__('parent_ui.save_changes'));
        $this->get(route('parent.interventions.index', ['child_id' => $child->id]))->assertOk()->assertSee(__('interventions.empty'));
        $this->get(route('notifications.index'))->assertOk()->assertSee(__('notifications.empty'));
        $this->get(route('notifications.settings.edit'))->assertOk()->assertSee(__('parent_ui.save_preferences'));
    }

    // Creates an isolated linked family using the repository's user and student factories.
    private function family(): array
    {
        $parent = User::factory()->create();
        $worker = User::factory()->create(['role' => 'teacher']);
        $section = $this->section($this->createActiveSchoolYear(), $worker);
        $child = Student::factory()->create(['teacher_id' => $worker->id]);
        $this->linkGuardian($child, $parent);

        return [$parent, $child, $section];
    }

    // Stores a day on a submitted or draft sheet with an optional recorded arrival.
    private function mark(Student $child, Section $section, string $date, AttendanceStatus $mark, SheetStatus $status = SheetStatus::Submitted, ?string $arrival = null): void
    {
        $submitted = $status === SheetStatus::Submitted;
        $sheet = AttendanceSheet::create([
            'school_year_id' => $section->school_year_id, 'section_id' => $section->id, 'date' => $date,
            'status' => $status, 'submitted_at' => $submitted ? now() : null, 'submitted_by' => $submitted ? $section->teacher_id : null,
        ]);
        Attendance::create([
            'student_id' => $child->id, 'attendance_sheet_id' => $sheet->id, 'date' => $date,
            'status' => $mark->value, 'marked_by' => $section->teacher_id, 'arrival_time' => $arrival,
        ]);
    }

    // Stores a scored stage with a known chronological order.
    private function game(Student $child, string $slug, int $accuracy, string $date): void
    {
        $result = new GameScore([
            'student_id' => $child->id, 'game_type' => $slug, 'level' => 1,
            'score' => $accuracy, 'total' => 100, 'percentage' => $accuracy, 'created_at' => $date,
        ]);
        $result->updated_at = $date;
        $result->save();
    }
}
