<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'first_name' => 'Test', 'last_name' => $role,
            'email' => $email, 'password' => Hash::make('password123'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function postAnnouncement(string $title = 'School closes early'): Announcement
    {
        return Announcement::create([
            'author_id' => $this->makeUser('teacher', 'author' . uniqid() . '@t.local')->id,
            'title' => $title,
            'body' => 'Friday finishes at 12pm.',
        ]);
    }

    public function test_every_role_can_read_the_board()
    {
        $this->postAnnouncement('Parents must see this');

        foreach (['super_admin' => 'a@t.local', 'teacher' => 'b@t.local', 'parent' => 'c@t.local'] as $role => $email) {
            $user = $this->makeUser($role, $email);

            $this->actingAs($user)
                ->get('/announcements')
                ->assertOk()
                ->assertSee('Parents must see this');
        }
    }

    public function test_parent_cannot_open_the_compose_form()
    {
        $parent = $this->makeUser('parent', 'parent@t.local');

        $this->actingAs($parent)->get('/announcements/create')->assertForbidden();
    }

    public function test_parent_cannot_post_an_announcement()
    {
        $parent = $this->makeUser('parent', 'parent@t.local');

        $this->actingAs($parent)
            ->post('/announcements', ['title' => 'Sneaky', 'body' => 'Should not work.'])
            ->assertForbidden();

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_parent_page_hides_the_post_button()
    {
        $parent = $this->makeUser('parent', 'parent@t.local');

        $response = $this->actingAs($parent)->get('/announcements');

        $response->assertOk();
        $response->assertDontSee('New Announcement');
        $response->assertDontSee('route', false);
        $this->assertStringNotContainsString('announcements.create', $response->getContent());
    }

    public function test_teacher_can_post_an_announcement()
    {
        $teacher = $this->makeUser('teacher', 'teacher@t.local');

        $this->actingAs($teacher)
            ->post('/announcements', ['title' => 'PTA meeting', 'body' => 'Thursday at 6pm.'])
            ->assertRedirect('/announcements');

        $this->assertDatabaseHas('announcements', [
            'title' => 'PTA meeting',
            'author_id' => $teacher->id,
        ]);
    }

    public function test_super_admin_can_post_an_announcement()
    {
        $admin = $this->makeUser('super_admin', 'admin@t.local');

        $this->actingAs($admin)->get('/announcements/create')->assertOk();

        $this->actingAs($admin)
            ->post('/announcements', ['title' => 'School closure', 'body' => 'Closed all week.'])
            ->assertRedirect('/announcements');

        $this->assertDatabaseHas('announcements', ['title' => 'School closure']);
    }

    public function test_announcement_requires_a_title_and_body()
    {
        $teacher = $this->makeUser('teacher', 'teacher@t.local');

        $this->actingAs($teacher)
            ->post('/announcements', ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);
    }

    // Moves a CDW's own announcement from the board to the archive.
    public function test_author_can_archive_their_own_announcement(): void
    {
        $teacher = $this->makeUser('teacher', 'teacher@t.local');
        $announcement = Announcement::create([
            'author_id' => $teacher->id, 'title' => 'Oops', 'body' => 'Wrong info.',
        ]);

        $this->actingAs($teacher)
            ->put("/announcements/{$announcement->id}/archive")
            ->assertRedirect('/announcements');

        $this->assertNotNull($announcement->fresh()->archived_at);
        $this->assertSame($teacher->id, (int) $announcement->fresh()->archived_by);
        $this->get('/announcements')->assertOk()->assertDontSee('Wrong info.');
        $this->get('/announcements/archived')->assertOk()->assertSee('Wrong info.');
    }

    // Rejects archive requests from a parent and a student.
    public function test_parents_and_students_cannot_archive_announcements(): void
    {
        $announcement = $this->postAnnouncement();
        foreach (['parent', 'student'] as $role) {
            $this->actingAs($this->makeUser($role, "{$role}@t.local"))
                ->put("/announcements/{$announcement->id}/archive")
                ->assertForbidden();
        }

        $this->assertNull($announcement->fresh()->archived_at);
        $this->assertNull($announcement->fresh()->archived_by);
    }

    // Records the Super Admin as the archiver of another user's announcement.
    public function test_super_admin_can_archive_any_announcement(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@t.local');
        $announcement = $this->postAnnouncement('Archive me');

        $this->actingAs($admin)
            ->put("/announcements/{$announcement->id}/archive")
            ->assertRedirect('/announcements');

        $this->assertNotNull($announcement->fresh()->archived_at);
        $this->assertSame($admin->id, (int) $announcement->fresh()->archived_by);
    }

    public function test_announcements_are_listed_newest_first()
    {
        $this->postAnnouncement('Older notice');
        $this->postAnnouncement('Newer notice');

        $admin = $this->makeUser('super_admin', 'admin@t.local');
        $html = $this->actingAs($admin)->get('/announcements')->getContent();

        $this->assertLessThan(
            strpos($html, 'Older notice'),
            strpos($html, 'Newer notice'),
            'Newest announcements should be listed first.'
        );
    }

    public function test_guests_are_redirected_to_login()
    {
        $this->get('/announcements')->assertRedirect('/login');
    }
}
