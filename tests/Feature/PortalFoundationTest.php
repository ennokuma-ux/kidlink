<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Notifications\Actions\PublishAnnouncement;
use App\Modules\Notifications\Enums\AnnouncementAudience;
use App\Modules\Profiling\Enums\AccountRequestStatus;
use App\Support\Navigation\BadgeCounts;
use App\Support\Navigation\PendingAccountRequests;
use App\Support\Navigation\PendingCorrections;
use App\Support\Navigation\PendingRecommendations;
use App\Support\Navigation\UnreadAnnouncements;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class PortalFoundationTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Opens each configured menu route and checks the corresponding current link.
    public function test_each_configured_navigation_route_is_reachable_by_its_role(): void
    {
        $this->startAttendanceDay();
        $parent = $this->account('parent');
        $child = $this->enrolledChild();
        $this->linkGuardian($child, $parent);
        $admin = $this->account('super_admin');
        $accounts = [
            'super_admin' => $admin,
            'teacher' => $this->worker,
            'parent' => $parent,
            'admin' => (clone $admin)->forceFill(['role' => 'admin']),
        ];
        $this->withCookie('kidlink_device_token', 'portal-navigation-device')->withCredentials();

        foreach (config('kidlink.navigation') as $role => $navigation) {
            $this->actingAs($accounts[$role]);
            foreach ($navigation['items'] as $item) {
                $this->assertTrue(Route::has($item['route']));
                $url = route($item['route']);
                $response = $this->get($url);
                if ($response->isRedirect()) {
                    $this->get($response->headers->get('Location'))->assertOk()->assertSee('data-app-shell', false);
                } else {
                    $response->assertOk();
                    $this->assertSame(1, $this->markup($response)->query(
                        "//*[@id='app-sidebar']//a[@aria-current='page' and @href='$url']"
                    )->length, $item['route']);
                }
            }
        }

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk();
        $this->get(route('teacher.recommendations.index'))->assertForbidden();
        $this->get(route('admin.account-requests.index'))->assertForbidden();
    }

    // Checks the Child Mode policy, the sidebar POST logout and that the language form left the header on all adult portals.
    public function test_header_honors_child_mode_roles_and_posts_logout(): void
    {
        $this->startAttendanceDay();
        $parent = $this->account('parent');
        $admin = $this->account('super_admin');
        $portals = [
            [$admin, 'admin.dashboard', false],
            [$this->worker, 'teacher.dashboard', true],
            [$parent, 'parent.details.edit', true],
        ];
        $logout = route('logout');
        $language = route('language.switch');

        foreach ($portals as [$actor, $routeName, $allowed]) {
            $response = $this->actingAs($actor)->get(route($routeName))->assertOk();
            $markup = $this->markup($response);
            $this->assertSame($allowed ? 1 : 0, $markup->query("//header[@data-app-header]//dialog[@id='child-mode-picker']")->length);
            $this->assertSame(0, $markup->query("//header[@data-app-header]//form[@method='POST' and @action='$logout']")->length);
            $this->assertSame(1, $markup->query("//aside[@id='app-sidebar']//form[@method='POST' and @action='$logout']//input[@name='_token']")->length);
            $this->assertSame(0, $markup->query("//header[@data-app-header]//form[@method='POST' and @action='$language']")->length);
        }

        $this->actingAs($admin)->get(route('child-mode.accounts'))->assertForbidden();
        config(['kidlink.child_mode.roles' => ['parent']]);
        $this->actingAs($this->worker)->get(route('teacher.accounts.index'))->assertOk()->assertDontSee('id="child-mode-picker"', false);
    }

    // Counts pending admin work once per badge, excludes reviewed rows and hides empty badges.
    public function test_admin_badges_use_one_count_each_and_hide_when_the_queue_is_empty(): void
    {
        $this->startAttendanceDay();
        $admin = $this->account('super_admin');
        foreach ([CorrectionStatus::Pending, CorrectionStatus::Rejected] as $status) {
            $record = $this->legacy($this->enrolledChild(), 'Absent');
            $record->corrections()->create([
                'status' => $status, 'from_status' => 'Absent', 'to_status' => 'Present',
                'reason' => 'Verified paper register', 'requested_by' => $this->worker->id,
            ]);
        }
        foreach ([AccountRequestStatus::Pending, AccountRequestStatus::Pending, AccountRequestStatus::Approved] as $status) {
            AccountRequest::create([
                'requested_by' => $this->worker->id, 'role' => 'parent', 'first_name' => 'Ana',
                'last_name' => 'Reyes', 'status' => $status->value,
            ]);
        }

        $counts = app(BadgeCounts::class);
        DB::enableQueryLog();
        try {
            for ($call = 0; $call < 2; $call++) {
                $this->assertSame(1, $counts->count(PendingCorrections::class, $admin));
                $this->assertSame(2, $counts->count(PendingAccountRequests::class, $admin));
            }
            $queries = DB::getQueryLog();
            $this->assertCount(2, $queries);
            foreach ($queries as $query) {
                $this->assertStringContainsString('count(*)', strtolower($query['query']));
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame(0, $counts->count(PendingCorrections::class, $this->worker));
        $this->assertSame(0, $counts->count(PendingAccountRequests::class, $this->worker));

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee('aria-label="1 pending"', false)->assertSee('aria-label="2 pending"', false);
        AccountRequest::where('status', AccountRequestStatus::Pending)->update(['status' => AccountRequestStatus::Rejected]);
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee('aria-label="2 pending"', false)->assertDontSee('aria-label="0 pending"', false);
    }

    // Uses the current CDW child assignment and excludes recommendations already reviewed.
    public function test_recommendation_badges_respect_the_workers_current_scope(): void
    {
        $this->startAttendanceDay();
        $other = $this->account('teacher');
        $otherSection = $this->section($this->year, $other, ['name' => 'Other section']);
        $movedChild = $this->enrolledChild($otherSection, ['teacher_id' => $this->worker->id]);
        $this->recommend($movedChild, RecommendationStatus::Pending, $otherSection->id);
        $this->recommend($this->enrolledChild(), RecommendationStatus::Pending, $this->section->id);
        $this->recommend($this->enrolledChild(), RecommendationStatus::Pending, $this->section->id);
        $this->recommend($this->enrolledChild(), RecommendationStatus::Dismissed, $this->section->id);

        $response = $this->actingAs($this->worker)->get(route('teacher.settings.index'))->assertOk()
            ->assertSee('aria-label="2 pending"', false)->assertDontSee('aria-label="3 pending"', false);
        $this->assertSame(1, $this->markup($response)->query("//*[@id='app-sidebar']//*[normalize-space()='Sunflowers']")->length);
        $this->actingAs($other)->get(route('teacher.settings.index'))->assertOk()
            ->assertSee('aria-label="1 pending"', false)->assertDontSee('aria-label="2 pending"', false);
        $this->assertSame(0, app(BadgeCounts::class)->count(PendingRecommendations::class, $this->account('parent')));
    }

    // Uses real read state and excludes notices for sections the parent can no longer see.
    public function test_parent_announcements_badge_follows_read_state_and_audience(): void
    {
        $this->startAttendanceDay();
        $parent = $this->account('parent');
        $child = $this->enrolledChild();
        $this->linkGuardian($child, $parent);
        $publish = app(PublishAnnouncement::class);
        $sectionPost = $publish->execute($this->worker, [
            'title' => 'Section notice', 'body' => 'For the current section.',
            'audience' => AnnouncementAudience::Section->value, 'section_id' => $this->section->id,
        ]);
        $publicPost = $publish->execute($this->worker, [
            'title' => 'Center notice', 'body' => 'For everyone.',
        ]);
        $response = $this->actingAs($parent)->get(route('parent.details.edit'))->assertOk()
            ->assertSee('aria-label="2 unread"', false);
        $this->assertSame(1, $this->markup($response)->query("//*[@id='app-sidebar']//*[normalize-space()='Parent · ".$child->name."']")->length);

        $otherSection = $this->section($this->year, $this->account('teacher'), ['name' => 'Another section']);
        $child->enrollments()->update(['section_id' => $otherSection->id]);
        $this->get(route('parent.details.edit'))->assertOk()
            ->assertSee('aria-label="1 unread"', false)->assertDontSee('aria-label="2 unread"', false);
        $this->get(route('announcements.show', $sectionPost))->assertNotFound();
        $this->get(route('announcements.show', $publicPost))->assertOk()
            ->assertDontSee('aria-label="1 unread"', false);
        $this->assertSame(0, app(BadgeCounts::class)->count(UnreadAnnouncements::class, $this->worker));
    }

    // Stores a recommendation in the child's section using a real seeded expert rule.
    private function recommend(Student $student, RecommendationStatus $status, int $sectionId): void
    {
        $rule = ExpertRule::where('code', 'ECCD-01')->sole();
        ExpertRecommendation::create([
            'student_id' => $student->id, 'school_year_id' => $this->year->id, 'section_id' => $sectionId,
            'rule_id' => $rule->id, 'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(),
            'facts_snapshot' => [], 'severity' => $rule->severity, 'status' => $status, 'trigger' => Trigger::Nightly,
        ]);
    }

    // Parses the rendered portal so assertions can target a specific landmark.
    private function markup(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());

        return new DOMXPath($document);
    }
}
