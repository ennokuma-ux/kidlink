<?php

namespace Tests\Feature;

use App\Modules\SchoolYear\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class TeacherAttendanceFilterTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    private Section $otherSection;

    // Creates two assigned sections so the recording screen can switch between them.
    protected function setUp(): void
    {
        parent::setUp();
        $this->startAttendanceDay();
        $this->otherSection = $this->section($this->year, $this->worker, ['name' => 'Tulips']);
    }

    // Reads the roster names independently of the child mode chooser in the app header.
    private function listedNames(TestResponse $response): array
    {
        return $response->viewData('children')->pluck('name')->all();
    }

    // Defaults to one assigned section rather than mixing sections in a single form.
    public function test_default_roster_uses_the_first_assigned_section(): void
    {
        $this->enrolledChild(attributes: ['first_name' => 'Ana']);
        $this->enrolledChild($this->otherSection, ['first_name' => 'Ben']);

        $response = $this->get(route('teacher.attendance.index'))->assertOk();

        $this->assertSame(['Ana Rivera'], $this->listedNames($response));
        $this->assertSame(1, $response->viewData('total'));
    }

    // Shows the exact selected section's current roster.
    public function test_section_switcher_narrows_the_roster(): void
    {
        $this->enrolledChild(attributes: ['first_name' => 'Ana']);
        $this->enrolledChild($this->otherSection, ['first_name' => 'Ben']);

        $response = $this->get(route('teacher.attendance.index', ['section' => $this->otherSection->id]))->assertOk();

        $this->assertSame(['Ben Rivera'], $this->listedNames($response));
    }

    // Matches first and last names without case sensitivity.
    public function test_search_matches_first_or_last_name(): void
    {
        $this->enrolledChild(attributes: ['first_name' => 'Ana', 'last_name' => 'Reyes']);
        $this->enrolledChild(attributes: ['first_name' => 'Ben', 'last_name' => 'Cruz']);

        $first = $this->get(route('teacher.attendance.index', ['search' => 'rey']))->assertOk();
        $second = $this->get(route('teacher.attendance.index', ['search' => 'BEN']))->assertOk();

        $this->assertSame(['Ana Reyes'], $this->listedNames($first));
        $this->assertSame(['Ben Cruz'], $this->listedNames($second));
    }

    // Restricts the name search to the selected section.
    public function test_search_and_section_combine(): void
    {
        $this->enrolledChild(attributes: ['first_name' => 'Ana', 'last_name' => 'Rivera']);
        $this->enrolledChild($this->otherSection, ['first_name' => 'Ana', 'last_name' => 'Santos']);
        $this->enrolledChild($this->otherSection, ['first_name' => 'Ben']);

        $response = $this->get(route('teacher.attendance.index', ['search' => 'ana', 'section' => $this->otherSection->id]))->assertOk();

        $this->assertSame(['Ana Santos'], $this->listedNames($response));
    }

    // Keeps whole-sheet progress visible even when a search hides some children on screen.
    public function test_progress_counts_the_whole_selected_section(): void
    {
        $one = $this->enrolledChild(attributes: ['first_name' => 'Ana']);
        $two = $this->enrolledChild(attributes: ['first_name' => 'Ben']);
        $this->enrolledChild($this->otherSection);
        $this->put(route('teacher.attendance.draft.save'),
            $this->draft([$one->id => ['status' => 'Present'], $two->id => ['status' => 'Absent']]))->assertRedirect();

        $response = $this->get(route('teacher.attendance.index', ['search' => 'ana']))->assertOk()->assertSee('2 of 2 marked');

        $this->assertSame(['Ana Rivera'], $this->listedNames($response));
    }

    // Lists the worker's assignments, excluding sections that belong to another worker.
    public function test_only_sections_assigned_to_this_worker_are_offered(): void
    {
        $this->section($this->year, $this->account('teacher'), ['name' => 'Other section']);

        $response = $this->get(route('teacher.attendance.index'))->assertOk();

        $this->assertSame(['Sunflowers', 'Tulips'], $response->viewData('sections')->pluck('name')->all());
    }

    // Refuses a missing or unassigned section instead of opening a different roster.
    public function test_unknown_or_unassigned_section_is_refused(): void
    {
        $unassigned = $this->section($this->year, null, ['name' => 'Unassigned']);

        $this->get(route('teacher.attendance.index', ['section' => 999999]))->assertNotFound();
        $this->get(route('teacher.attendance.index', ['section' => $unassigned->id]))->assertForbidden();
    }

    // Gives a useful empty state when the selected roster has no matching names.
    public function test_search_with_no_match_shows_empty_state(): void
    {
        $this->enrolledChild();

        $this->get(route('teacher.attendance.index', ['search' => 'zzzz']))->assertOk()->assertSee(__('attendance.empty_search'));
    }

    // Preserves the selected filters after saving a draft without publishing attendance.
    public function test_saving_a_draft_keeps_the_active_filters(): void
    {
        $child = $this->enrolledChild($this->otherSection, ['last_name' => 'Reyes']);
        $date = today()->toDateString();

        $this->put(route('teacher.attendance.draft.save'), $this->draft([$child->id => ['status' => 'Present']], $this->otherSection) + ['search' => 'rey'])
            ->assertRedirectToRoute('teacher.attendance.index', ['section' => $this->otherSection->id, 'date' => $date, 'search' => 'rey']);

        $this->assertDatabaseHas('attendance_draft_marks', ['student_id' => $child->id, 'status' => 'Present']);
        $this->assertDatabaseCount('attendance', 0);
    }

    // Refuses another worker's section and leaves its roster out of the current form.
    public function test_only_the_current_workers_roster_is_reachable(): void
    {
        $this->enrolledChild(attributes: ['first_name' => 'Ana']);
        $other = $this->section($this->year, $this->account('teacher'), ['name' => 'Other section']);
        $this->enrolledChild($other, ['first_name' => 'Hidden']);

        $this->get(route('teacher.attendance.index'))->assertOk()->assertSee('Ana Rivera')->assertDontSee('Hidden Rivera');
        $this->get(route('teacher.attendance.index', ['section' => $other->id]))->assertForbidden();
    }
}
