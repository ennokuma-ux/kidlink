<?php

namespace Tests\Feature;

use App\Models\GameScore;
use App\Models\Student;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

final class RevisionR9AnalyticsPaginationTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Shows one child card with all three rule names and pages by child in both roles.
    public function test_staff_recommendation_lists_page_children(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.expert.page_size' => 1, 'kidlink.records.page_size' => 1]);
        $first = $this->enrolledChild(attributes: ['first_name' => 'Lia']);
        $second = $this->enrolledChild(attributes: ['first_name' => 'Nico']);
        $this->recommend($first, 'ECCD-01', 'Motor skills plan');
        $this->recommend($first, 'ATT-01', 'Check recent absences', Severity::Medium);
        $this->recommend($first, 'GAME-01', 'Practice letter sounds', Severity::Medium);
        $this->recommend($second, 'ATT-01', 'Review attendance', Severity::Low);

        foreach (['teacher' => $this->worker, 'admin' => $this->account('super_admin')] as $role => $actor) {
            $route = $role.'.recommendations.index';
            $page = $this->actingAs($actor)->get(route($route))->assertOk()
                ->assertSeeInOrder(['data-recommendation-child="'.$first->id.'"', 'Motor skills plan', 'Practice letter sounds', 'Check recent absences'], false)
                ->assertSee($this->section->display_name)->assertSee('3 recommendations')->assertSee('1 high, 2 medium')
                ->assertSee('3 pending')->assertDontSee($second->name);
            $this->assertSame(1, substr_count($page->getContent(), 'data-recommendation-child="'.$first->id.'"'));
            $this->assertSame(1, substr_count($page->getContent(), '>'.$first->name.'</h2>'));
            $this->assertSame(2, $page->viewData('recommendations')->total());

            $pageTwo = $this->get(route($route, ['page' => 2]))->assertOk()->assertSee($second->name)->assertDontSee($first->name);
            $this->assertSame(2, $pageTwo->viewData('recommendations')->currentPage());
        }
    }

    // Applies filters to group counts and items while allowing a child to expand all matching items.
    public function test_group_preview_and_counts_use_the_same_filters(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.expert.group_item_limit' => 1]);
        $younger = '2-3 years old';
        $child = $this->enrolledChild(attributes: ['date_of_birth' => Student::dateOfBirthForSection($younger)]);
        $older = $this->enrolledChild(attributes: ['first_name' => 'Older']);
        $this->recommend($child, 'ATT-01', 'First attendance note');
        $this->recommend($child, 'ATT-02', 'Second attendance note');
        $this->recommend($child, 'GAME-01', 'Hidden game note');
        $this->recommend($child, 'ATT-01', 'Medium attendance note', Severity::Medium, RecommendationStatus::Dismissed);
        $this->recommend($child, 'ATT-02', 'Past attendance note', status: RecommendationStatus::Accepted, evaluation: 71);
        $this->recommend($older, 'ATT-01', 'Older child note');

        $route = 'teacher.recommendations.index';
        $filters = ['severity' => 'high', 'category' => 'attendance', 'age_group' => $younger];
        $allForChild = route($route, ['student' => $child->id] + $filters);
        $grouped = $this->get(route($route, $filters))->assertOk()->assertSee('2 recommendations')
            ->assertSee('2 high')->assertSee('2 pending')->assertSee('Second attendance note')
            ->assertSee('View all 2 for this child')->assertSee($allForChild)->assertDontSee('First attendance note')
            ->assertDontSee('Older child note')->assertDontSee('Hidden game note')->assertDontSee('Past attendance note');
        $this->assertSame(1, $grouped->viewData('recommendations')->total());
        $individual = $this->get($allForChild)->assertOk()->assertSee('First attendance note')->assertSee('Second attendance note')
            ->assertDontSee('View all 2 for this child');
        $this->assertSame(2, $individual->viewData('recommendations')->total());
        $this->assertCount(1, $individual->viewData('groups'));

        $this->get(route($route, ['tab' => 'history'] + $filters))->assertOk()->assertSee('Past attendance note')
            ->assertSee('1 accepted')->assertDontSee('Second attendance note')->assertDontSee('Medium attendance note');
        $this->get(route($route, ['evaluation' => 71, 'status' => 'accepted']))->assertOk()
            ->assertSee('Past attendance note')->assertDontSee('Second attendance note');
    }

    // Keeps the pending-first order for evaluation-linked groups and pages items for one child.
    public function test_evaluation_groups_rank_pending_before_reviewed_children(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.records.page_size' => 1, 'kidlink.expert.group_item_limit' => 1]);
        $pending = $this->enrolledChild(attributes: ['first_name' => 'Lia']);
        $reviewed = $this->enrolledChild(attributes: ['first_name' => 'Nico']);
        $this->recommend($pending, 'ATT-01', 'Active review', Severity::Low, evaluation: 71);
        $this->recommend($pending, 'ATT-02', 'Previous review', Severity::High, RecommendationStatus::Accepted, 71);
        $this->recommend($reviewed, 'ATT-01', 'Other review', Severity::High, RecommendationStatus::Accepted, 71);
        $route = 'teacher.recommendations.index';

        $grouped = $this->get(route($route, ['evaluation' => 71]))->assertOk()
            ->assertSee($pending->name)->assertSee('Active review')->assertDontSee('Previous review')->assertDontSee($reviewed->name);
        $this->assertSame(2, $grouped->viewData('recommendations')->total());

        $first = $this->get(route($route, ['student' => $pending->id, 'evaluation' => 71]))->assertOk()
            ->assertSee('2 recommendations')->assertSeeInOrder(['1 pending', '1 accepted'])->assertSee('Active review');
        $items = $first->viewData('recommendations');
        $this->assertSame(2, $items->total());
        $this->get($items->nextPageUrl())->assertOk()->assertSee('2 recommendations')->assertSee('Previous review')
            ->assertDontSee('Active review');
    }

    // Keeps both review forms on a child group and enforces decisions and child access.
    public function test_cdw_can_review_group_items_within_their_assignment(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $other = $this->child($this->account('teacher'), attributes: ['first_name' => 'Private']);
        $accept = $this->recommend($child, 'ATT-01', 'Acceptable action');
        $dismiss = $this->recommend($child, 'ATT-02', 'Dismissible action');
        $private = $this->recommend($other, 'ATT-01', 'Private action');
        $route = 'teacher.recommendations.index';

        $this->get(route($route))->assertOk()->assertSee('data-recommendation-child="'.$child->id.'"', false)
            ->assertSee('action="'.route('teacher.recommendations.accept', $accept).'"', false)
            ->assertSee('action="'.route('teacher.recommendations.dismiss', $dismiss).'"', false)
            ->assertDontSee('Private action');
        $this->get(route($route, ['student' => $other->id]))->assertOk()->assertDontSee($other->name);
        $this->getJson(route($route, ['severity' => 'invalid']))->assertJsonValidationErrors('severity');
        $this->post(route('teacher.recommendations.accept', $private))->assertForbidden();
        $this->post(route('teacher.recommendations.dismiss', $dismiss))->assertSessionHasErrors('review_note');
        $this->post(route('teacher.recommendations.dismiss', $dismiss), ['review_note' => 'Already addressed'])->assertSessionHasNoErrors();
        $this->post(route('teacher.recommendations.accept', $accept), ['share' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(RecommendationStatus::Accepted, $accept->refresh()->status);
        $this->assertSame(RecommendationStatus::Dismissed, $dismiss->refresh()->status);
        $this->get(route($route, ['tab' => 'history']))->assertOk()
            ->assertSee(route('teacher.recommendations.share', $accept))
            ->assertSee(route('teacher.recommendations.follow-up', $accept))->assertSee(__('expert.history'));

        $this->actingAs($this->account('parent'))->get(route($route))->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get(route('admin.recommendations.index'))->assertOk()
            ->assertSee('Private action')->assertDontSee(route('teacher.recommendations.accept', $private));
    }

    // Renders a child-ranked recommendations panel in each dashboard and pages active-year groups.
    public function test_dashboard_panels_group_pending_recommendations_by_child(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.expert.panel_page_size' => 1]);
        $first = $this->enrolledChild(attributes: ['first_name' => 'Lia']);
        $second = $this->enrolledChild(attributes: ['first_name' => 'Nico']);
        $foreign = $this->child($this->account('teacher'), attributes: ['first_name' => 'Other']);
        $closedYear = SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31',
            'status' => SchoolYearStatus::Closed]);
        $this->recommend($first, 'ECCD-01', 'Motor skills plan');
        $this->recommend($first, 'ATT-01', 'Absence plan', Severity::Medium);
        $this->recommend($first, 'GAME-01', 'Reviewed plan', status: RecommendationStatus::Accepted);
        $this->recommend($second, 'ATT-01', 'Follow attendance', Severity::Medium);
        $this->recommend($second, 'ECCD-01', 'Old plan')->update(['school_year_id' => $closedYear->id]);
        $this->recommend($foreign, 'ATT-01', 'Other worker plan', Severity::Low);

        foreach (['teacher' => $this->worker, 'admin' => $this->account('super_admin')] as $role => $actor) {
            $base = '/'.$role.'/analytics?scope=all&missing_page=2&att_mode=month';
            $firstPage = $this->actingAs($actor)->get($base)->assertOk()->assertSee('Motor skills plan')->assertSee('Absence plan')
                ->assertSee('data-intervention-child="'.$first->id.'"', false)->assertDontSee('Reviewed plan');
            $groups = $firstPage->viewData('recommendations');
            $this->assertSame($role === 'teacher' ? 2 : 3, $groups->total());
            $this->assertCount(2, $groups[0]['items']);
            $this->assertSame(1, substr_count($firstPage->getContent(), 'data-intervention-child="'.$first->id.'"'));
            $firstPage->assertSee($groups->nextPageUrl());
            $this->get($groups->nextPageUrl())->assertOk()->assertSee('Follow attendance')->assertDontSee('Motor skills plan')
                ->assertDontSee('Old plan')->assertDontSee('Other worker plan');
            $this->assertStringContainsString('missing_page=2', $groups->nextPageUrl());
            $this->assertSame(2, $firstPage->viewData('missingRecords')->currentPage());
        }
    }

    // Pages all five panels independently and preserves their filters in the in-place links.
    public function test_admin_analytics_links_keep_the_other_pages_and_filters(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.expert.panel_page_size' => 1, 'kidlink.analytics.caseload_page_size' => 1, 'kidlink.analytics.ranking_page_size' => 1]);
        $class = '2-3 years old';
        $zed = $this->enrolledChild(attributes: ['first_name' => 'Zed', 'class_name' => $class]);
        $other = $this->account('teacher');
        $ada = $this->child($other, attributes: ['first_name' => 'Ada', 'class_name' => $class]);
        $this->account('teacher')->update(['is_active' => false]);
        $this->child($this->worker, attributes: ['is_active' => false]);
        $this->recommend($zed, 'ATT-01', 'Zed plan');
        $this->recommend($ada, 'ATT-02', 'Ada plan', Severity::Medium);
        $this->play($zed, 90);
        $this->play($ada, 55);

        $route = 'admin.analytics.index';
        $filters = ['scope' => 'all', 'section' => $class, 'sort' => 'name', 'att_mode' => 'month', 'att_date' => '2026-06-10', 'student' => 999999];
        $first = $this->actingAs($this->account('super_admin'))->get(route($route, $filters))->assertOk();
        $this->assertSame([$ada->id], $first->viewData('topStudents')->pluck('student_id')->all());
        $this->assertSame(2, $first->viewData('teacherWorkload')[0]['students']);
        $this->assertSame(1, $first->viewData('teacherWorkload')[0]['active_students']);

        $panels = ['recommendations' => 'rec_page', 'missingRecords' => 'missing_page', 'teacherWorkload' => 'caseload_page',
            'topStudents' => 'top_page', 'needsSupport' => 'support_page'];
        $query = $filters + array_fill_keys($panels, 2);
        $second = $this->get(route($route, $query))->assertOk();
        $this->assertSame([$ada->id], $second->viewData('recommendations')->pluck('student.id')->all());
        $this->assertSame([$zed->id], $second->viewData('missingRecords')->pluck('id')->all());
        $this->assertSame([$other->id], $second->viewData('teacherWorkload')->pluck('teacher_id')->all());
        $this->assertSame(55, $second->viewData('teacherWorkload')[0]['avg_pct']);
        $this->assertSame([$zed->id], $second->viewData('topStudents')->pluck('student_id')->all());
        $this->assertSame([$zed->id], $second->viewData('needsSupport')->pluck('student_id')->all());
        $this->assertSame(90, $second->viewData('topStudents')[0]['games']['letters']);
        $this->assertSame($first->viewData('narration')['top'], $second->viewData('narration')['top']);

        $dom = new \DOMDocument;
        $dom->loadHTML($second->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        foreach ($panels as $variable => $pageName) {
            $pager = $second->viewData($variable);
            $this->assertSame($pageName, $pager->getPageName());
            $this->assertSame(2, $pager->currentPage());
            $this->assertSame(2, $pager->total());
            $previous = $pager->previousPageUrl();
            parse_str(parse_url($previous, PHP_URL_QUERY), $parameters);
            $this->assertEquals(array_replace($query, [$pageName => 1]), $parameters);
            $this->assertSame(1, $xpath->query('//*[@data-ajax-filter-scope]//a[@href="'.$previous.'"]')->length);
        }
    }

    // Searches and applies the age filter before paging active children in the admin chooser.
    public function test_admin_individual_chooser_pages_search_results(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.records.page_size' => 1]);
        $ageGroup = '2-3 years old';
        $birthday = Student::dateOfBirthForSection($ageGroup);
        foreach (['Ada', 'Bea'] as $name) {
            $this->enrolledChild(attributes: ['first_name' => $name, 'class_name' => $ageGroup, 'date_of_birth' => $birthday]);
        }
        $this->enrolledChild(attributes: ['first_name' => 'Older', 'class_name' => $ageGroup]);
        $this->enrolledChild(attributes: ['first_name' => 'Archived', 'date_of_birth' => $birthday, 'is_active' => false]);
        $this->enrolledChild(attributes: ['first_name' => 'Different', 'last_name' => 'Lee', 'date_of_birth' => $birthday]);
        $route = 'admin.analytics.index';
        $filters = ['q' => 'RIVERA', 'age_group' => $ageGroup, 'sort' => 'name'];

        $first = $this->actingAs($this->account('super_admin'))->get(route($route, $filters))->assertOk()->assertViewIs('admin.analytics-select')
            ->assertSee('name="q"', false)->assertSee('name="age_group"', false)->assertSee('Ada Rivera')->assertDontSee('Bea Rivera');
        $pager = $first->viewData('allStudents');
        $this->assertSame(2, $pager->total());
        $next = $pager->nextPageUrl();
        parse_str(parse_url($next, PHP_URL_QUERY), $parameters);
        $this->assertEquals($filters + ['page' => 2], $parameters);
        $first->assertSee($next);
        $second = $this->get($next)->assertOk()->assertSee('Bea Rivera')->assertDontSee('Ada Rivera')
            ->assertDontSee('Archived Rivera')->assertDontSee('Older Rivera')->assertDontSee('Different Lee');
        $this->assertSame(2, $second->viewData('allStudents')->currentPage());
        $this->getJson(route($route, ['age_group' => 'invalid']))->assertJsonValidationErrors('age_group');
        $this->actingAs($this->worker)->get(route($route))->assertForbidden();
    }

    // Stores a recommendation snapshot with a distinctive rule name for rendered assertions.
    private function recommend(Student $student, string $code, string $name, Severity $severity = Severity::High, RecommendationStatus $status = RecommendationStatus::Pending, ?int $evaluation = null): ExpertRecommendation
    {
        $rule = ExpertRule::query()->where('code', $code)->sole();
        $snapshot = array_replace($rule->snapshot(), ['name' => ['en' => $name], 'conditions' => ['all' => []]]);

        return ExpertRecommendation::create([
            'student_id' => $student->id, 'school_year_id' => $this->year->id, 'section_id' => $this->section->id,
            'rule_id' => $rule->id, 'rule_version' => $rule->version, 'rule_snapshot' => $snapshot,
            'severity' => $severity, 'status' => $status, 'trigger' => Trigger::Nightly,
            'facts_snapshot' => ['evaluation_ids' => $evaluation === null ? [] : [$evaluation]],
        ]);
    }

    // Records one game with a known accuracy for the ranking tables.
    private function play(Student $student, int $accuracy): void
    {
        GameScore::create(['student_id' => $student->id, 'game_type' => 'letters', 'level' => 1,
            'score' => $accuracy, 'total' => 100, 'mistakes' => 0]);
    }
}
