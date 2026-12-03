<?php

namespace Tests\Feature;

use App\Modules\Profiling\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ChildProfilingTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Opens the staff profile and edits identification without overwriting the legacy address.
    public function test_staff_can_maintain_the_basic_child_profile(): void
    {
        $worker = $this->account('teacher');
        $admin = $this->account('super_admin');
        $child = $this->child($worker, attributes: ['address' => 'Old street and town']);

        $this->actingAs($worker)->get(route('children.show', $child))->assertOk()
            ->assertSee(route('children.photo', $child))->assertSee('Old street and town')
            ->assertSee(route('children.guardians.index', $child))->assertSee(route('children.enrollments.index', $child))
            ->assertSee(route('children.attendance', $child))->assertSee(route('children.eccd', $child));
        $this->get(route('children.edit', $child))->assertOk()->assertSee('value="2022-07-03"', false);
        $this->get(route('children.attendance', $child))->assertOk();
        $this->get(route('children.eccd', $child))->assertOk();

        $profile = $this->intake([
            'middle_name' => 'Santos', 'name_extension' => 'III', 'birth_registered' => '0', 'nickname' => 'Mimi',
            'birthplace' => 'Iloilo', 'address_street' => '18 Sampaguita', 'address_barangay' => 'San Jose',
            'address_city' => 'Iloilo City', 'address_province' => 'Iloilo', 'address_region' => 'Western Visayas',
            'religion' => 'Catholic', 'ethnicity' => 'Hiligaynon', 'dominant_hand' => 'Left',
        ])['child'];

        $this->put(route('children.update', $child), ['sex' => 'invalid'] + $profile)->assertSessionHasErrors('sex');
        $this->put(route('children.update', $child), $profile)->assertRedirect(route('children.show', $child))->assertSessionHasNoErrors();

        $child->refresh();
        $this->assertSame('Mia Santos Rivera III', $child->name);
        $this->assertFalse($child->birth_registered);
        $this->assertSame('Old street and town', $child->address);
        $this->actingAs($admin)->get(route('admin.children.index', ['q' => 'Mia Rivera']))->assertOk()->assertSee('Mia Santos Rivera III');
    }

    // Reserves login linking for the Super Admin and preserves history when CDWs edit or unlink guardians.
    public function test_staff_can_manage_guardians_and_reuse_them_for_siblings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02'));
        $worker = $this->account('teacher');
        $admin = $this->account('super_admin');
        $child = $this->child($worker);
        $sibling = $this->child($worker, attributes: ['first_name' => 'Ben']);
        $parent = $this->account('parent');
        $data = [
            'first_name' => 'Ana', 'last_name' => 'Rivera', 'date_of_birth' => '1994-04-10', 'relationship' => 'mother',
            'is_primary' => true, 'occupation' => 'Baker', 'educational_attainment' => 'high_school_graduate',
            'contact' => '09123456789', 'address_city' => 'Iloilo City', 'login_email' => $parent->email,
        ];

        $this->actingAs($worker)->get(route('children.guardians.create', $child))->assertOk();
        $this->post(route('children.guardians.store', $child), ['relationship' => 'sibling'] + $data)->assertSessionHasErrors('relationship');
        $this->post(route('children.guardians.store', $child), ['login_email' => 'missing@example.test'] + $data)->assertSessionHasErrors('login_email');
        $this->post(route('children.guardians.store', $child), $data)->assertSessionHasErrors(['login_email' => __('hardening.guardian_login_admin')]);
        $this->actingAs($admin)->post(route('children.guardians.store', $child), $data)->assertRedirect(route('children.guardians.index', $child));
        $guardian = Guardian::sole();

        $this->assertSame(32, $guardian->age);
        $this->assertArrayNotHasKey('age', $guardian->getAttributes());
        $this->assertEquals($parent->id, $guardian->user_id);
        $this->actingAs($worker)->get(route('children.guardians.index', $child))->assertOk()->assertSee('Ana Rivera')->assertSee('32 years old');
        $this->get(route('children.guardians.edit', [$child, $guardian]))->assertOk()->assertSee('09123456789');
        $this->put(route('children.guardians.update', [$child, $guardian]), ['occupation' => 'Cook'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Cook', $guardian->fresh()->occupation);

        $this->actingAs($admin)->get(route('children.guardians.index', [$sibling, 'q' => 'Ana Rivera']))->assertOk()->assertSee('Ana Rivera');
        $this->post(route('children.guardians.link', [$sibling, $guardian]), ['relationship' => 'mother'])
            ->assertRedirect(route('children.guardians.index', $sibling));
        $this->assertDatabaseHas('guardian_student', ['guardian_id' => $guardian->id, 'student_id' => $sibling->id, 'relationship' => 'mother']);

        $this->assertDatabaseHas('parent_student', ['student_id' => $sibling->id, 'parent_id' => $parent->id]);
        $this->addCompleteGuardian($sibling);
        $this->addCompleteGuardian($child);
        $this->actingAs($worker)->delete(route('children.guardians.unlink', [$sibling, $guardian]))->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('guardian_student')->where('student_id', $sibling->id)->where('guardian_id', $guardian->id)->value('unlinked_at'));
        $this->actingAs($parent)->get(route('parent.children.show', $sibling))->assertForbidden();

        $this->actingAs($worker)->delete(route('children.guardians.destroy', [$child, $guardian]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($guardian);
        $this->assertDatabaseHas('guardian_student', ['guardian_id' => $guardian->id, 'student_id' => $child->id]);
    }

    // Lets each linked parent see their child and update only their own allowed details.
    public function test_my_child_is_read_only_and_my_details_follow_the_login(): void
    {
        $parent = $this->account('parent');
        $other = $this->account('parent');
        $child = $this->child();
        $otherChild = $this->child(attributes: ['first_name' => 'Saul']);
        $own = $this->linkGuardian($child, $parent);
        $unrelated = $this->linkGuardian($otherChild, $other);

        $this->actingAs($parent)->get(route('parent.children.index'))->assertOk()->assertSee('Mia Rivera')->assertDontSee('Saul');
        $this->get(route('parent.children.show', $child))->assertOk()
            ->assertSee(route('children.photo', $child))->assertDontSee(route('children.edit', $child));
        $this->get(route('parent.children.show', $otherChild))->assertForbidden();

        $this->get(route('parent.details.edit'))->assertOk()->assertSee('Baker');
        $this->put(route('parent.details.update'), ['educational_attainment' => 'unknown'])->assertSessionHasErrors('educational_attainment');
        $this->put(route('parent.details.update'), [
            'occupation' => 'Teacher aide', 'occupational_status' => 'employed', 'contact' => '1234567',
            'educational_attainment' => 'technical_vocational_graduate', 'user_id' => $other->id, 'first_name' => 'Forged',
        ])->assertRedirect(route('parent.details.edit'))->assertSessionHasNoErrors();

        $this->assertSame('Teacher aide', $own->fresh()->occupation);
        $this->assertSame('Ana', $own->fresh()->first_name);
        $this->assertSame('Baker', $unrelated->fresh()->occupation);
    }

    // Prevents one worker from maintaining a guardian shared with another worker.
    public function test_only_the_admin_can_edit_shared_guardian_details(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $other = $this->child($this->account('teacher'));
        $guardian = $this->linkGuardian($child, $this->account('parent'));
        $other->guardians()->attach($guardian, ['relationship' => 'mother']);

        $this->actingAs($worker)->get(route('children.guardians.index', $child))->assertOk()->assertSee('Ana Rivera');
        $this->get(route('children.guardians.edit', [$child, $guardian]))->assertForbidden();
        $this->delete(route('children.guardians.destroy', [$child, $guardian]))->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get(route('children.guardians.edit', [$child, $guardian]))->assertOk();
    }

    // Searches the assigned child's accounts across pages before rendering the avatar row.
    public function test_cdw_accounts_searches_before_paginating_and_shows_the_child_avatar(): void
    {
        config(['kidlink.records.page_size' => 1]);
        $worker = $this->account('teacher');
        $target = $this->child($worker, attributes: ['first_name' => 'Older', 'created_at' => now()->subYear()]);
        $this->child($worker, attributes: ['first_name' => 'NewestMatchless']);
        $this->child($this->account('teacher'), attributes: ['first_name' => 'OlderPrivate']);

        $this->actingAs($worker)->get(route('teacher.accounts.index'))->assertOk()->assertDontSee('Older Rivera');
        $this->get(route('teacher.accounts.index', ['q' => 'older rivera']))->assertOk()
            ->assertSee('Older Rivera')->assertSee(route('children.photo', $target))->assertDontSee('OlderPrivate');
    }
}
