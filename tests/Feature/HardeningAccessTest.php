<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class HardeningAccessTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Requires the adult password, limits guesses, and restores the original account after verification.
    public function test_child_mode_exit_requires_the_adults_password_and_rate_limits_attempts(): void
    {
        $this->freezeTime();
        config(['kidlink.child_mode.exit_attempts' => 2, 'kidlink.child_mode.exit_decay_seconds' => 60]);
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $this->actingAs($worker)->post(route('child-mode.enter', $child))->assertRedirectToRoute('student.home');
        $login = $child->fresh()->user;

        $this->get(route('child-mode.exit-form'))->assertOk()->assertSee('theme-child', false)
            ->assertSee('type="password"', false)->assertDontSee($worker->email)->assertDontSee('kidlink-test-password');
        $this->post(route('child-mode.exit'))->assertRedirectToRoute('child-mode.exit-form')->assertSessionHasErrors('password');
        $this->assertAuthenticatedAs($login);
        $this->get(route('teacher.dashboard'))->assertForbidden();

        $this->postJson(route('child-mode.exit'), ['password' => 'wrong-one'])->assertUnprocessable();
        $this->postJson(route('child-mode.exit'), ['password' => 'wrong-two'])->assertUnprocessable();
        $this->postJson(route('child-mode.exit'), ['password' => 'kidlink-test-password'])
            ->assertUnprocessable()->assertJsonPath('errors.password.0', __('hardening.exit_rate_limited', ['seconds' => 60]));
        $this->assertAuthenticatedAs($login);

        $this->travel(61)->seconds();
        $this->post(route('child-mode.exit'), ['password' => 'kidlink-test-password'])
            ->assertRedirectToRoute('teacher.dashboard')->assertSessionMissing('parent_user_id');
        $this->assertAuthenticatedAs($worker);
    }

    // Requires the password change even when a parent makes an authenticated API request.
    public function test_parent_api_access_requires_replacing_the_temporary_password(): void
    {
        $parent = $this->account('parent');
        $parent->update(['must_change_password' => true]);
        Sanctum::actingAs($parent);
        $this->getJson('/api/user')->assertRedirectToRoute('parent.password.edit');

        $parent->update(['must_change_password' => false]);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('id', $parent->id);
    }

    // Keeps full sign-out available without using the adult credential.
    public function test_child_mode_can_log_out_completely_without_a_password(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $this->actingAs($worker)->post(route('child-mode.enter', $child))->assertRedirectToRoute('student.home');

        $this->post(route('logout'))->assertRedirect()->assertSessionMissing('parent_user_id');
        $this->assertGuest();
        $this->get(route('teacher.dashboard'))->assertRedirectToRoute('login');
    }

    // Generates distinct temporary parent passwords from both creation and approval and flashes each once.
    public function test_parent_accounts_never_receive_a_shared_default_password(): void
    {
        $admin = $this->account('super_admin');
        $worker = $this->account('teacher');
        $firstEmail = 'first-parent@example.test';
        $secondEmail = 'second-parent@example.test';
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'contact' => '09170000000',
            'role' => 'parent', 'first_name' => 'First', 'last_name' => 'Parent', 'email' => $firstEmail,
        ])->assertSessionHas('generated_credentials.email', $firstEmail);
        $firstPassword = session('generated_credentials.password');
        $this->assertTrue(Hash::check($firstPassword, User::where('email', $firstEmail)->sole()->password));
        $this->get(route('admin.users.index'))->assertOk()->assertSee($firstPassword);
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee($firstPassword);

        $pending = AccountRequest::create([
            'role' => 'parent', 'first_name' => 'Second', 'last_name' => 'Parent', 'email' => $secondEmail,
            'status' => 'pending', 'requested_by' => $worker->id, 'password' => Hash::make('password123'),
        ]);
        $this->post(route('admin.account-requests.approve', $pending))->assertSessionHas('generated_credentials.email', $secondEmail);
        $secondPassword = session('generated_credentials.password');
        $this->assertNotSame('password123', $firstPassword);
        $this->assertNotSame('password123', $secondPassword);
        $this->assertNotSame($firstPassword, $secondPassword);
        $parent = User::where('email', $secondEmail)->sole();
        $this->assertTrue(Hash::check($secondPassword, $parent->password));
        $this->assertTrue($parent->must_change_password);
        $this->get(route('admin.account-requests.index'))->assertOk()->assertSee($secondPassword);
        $this->get(route('admin.account-requests.index'))->assertOk()->assertDontSee($secondPassword);
    }

    // Blocks direct parent pages, shared routes, and Child Mode until the temporary password changes.
    public function test_must_change_password_is_enforced_on_parent_and_shared_routes(): void
    {
        $parent = $this->account('parent');
        $parent->update(['must_change_password' => true]);
        $child = $this->child();
        $this->linkGuardian($child, $parent);
        $this->post(route('login'), ['email' => $parent->email, 'password' => 'kidlink-test-password'])
            ->assertRedirectToRoute('parent.password.edit');
        $this->get(route('parent.password.edit'))->assertOk()->assertSee(__('hardening.set_password'));

        foreach ([route('parent.dashboard'), route('parent.children.show', $child), route('children.photo', $child), route('announcements.index'), route('child-mode.accounts')] as $url) {
            $this->get($url)->assertRedirectToRoute('parent.password.edit');
        }
        $this->post(route('child-mode.enter', $child))->assertRedirectToRoute('parent.password.edit');
        $this->put(route('parent.details.update'), [])->assertRedirectToRoute('parent.password.edit');
        $this->postJson(route('parent.password.initial'), [
            'password' => 'kidlink-test-password', 'password_confirmation' => 'kidlink-test-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->post(route('parent.password.initial'), [
            'password' => 'private-password', 'password_confirmation' => 'private-password',
        ])->assertRedirectToRoute('parent.dashboard');
        $this->assertFalse($parent->fresh()->must_change_password);
        $this->get(route('parent.dashboard'))->assertOk();
        $this->postJson(route('parent.password.initial'), [
            'password' => 'another-password', 'password_confirmation' => 'another-password',
        ])->assertForbidden();
    }

    // Flags legacy default hashes and retains that requirement when the migration rolls back.
    public function test_shared_default_migration_only_flags_parents_still_using_it(): void
    {
        $old = $this->account('parent');
        $old->update(['password' => $hash = Hash::make('password123')]);
        $different = $this->account('parent');
        $worker = $this->account('teacher');
        $worker->update(['password' => $hash]);

        $migration = require database_path('migrations/2026_12_03_000001_flag_shared_parent_passwords.php');
        $migration->up();
        $migration->down();

        $this->assertTrue($old->fresh()->must_change_password);
        $this->assertSame($hash, $old->fresh()->password);
        $this->assertFalse($different->fresh()->must_change_password);
        $this->assertFalse($worker->fresh()->must_change_password);
    }

    // Displays only in-scope families and forbids toggling accounts shared across CDWs.
    public function test_cdw_accounts_scope_parent_families_and_authorize_archive_and_restore(): void
    {
        $worker = $this->account('teacher');
        $other = $this->account('teacher');
        $ownChild = $this->child($worker, attributes: ['first_name' => 'OnlyMine']);
        $outsideChild = $this->child($other, attributes: ['first_name' => 'OtherRoster']);
        $shared = $this->account('parent');
        $solo = $this->account('parent');
        $unrelated = $this->account('parent');
        $guardian = $this->linkGuardian($ownChild, $shared);
        $outsideChild->guardians()->attach($guardian->id, ['relationship' => 'mother']);
        $ownChild->update(['parent_id' => $solo->id]);
        $outsideChild->parents()->attach($unrelated);

        $this->actingAs($worker)->get(route('teacher.accounts.index', ['view' => 'parents']))->assertOk()
            ->assertSee($shared->email)->assertSee($solo->email)->assertSee($ownChild->name)
            ->assertDontSee($outsideChild->name)->assertDontSee($unrelated->email);

        $this->put(route('teacher.accounts.parent.toggle', $shared))->assertForbidden();
        $this->put(route('teacher.accounts.parent.toggle', $unrelated))->assertForbidden();
        $this->put(route('teacher.accounts.parent.toggle', $solo))->assertRedirectToRoute('teacher.accounts.index');
        $this->assertFalse($solo->fresh()->is_active);
        $this->put(route('teacher.accounts.parent.toggle', $solo))->assertRedirectToRoute('teacher.accounts.index');
        $this->assertTrue($solo->fresh()->is_active);

        $this->actingAs($this->account('super_admin'))->put(route('admin.users.archive', $shared))->assertRedirectToRoute('admin.users.index');
        $this->actingAs($worker)->put(route('teacher.accounts.parent.toggle', $shared))->assertForbidden();
        $this->assertFalse($shared->fresh()->is_active);
    }

    // Applies a section reassignment to profiles, photos, ECCD, and the picker despite an old projection.
    public function test_child_access_follows_active_section_reassignment_and_audits_the_projection(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $unplaced = $this->enrolledChild();
        $unplaced->enrollments()->update(['section_id' => null]);
        $fallback = $this->child($this->worker);
        $newWorker = $this->account('teacher');
        $evaluation = $this->storedEccdEvaluation($child);
        $this->get(route('children.show', $child))->assertOk();
        $this->get(route('children.show', $unplaced))->assertForbidden();
        $this->get(route('children.show', $fallback))->assertOk();

        $admin = $this->account('super_admin');
        $this->actingAs($admin)->put(route('admin.school-years.sections.update', [$this->year, $this->section]), [
            'name' => $this->section->name, 'age_min_months' => 40, 'age_max_months' => 59,
            'teacher_id' => $newWorker->id, 'session' => 'morning',
        ])->assertSessionHasNoErrors();
        $this->assertEquals($newWorker->id, $child->fresh()->teacher_id);
        $audit = AuditLog::where('action', AuditAction::SectionUpdated)->sole();
        $this->assertSame($this->worker->id, $audit->before['teacher_id']);
        $this->assertSame($newWorker->id, $audit->after['teacher_id']);
        $this->assertSame(1, $audit->after['enrolled_children_reassigned']);

        $child->update(['teacher_id' => $this->worker->id]);
        $this->actingAs($this->worker)->get(route('children.show', $child))->assertForbidden();
        $this->get(route('children.photo', $child))->assertForbidden();
        $this->get(route('eccd.evaluations.results', $evaluation))->assertForbidden();
        $this->getJson(route('child-mode.accounts'))->assertJsonPath('accounts.0.id', $fallback->id)->assertJsonCount(1, 'accounts');

        $this->actingAs($newWorker)->get(route('children.show', $child))->assertOk();
        $this->get(route('children.photo', $child))->assertOk();
        $this->get(route('eccd.evaluations.results', $evaluation))->assertOk();
        $this->getJson(route('child-mode.accounts'))->assertJsonPath('accounts.0.id', $child->id)->assertJsonCount(1, 'accounts');
    }

    // Clears normalized and legacy access from either edit form while preserving the relationship history.
    public function test_unlinking_an_empty_parent_or_child_selection_revokes_every_login_link(): void
    {
        $admin = $this->account('super_admin');
        $parent = $this->account('parent');
        $login = $this->account('student');
        $child = $this->child(login: $login);
        $guardian = $this->linkGuardian($child, $parent);
        $child->parents()->attach($parent);
        $child->update(['parent_id' => $parent->id]);
        $this->addCompleteGuardian($child);

        $this->actingAs($admin)->put(route('admin.users.update', $parent), ['student_ids' => []] + $this->accountDetails($parent))
            ->assertSessionHasNoErrors();
        $this->assertLinkRetired($parent, $child, $guardian);
        $this->actingAs($parent)->get(route('children.photo', $child))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.users.update', $login), ['parent_ids' => [$parent->id]] + $this->accountDetails($login))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Student::forGuardianLogin($parent->id)->whereKey($child->id)->exists());
        $this->assertEquals($parent->id, $child->fresh()->parent_id);
        $this->put(route('admin.users.update', $login), ['parent_ids' => ''] + $this->accountDetails($login))
            ->assertSessionHasNoErrors();
        $this->assertLinkRetired($parent, $child, $guardian);
    }

    // Reserves login-bearing guardian links for the Super Admin and permits in-scope links without a login.
    public function test_cdw_cannot_add_a_guardian_by_an_existing_login_email(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $sibling = $this->child($worker);
        $outside = $this->child($this->account('teacher'));
        $parent = $this->account('parent');
        $profile = ['first_name' => 'Ada', 'last_name' => 'Guardian', 'relationship' => 'mother', 'contact' => '09170000001'];
        $store = route('children.guardians.store', $child);

        $this->actingAs($worker)->postJson($store, $profile + ['login_email' => $parent->email])->assertUnprocessable()
            ->assertJsonPath('errors.login_email.0', __('hardening.guardian_login_admin'));
        $this->assertDatabaseCount('guardians', 0);
        $this->post($store, $profile)->assertSessionHasNoErrors();
        $noLogin = Guardian::sole();
        $this->post(route('children.guardians.link', [$sibling, $noLogin]), ['relationship' => 'mother'])->assertSessionHasNoErrors();
        $this->post(route('children.guardians.link', [$outside, $noLogin]), ['relationship' => 'mother'])->assertForbidden();

        $this->actingAs($this->account('super_admin'))->post($store, $profile + ['login_email' => $parent->email])->assertSessionHasNoErrors();
        $withLogin = Guardian::where('user_id', $parent->id)->sole();
        $this->assertTrue(Student::forGuardianLogin($parent->id)->whereKey($child->id)->exists());
        $this->actingAs($worker)->post(route('children.guardians.link', [$sibling, $withLogin]), ['relationship' => 'mother'])->assertForbidden();
    }

    // Rejects already-shared student logins and generates an exclusive non-guessable login for a new child.
    public function test_child_mode_refuses_shared_logins_and_provisions_unique_internal_addresses(): void
    {
        $worker = $this->account('teacher');
        $shared = $this->account('student');
        $first = $this->child($worker, $shared);
        $this->child($worker, $shared);
        $newChild = $this->child($worker);
        User::create([
            'first_name' => 'Reserved', 'last_name' => 'Account', 'email' => 'student.'.$newChild->id.'@kidlink.test',
            'password' => Hash::make('test-password'), 'role' => 'student', 'is_active' => true,
        ]);

        $this->actingAs($worker)->post(route('child-mode.enter', $first))->assertSessionHas('error', __('hardening.child_mode_login'));
        $this->assertAuthenticatedAs($worker);
        $this->actingAs($shared)->get(route('student.home'))->assertRedirectToRoute('login');
        $this->post(route('login'), ['email' => $shared->email, 'password' => 'kidlink-test-password', 'remember' => '1'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors(['email' => __('hardening.child_mode_login')]);
        $this->assertGuest();

        $this->actingAs($worker)->post(route('child-mode.enter', $newChild))->assertRedirectToRoute('student.home');
        [$local, $domain] = explode('@', $newChild->fresh()->user->email);
        $this->assertTrue(Str::isUuid($local));
        $this->assertSame(config('kidlink.child_mode.internal_login_domain'), $domain);
        $this->assertDatabaseCount('users', 4);
    }

    // Reports each missing legacy field and leaves the request pending without creating an account.
    public function test_incomplete_legacy_child_requests_name_the_missing_fields_before_approval(): void
    {
        $pending = AccountRequest::create([
            'requested_by' => $this->account('teacher')->id, 'role' => 'student', 'status' => 'pending',
            'first_name' => 'Old', 'last_name' => 'Request', 'email' => 'old-child@example.test',
        ]);
        $existing = $this->account('parent');
        $existing->update(['email' => $pending->email]);
        $admin = $this->account('super_admin');
        $this->actingAs($admin)->from(route('admin.account-requests.index'))
            ->post(route('admin.account-requests.approve', $pending))->assertSessionHasErrors(['sex', 'date_of_birth']);
        $this->get(route('admin.account-requests.index'))->assertOk()
            ->assertSee(__('hardening.legacy_child_field_required', ['attribute' => __('profiling.fields.sex')]))
            ->assertSee(__('hardening.legacy_child_field_required', ['attribute' => __('profiling.fields.date_of_birth')]));
        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame($existing->id, User::where('email', $pending->email)->sole()->id);
        $this->assertDatabaseCount('students', 0);
    }

    // Keeps the CDW age filter consistent with the displayed age on leap-day boundaries.
    public function test_cdw_age_filter_agrees_with_displayed_age_on_february_29(): void
    {
        $this->travelTo(now()->setDate(2028, 2, 29)->startOfDay());
        $worker = $this->account('teacher');
        $matching = $this->child($worker, attributes: ['date_of_birth' => '2025-02-28']);
        $younger = $this->child($worker, attributes: ['date_of_birth' => '2025-03-01']);
        $older = $this->child($worker, attributes: ['date_of_birth' => '2024-02-29']);
        $this->assertSame([3, 2, 4], [$matching->age, $younger->age, $older->age]);

        $students = $this->actingAs($worker)->get(route('teacher.accounts.index', ['view' => 'students', 'age' => 3]))
            ->assertOk()->viewData('students');
        $this->assertSame([$matching->id], $students->modelKeys());

        $this->travelTo(now()->setDate(2029, 2, 28)->startOfDay());
        $this->assertSame(4, $older->age);
        $students = $this->get(route('teacher.accounts.index', ['view' => 'students', 'age' => 4]))->assertOk()->viewData('students');
        $this->assertContains($older->id, $students->modelKeys());
    }

    // Builds the minimum account edit form used to modify family links.
    private function accountDetails(User $account): array
    {
        return $account->only(['first_name', 'last_name', 'email', 'is_active']);
    }

    // Verifies all three link representations and keeps the guardian pivot as history.
    private function assertLinkRetired(User $parent, Student $child, Guardian $guardian): void
    {
        $this->assertNull($child->fresh()->parent_id);
        $this->assertDatabaseMissing('parent_student', ['student_id' => $child->id, 'parent_id' => $parent->id]);
        $this->assertNotNull($child->guardianLinks()->findOrFail($guardian->id)->pivot->unlinked_at);
        $this->assertFalse(Student::forGuardianLogin($parent->id)->whereKey($child->id)->exists());
    }
}
