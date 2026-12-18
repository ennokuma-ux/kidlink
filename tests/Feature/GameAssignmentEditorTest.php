<?php

namespace Tests\Feature;

use App\Support\SectionPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class GameAssignmentEditorTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Reopens the class form after saving with the saved games ticked so a later save keeps them.
    public function test_class_form_shows_the_games_the_class_already_has(): void
    {
        $this->startAttendanceDay();
        $class = array_keys(SectionPlacement::ranges())[0];
        $this->child($this->worker, attributes: ['class_name' => $class]);
        $index = route('teacher.game-assignments.index');

        $this->put(route('teacher.game-assignments.class.update'), ['class_name' => $class, 'games' => ['colors', 'letters']])
            ->assertRedirect($index.'#classAssignmentSection')->assertSessionHas('assignment_class', $class);
        $saved = $this->get($index)->assertOk()
            ->assertSee('data-assignment-mode="class" aria-pressed="true"', false)
            ->assertSee('data-assignment-saved', false)
            ->assertSee('value="colors" data-class-game checked', false)
            ->assertSee('value="letters" data-class-game checked', false)
            ->assertDontSee('value="shapes" data-class-game checked', false);
        $this->assertEqualsCanonicalizing(['colors', 'letters'], $saved->viewData('classGames')[$class]);

        $this->get($index)->assertOk()
            ->assertSee('data-assignment-mode="class" aria-pressed="false"', false)
            ->assertDontSee('data-assignment-saved', false)
            ->assertSee('value="colors" data-class-game checked', false);
    }

    // Returns to the same filtered list with the saved child's panel open and the message inside it.
    public function test_saving_a_child_returns_to_that_child_in_the_open_list(): void
    {
        $this->startAttendanceDay();
        $first = $this->child($this->worker, attributes: ['first_name' => 'Ana']);
        $second = $this->child($this->worker, attributes: ['first_name' => 'Ben']);
        $list = route('teacher.game-assignments.index', ['individual' => 1, 'search' => 'Rivera']);
        $panel = 'class="group scroll-mt-4 rounded-2xl border border-kl-border-soft bg-kl-surface shadow-sm"';

        $this->from($list)->put(route('teacher.game-assignments.student.update', $second), ['games' => ['colors']])
            ->assertRedirect($list.'#child-games-'.$second->id)->assertSessionHas('assignment_student', $second->id);
        $this->get($list)->assertOk()
            ->assertSee('data-assignment-mode="individual" aria-pressed="true"', false)
            ->assertSee('id="child-games-'.$second->id.'" '.$panel.' open', false)
            ->assertSee('id="child-games-'.$first->id.'" '.$panel.' >', false)
            ->assertSeeInOrder(['id="child-games-'.$second->id.'"', 'data-assignment-saved', 'value="colors"'], false);

        $this->from(route('teacher.dashboard'))->put(route('teacher.game-assignments.student.update', $first), ['games' => []])
            ->assertRedirect(route('teacher.game-assignments.index').'#child-games-'.$first->id);
    }
}
