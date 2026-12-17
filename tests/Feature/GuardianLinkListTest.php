<?php

namespace Tests\Feature;

use App\Modules\Profiling\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class GuardianLinkListTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Shows guardians and parent accounts on arrival and matches words in names or login emails.
    public function test_super_admin_can_browse_and_search_guardians_and_accounts(): void
    {
        $child = $this->child();
        $currentGuardian = $this->addCompleteGuardian($child);
        $guardianLogin = $this->account('parent');
        $guardianLogin->update(['email' => 'guardian.office@example.test']);
        $guardianChild = $this->child(attributes: ['first_name' => 'Rosa']);
        $guardian = $this->linkGuardian($guardianChild, $guardianLogin);
        $parent = $this->account('parent');
        $parent->update([
            'first_name' => 'Mara', 'last_name' => 'Santos', 'email' => 'mara.office@example.test', 'contact' => '09170000002',
        ]);
        $legacyChild = $this->child(attributes: ['first_name' => 'Elsa', 'parent_id' => $parent->id]);
        $legacyChild->parents()->attach($parent);
        $this->child(attributes: ['first_name' => 'Nilo'])->parents()->attach($parent);

        $url = route('children.guardians.index', $child);
        $page = $this->actingAs($this->account('super_admin'))->get($url)->assertOk()
            ->assertSeeInOrder([$currentGuardian->name, __('profiling.link_existing_guardian'), $guardian->name, $parent->full_name, __('profiling.add_new_guardian')])
            ->assertSee(__('profiling.guardian_has_login'))->assertSee($guardianLogin->email)->assertSee($parent->email)
            ->assertSee($guardian->contact)->assertSee($parent->contact)
            ->assertSee($guardianChild->name)->assertSee('Elsa Rivera, Nilo Rivera')
            ->assertSee(route('children.guardians.link', [$child, $guardian]))
            ->assertSee(route('children.guardians.link-account', [$child, $parent]));
        $this->assertSame(2, $page->viewData('matches')->total());

        $this->get(route('children.guardians.index', [$child, 'q' => 'rIvERA aNA']))->assertOk()
            ->assertSee($guardian->name)->assertDontSee($parent->full_name);
        $this->get(route('children.guardians.index', [$child, 'q' => 'mArA.OfFiCe']))->assertOk()
            ->assertSee($parent->full_name)->assertDontSee($guardian->name);
        $this->get(route('children.guardians.index', [$child, 'q' => 'ANA GUARDIAN.OFFICE']))->assertOk()
            ->assertSee($guardian->name)->assertDontSee($parent->full_name);
        $this->get(route('children.guardians.create', $child))->assertOk()->assertSee(__('profiling.guardian_account_link_help'));
    }

    // Links the selected login only to the target child and grants access to that child's profile.
    public function test_linking_an_account_creates_its_guardian_and_grants_parent_access(): void
    {
        $child = $this->child();
        $otherChild = $this->child();
        $parent = $this->account('parent');
        $parent->update(['first_name' => 'Lito', 'last_name' => 'Cruz', 'contact' => '09170000003']);
        $url = route('children.guardians.link-account', [$child, $parent]);

        $this->actingAs($this->account('super_admin'))->post($url, ['relationship' => 'father', 'is_primary' => '1'])
            ->assertRedirect(route('children.guardians.index', $child))->assertSessionHasNoErrors();

        $guardian = Guardian::sole();
        $this->assertEquals($parent->id, $guardian->user_id);
        $this->assertSame($parent->only(['first_name', 'last_name', 'contact']), $guardian->only(['first_name', 'last_name', 'contact']));
        $this->assertDatabaseHas('guardian_student', [
            'student_id' => $child->id, 'guardian_id' => $guardian->id, 'relationship' => 'father', 'is_primary' => true,
        ]);
        $this->assertDatabaseCount('guardian_student', 1);
        $this->assertDatabaseHas('parent_student', ['student_id' => $child->id, 'parent_id' => $parent->id]);
        $this->assertDatabaseCount('parent_student', 1);
        $this->assertNull($otherChild->fresh()->parent_id);

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk();
        $this->get(route('parent.children.show', $otherChild))->assertForbidden();
    }

    // Omits archived profiles, their logins, inactive parents and guardians already linked to the child.
    public function test_ineligible_people_are_omitted_from_the_picker(): void
    {
        $child = $this->child();
        $archivedLogin = $this->account('parent');
        $this->linkGuardian($this->child(), $archivedLogin)->delete();
        $this->account('parent')->update(['is_active' => false]);
        $this->addCompleteGuardian($this->child())->delete();
        $current = $this->addCompleteGuardian($child);
        $available = Guardian::create(['first_name' => 'Jo', 'last_name' => 'Diaz']);

        $response = $this->actingAs($this->account('super_admin'))->get(route('children.guardians.index', $child))->assertOk()
            ->assertSeeInOrder([$current->name, __('profiling.link_existing_guardian'), $available->name]);

        $matches = $response->viewData('matches');
        $this->assertSame(1, $matches->total());
        $this->assertEquals($available->id, $matches->getCollection()->sole()->id);
    }

    // Rejects invalid relationships and unavailable logins without writing any links.
    public function test_link_account_validates_the_relationship_and_parent_login(): void
    {
        $child = $this->child();
        $parent = $this->account('parent');
        $inactive = $this->account('parent');
        $inactive->update(['is_active' => false]);
        $archived = $this->account('parent');
        $archived->guardianProfile()->create(['first_name' => 'Archived', 'last_name' => 'Guardian'])->delete();
        $worker = $this->account('teacher');

        $this->actingAs($this->account('super_admin'))->postJson(route('children.guardians.link-account', [$child, $parent]), [
            'relationship' => 'invalid', 'is_primary' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['relationship', 'is_primary']);
        foreach ([$inactive, $archived, $worker] as $account) {
            $this->postJson(route('children.guardians.link-account', [$child, $account]), ['relationship' => 'mother'])
                ->assertUnprocessable()->assertJsonValidationErrors('login_email');
        }

        $this->assertDatabaseCount('guardians', 1);
        $this->assertDatabaseCount('guardian_student', 0);
        $this->assertDatabaseCount('parent_student', 0);
    }

    // Limits the CDW's list and child names to their roster and forbids the account link action.
    public function test_cdw_only_sees_guardians_without_logins_in_their_scope(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $sibling = $this->child($worker, attributes: ['first_name' => 'Karla']);
        $outside = $this->child($this->account('teacher'), attributes: ['first_name' => 'Private']);
        $shared = $this->addCompleteGuardian($sibling);
        $outside->guardians()->attach($shared, ['relationship' => 'guardian']);
        $outsideGuardian = $outside->guardians()->create(['first_name' => 'Outside', 'last_name' => 'Guardian'], ['relationship' => 'mother']);
        $parent = $this->account('parent');
        $loginGuardian = $this->linkGuardian($sibling, $this->account('parent'));

        $response = $this->actingAs($worker)->get(route('children.guardians.index', $child))->assertOk()
            ->assertSee($shared->name)->assertSee($sibling->name)->assertDontSee($outside->name)
            ->assertDontSee($outsideGuardian->name)->assertDontSee($parent->email)->assertDontSee($loginGuardian->name);
        $this->assertSame(1, $response->viewData('matches')->total());

        $this->post(route('children.guardians.link-account', [$child, $parent]), ['relationship' => 'mother'])->assertForbidden();
        $this->post(route('children.guardians.link', [$child, $outsideGuardian]), ['relationship' => 'mother'])->assertForbidden();
        $this->post(route('children.guardians.link', [$child, $shared]), ['relationship' => 'guardian'])->assertSessionHasNoErrors();
    }

    // Counts and orders both row kinds together and preserves the search in the next page URL.
    public function test_super_admin_choices_paginate_the_union_in_stable_order(): void
    {
        config(['kidlink.profiling.guardian_choice_page_size' => 3]);
        $child = $this->child();
        $admin = $this->account('super_admin');
        $first = $this->account('parent');
        $second = $this->account('parent');
        $first->update(['first_name' => 'Ana', 'last_name' => 'Adler']);
        $second->update(['first_name' => 'Ana', 'last_name' => 'Adler']);
        $sameName = Guardian::create(['first_name' => 'Ana', 'last_name' => 'Adler']);
        Guardian::create(['first_name' => 'Ava', 'last_name' => 'Adler']);
        Guardian::create(['first_name' => 'Ada', 'last_name' => 'Zara']);

        $page = $this->actingAs($admin)->get(route('children.guardians.index', [$child, 'q' => 'a']))->assertOk()
            ->assertDontSee('Ava Adler')->assertDontSee('Ada Zara');
        $matches = $page->viewData('matches');
        $this->assertSame(5, $matches->total());
        $this->assertSame(2, $matches->lastPage());
        $this->assertSame(['account', 'account', 'guardian'], $matches->getCollection()->pluck('kind')->all());
        $this->assertEquals([$first->id, $second->id, $sameName->id], $matches->getCollection()->pluck('id')->all());
        $this->assertStringContainsString('q=a&matches_page=2', $matches->nextPageUrl());
        $page->assertSee($matches->nextPageUrl());

        $next = $this->get($matches->nextPageUrl())->assertOk()
            ->assertSeeInOrder(['Ava Adler', 'Ada Zara'])->assertDontSee('Ana Adler')->viewData('matches');
        $this->assertCount(2, $next);
        $this->assertSame(5, $next->total());
    }
}
