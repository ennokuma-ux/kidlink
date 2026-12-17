<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\SchoolYear\CenterSettings;
use App\Support\SectionPlacement;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class RevisionR1Test extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Checks that the retired enrollment endpoints return 404 and their storage is available.
    public function test_removed_enrollment_pages_return_404(): void
    {
        $this->actingAs($this->account('super_admin'));
        $batch = '0f860742-1111-4111-8111-45388d5a4ccc';
        foreach (['needs-review', 'import', 'import/template', "import/$batch"] as $path) {
            $this->get('/admin/enrollments/'.$path)->assertNotFound();
        }
        foreach (['import', "import/$batch/confirm"] as $path) {
            $this->post('/admin/enrollments/'.$path)->assertNotFound();
        }
        $this->assertTrue(Schema::hasTable('enrollment_imports'));
        $this->assertTrue(Schema::hasTable('enrollment_import_rows'));
    }

    // Checks the contact field in the create form and validates both new restrictions.
    public function test_create_account_requires_contact_and_refuses_the_super_admin_role(): void
    {
        $this->actingAs($this->account('super_admin'));
        $page = $this->get(route('admin.users.index'))->assertOk();
        $document = new DOMDocument;
        @$document->loadHTML($page->getContent());
        $form = new DOMXPath($document);
        $this->assertSame(1, $form->query('//input[@id="addContact"][@type="tel"][@required]')->length);
        $roles = $form->query('//select[@id="addRole"]/option/@value');
        $this->assertSame(['teacher', 'parent', 'student'], array_map(
            static fn (\DOMAttr $option): string => $option->value,
            iterator_to_array($roles),
        ));
        $fields = ['first_name' => 'Sam', 'last_name' => 'Reyes', 'email' => 'sam@example.test', 'password' => 'test-password'];

        $this->postJson(route('admin.users.store'), $fields + ['role' => 'super_admin', 'contact' => '09170000000'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson(route('admin.users.store'), $fields + ['role' => 'teacher'])
            ->assertUnprocessable()->assertJsonValidationErrors('contact');
        $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
        $this->post(route('admin.users.store'), $fields + ['role' => 'teacher', 'contact' => '09170000000'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $fields['email'], 'contact' => '09170000000']);
    }

    // Checks that request cards render labeled primary and danger actions.
    public function test_account_review_buttons_use_primary_and_danger_tokens(): void
    {
        AccountRequest::create([
            'requested_by' => $this->account('teacher')->id, 'role' => 'parent', 'first_name' => 'Ana',
            'last_name' => 'Reyes', 'status' => 'pending',
        ]);

        $this->actingAs($this->account('super_admin'))->get(route('admin.account-requests.index'))->assertOk()
            ->assertSee(route('admin.account-requests.approve', AccountRequest::sole()))
            ->assertSeeInOrder(['bg-kl-primary text-kl-on-primary', __('account_review.approve')], false)
            ->assertSeeInOrder(['bg-kl-danger-container text-kl-on-danger-container', __('account_review.reject')], false);
    }

    // Refuses all three Child Mode entry points for both administrative roles and checks the enrollment summary.
    public function test_only_parents_and_cdws_can_open_child_mode(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);

        $admin = $this->account('super_admin');
        $legacyAdmin = (clone $admin)->forceFill(['role' => 'admin']);
        foreach ([$legacyAdmin, $admin] as $viewer) {
            $this->actingAs($viewer);
            $this->getJson(route('child-mode.accounts'))->assertForbidden();
            $this->postJson(route('child-mode.enter', $child))->assertForbidden();
            $this->postJson(route('child-mode.set'), ['student_id' => $child->id])->assertForbidden();
        }
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('data-accounts-url', false)->assertDontSee(route('admin.eccd.index'))
            ->assertSee(__('admin_revision.enrolled_children'))->assertViewHas('enrolledCount', 0);

        foreach ([$worker, $parent] as $adult) {
            $this->actingAs($adult)->getJson(route('child-mode.accounts'))->assertOk()->assertJsonPath('accounts.0.id', $child->id);
            $this->postJson(route('child-mode.set'), ['student_id' => $child->id])->assertOk();
        }
    }

    // Allows Super Admin history and finalized results while keeping assessment work with the CDW.
    public function test_super_admin_can_read_finalized_results_but_cannot_conduct_an_evaluation(): void
    {
        $this->createActiveSchoolYear();
        $child = $this->child($this->account('teacher'));
        $published = $this->storedEccdEvaluation($child);
        $draft = $this->storedEccdEvaluation($child, ['sequence' => 2, 'status' => EvaluationStatus::Draft]);

        $this->actingAs($this->account('super_admin'))->get(route('children.eccd', $child))->assertOk()
            ->assertSee(route('eccd.evaluations.results', $published))->assertDontSee(route('children.eccd.create', $child));
        $this->get(route('eccd.evaluations.results', $published))->assertOk();
        $this->get(route('eccd.evaluations.print', $published))->assertOk();
        $this->get(route('eccd.evaluations.results', $draft))->assertForbidden();
        $this->get(route('children.eccd.create', $child))->assertForbidden();
        $this->postJson(route('children.eccd.store', $child))->assertForbidden();
        $this->get(route('eccd.evaluations.checklist', $draft))->assertForbidden();
        $this->putJson(route('eccd.evaluations.mark', [$draft, 1]))->assertForbidden();
        $this->postJson(route('eccd.evaluations.finalize', $draft))->assertForbidden();
    }

    // Checks the official logo and favicon across every app layout and a child game.
    public function test_every_layout_uses_the_official_team_logo_and_favicon(): void
    {
        $logo = asset('assets/images/kidlink-logo.png');
        $icon = asset('assets/images/favicon-32.png');
        $this->get(route('login'))->assertOk()->assertSee($logo)->assertSee($icon);
        $this->get(route('home'))->assertOk()->assertSee($logo)->assertSee($icon);
        foreach (['super_admin' => 'admin.dashboard', 'teacher' => 'teacher.dashboard', 'parent' => 'parent.dashboard'] as $role => $route) {
            $this->actingAs($this->account($role))->get(route($route))->assertOk()->assertSee($logo)->assertSee($icon);
        }
        $this->get(route('announcements.index'))->assertOk()->assertSee($logo)->assertSee($icon);

        $login = $this->account('student');
        $child = $this->child($this->account('teacher'), $login);
        $this->assignCatalogGames($child);
        $this->actingAs($login)->get(route('student.home'))->assertOk()->assertSee($logo)->assertSee($icon);
        $this->get(route('student.games.letters.stage-select'))->assertOk()->assertSee($icon)
            ->assertSee('css/kidlink-pages.css', false);
        $this->assertStringContainsString('background:rgb(var(--kl-surface-muted))', file_get_contents(public_path('css/kidlink-pages.css')));
        $this->assertSame([512, 404], array_slice(getimagesize(public_path('assets/images/kidlink-logo.png')), 0, 2));
        $this->assertSame([32, 32], array_slice(getimagesize(public_path('assets/images/favicon-32.png')), 0, 2));
    }

    // Checks that a real unread notice produces a dark bell with an accent badge.
    public function test_unread_bell_renders_with_the_accent_token(): void
    {
        $admin = $this->account('super_admin');
        $notice = NotificationType::SchoolYearActivated->notice(
            ['year' => '2026-2027'], 'admin.school-years.index', [], 'calendar', 'school_year', 1, 'r1-year',
        );
        $delivery = app(NotificationDelivery::class);
        $delivery->insert([$delivery->row($notice, $admin->id)]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-unread-count="1"', false)
            ->assertSee('bg-kl-primary px-1.5 py-0.5 font-mono text-xs font-bold text-kl-on-primary">1</span>', false)
            ->assertSee('data-bell-shine', false);
    }

    // Verifies the exact R4 month boundaries for placement and the two analytics buckets.
    public function test_calendar_month_age_bounds_drive_placement_and_analytics(): void
    {
        $this->travelTo(today()->setDate(2026, 12, 3));
        $this->assertSame([24, 59], app(CenterSettings::class)->enrollmentAgeRangeMonths());
        $worker = $this->account('teacher');
        [$youngerLabel, $olderLabel] = array_keys(SectionPlacement::ranges());
        foreach ([23 => null, 24 => $youngerLabel, 35 => $youngerLabel, 36 => $olderLabel,
            47 => $olderLabel, 48 => $olderLabel, 59 => $olderLabel, 60 => null] as $months => $group) {
            $birth = today()->subMonthsNoOverflow($months)->toDateString();
            $this->assertSame($group, SectionPlacement::forDateOfBirth($birth));
            $this->child($worker, attributes: ['date_of_birth' => $birth, 'class_name' => $group]);
        }
        $this->child($worker, attributes: ['date_of_birth' => today()->subMonthsNoOverflow(48)->toDateString(), 'class_name' => $olderLabel]);
        $this->actingAs($worker)->get(route('teacher.dashboard', ['scope' => 'all']))->assertOk()
            ->assertViewHas('ageDistribution', [__('age_groups.younger') => 2, __('age_groups.older') => 5])
            ->assertDontSee('enrollTrendChart', false);
        $this->actingAs($this->account('super_admin'))->get(route('admin.analytics.index', ['scope' => 'all']))->assertOk()
            ->assertDontSee('enrollmentChart', false)->assertDontSee('Active Enrolments');
    }

    // Scans rendered source and translations for the retired center labels.
    public function test_old_center_labels_are_absent_from_views_and_translations(): void
    {
        foreach ((new Finder)->files()->in([resource_path('views'), lang_path()])->name('*.php') as $file) {
            $this->assertDoesNotMatchRegularExpression('/\b(?:1-3|4-5) years old\b/i', $file->getContents(), $file->getRelativePathname());
        }
    }

    // Checks a migration round trip with existing canonical labels and a section name collision.
    public function test_age_label_migration_restores_only_the_rows_it_changed(): void
    {
        $migration = require database_path('migrations/2026_12_03_000008_rename_center_age_groups.php');
        $migration->down();
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $younger = $this->child(attributes: ['class_name' => '1-3 years old']);
        $existing = $this->child(attributes: ['class_name' => '2-3 years old']);
        $legacySection = $this->section($year, $worker, ['name' => '1-3 years old', 'age_min_months' => 12, 'age_max_months' => 47]);
        $existingSection = $this->section($year, $worker, ['name' => '2-3 years old', 'age_min_months' => 24, 'age_max_months' => 47]);
        $request = AccountRequest::create([
            'requested_by' => $worker->id, 'role' => 'student', 'first_name' => 'Mia', 'last_name' => 'Reyes',
            'class_name' => '4-5 years old', 'status' => 'pending',
        ]);
        $assignment = StudentGameAssignment::create([
            'teacher_id' => $worker->id, 'assigned_by' => $worker->id, 'class_name' => '4-5 years old', 'game_slug' => 'letters',
        ]);

        $migration->up();
        $this->assertSame('2-3 years old', $younger->fresh()->class_name);
        $this->assertSame('4 years to 4 years 11 months', $request->fresh()->class_name);
        $this->assertSame('4 years to 4 years 11 months', $assignment->fresh()->class_name);
        $this->assertSame('2-3 years old'.' ('.$legacySection->id.')', $legacySection->fresh()->name);
        $this->assertSame(24, $legacySection->fresh()->age_min_months);

        $migration->down();
        $this->assertSame('1-3 years old', $younger->fresh()->class_name);
        $this->assertSame('4-5 years old', $request->fresh()->class_name);
        $this->assertSame('4-5 years old', $assignment->fresh()->class_name);
        $this->assertSame('1-3 years old', $legacySection->fresh()->name);
        $this->assertSame(12, $legacySection->fresh()->age_min_months);
        $this->assertSame('2-3 years old', $existing->fresh()->class_name);
        $this->assertSame('2-3 years old', $existingSection->fresh()->name);
        $this->assertFalse(Schema::hasTable('center_age_group_rename_backup'));
        $migration->up();
    }
}
