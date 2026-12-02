<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Modules\Enrollment\Models\EnrollmentImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class PhaseThreeAuthorizationTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Denies access to every child-scoped staff route for other workers, parents and children.
    public function test_child_staff_routes_enforce_ownership_and_role(): void
    {
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $parent = $this->account('parent');
        $login = $this->account('student');
        $child = $this->child($worker, $login);
        $guardian = $this->linkGuardian($child, $parent);
        $enrollment = $child->enrollments()->create([
            'school_year_id' => $year->id, 'enrolled_on' => $year->starts_on, 'status' => 'continuing',
            'age_months_at_start' => 46, 'eligibility' => 'eligible',
        ]);

        $routes = [
            ['GET', 'children.show', $child],
            ['GET', 'children.edit', $child],
            ['PUT', 'children.update', $child],
            ['GET', 'children.attendance', $child],
            ['GET', 'children.eccd', $child],
            ['GET', 'children.guardians.index', $child],
            ['GET', 'children.guardians.create', $child],
            ['POST', 'children.guardians.store', $child],
            ['GET', 'children.guardians.edit', [$child, $guardian]],
            ['PUT', 'children.guardians.update', [$child, $guardian]],
            ['POST', 'children.guardians.link', [$child, $guardian]],
            ['DELETE', 'children.guardians.unlink', [$child, $guardian]],
            ['DELETE', 'children.guardians.destroy', [$child, $guardian]],
            ['GET', 'children.enrollments.index', $child],
            ['GET', 'children.enrollments.create', $child],
            ['POST', 'children.enrollments.store', $child],
            ['GET', 'children.enrollments.show', [$child, $enrollment]],
            ['GET', 'children.enrollments.edit', [$child, $enrollment]],
            ['PUT', 'children.enrollments.update', [$child, $enrollment]],
        ];
        $this->get(route('children.show', $child))->assertRedirect(route('login'));
        foreach ([$this->account('teacher'), $parent, $login] as $viewer) {
            $this->actingAs($viewer);
            foreach ($routes as [$method, $name, $parameters]) {
                $this->json($method, route($name, $parameters))->assertForbidden();
            }
        }

        $unrelated = $this->child($worker);
        $this->actingAs($worker)->get(route('children.enrollments.show', [$unrelated, $enrollment]))->assertForbidden();
        $this->get(route('children.guardians.edit', [$unrelated, $guardian]))->assertForbidden();
    }

    // Restricts center lists and import mutations to the Super Admin and preview owner.
    public function test_admin_routes_require_the_admin_role_and_import_owner(): void
    {
        $owner = $this->account('super_admin');
        $anotherAdmin = $this->account('super_admin');
        $year = $this->createActiveSchoolYear();
        $batch = EnrollmentImport::create(['user_id' => $owner->id, 'expires_at' => now()->addHour()]);
        $routes = [
            ['GET', route('admin.children.index')],
            ['GET', route('admin.school-years.enrollments.index', $year)],
            ['GET', route('admin.enrollments.needs-review')],
            ['GET', route('admin.enrollment-imports.create')],
            ['GET', route('admin.enrollment-imports.template')],
            ['POST', route('admin.enrollment-imports.store')],
            ['GET', route('admin.enrollment-imports.show', $batch)],
            ['POST', route('admin.enrollment-imports.confirm', $batch)],
        ];

        foreach (['teacher', 'parent', 'student'] as $role) {
            $this->actingAs($this->account($role));
            foreach ($routes as [$method, $url]) {
                $this->json($method, $url)->assertForbidden();
            }
        }

        $this->actingAs($anotherAdmin)->get(route('admin.enrollment-imports.show', $batch))->assertForbidden();
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.enrollment-imports.show', $batch))->assertOk();

        $batch->update(['expires_at' => now()->subMinute()]);
        $this->get(route('admin.enrollment-imports.show', $batch))->assertForbidden();
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertForbidden();
    }

    // Separates parent self-service from the Child Development Worker's request area.
    public function test_parent_and_cdw_request_routes_reject_other_roles_and_private_retries(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        foreach ([$worker, $this->account('super_admin'), $this->account('student')] as $viewer) {
            $this->actingAs($viewer)->get(route('parent.children.index'))->assertForbidden();
            $this->get(route('parent.children.show', $child))->assertForbidden();
            $this->get(route('parent.details.edit'))->assertForbidden();
            $this->put(route('parent.details.update'), [])->assertForbidden();
        }

        foreach (['parent', 'student', 'super_admin'] as $role) {
            $this->actingAs($this->account($role))->get(route('teacher.account-requests.create'))->assertForbidden();
        }

        $this->createActiveSchoolYear();
        $other = $this->account('teacher');
        $request = AccountRequest::create([
            'requested_by' => $other->id, 'role' => 'student', 'first_name' => 'Private', 'last_name' => 'Child', 'status' => 'rejected',
        ]);
        $this->actingAs($worker)->get(route('teacher.account-requests.create', ['retry' => $request->id]))->assertForbidden();
        $this->actingAs($other)->get(route('teacher.account-requests.create', ['retry' => $request->id]))->assertOk()->assertSee('Private');
    }
}
