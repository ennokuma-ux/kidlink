<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\User;
use App\Modules\Notifications\Actions\PublishAnnouncement;
use App\Modules\Notifications\Enums\AnnouncementAudience as Audience;
use App\Modules\Notifications\Enums\NotificationType as Type;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\Profiling\ParentChildLinks;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Delivers each announcement audience, including children and only current section members.
    public function test_announcement_delivery_matches_each_audience_and_skips_the_author(): void
    {
        $this->startAttendanceDay();
        $author = $this->account('super_admin');
        $outsideCdw = $this->account('teacher');
        $parent = $this->account('parent');
        $outsideParent = $this->account('parent');
        $login = $this->account('student');
        $outsideLogin = $this->account('student');
        $inactive = $this->account('parent');
        $inactive->update(['is_active' => false]);
        $child = $this->enrolledChild(attributes: ['user_id' => $login->id]);
        $this->child(login: $outsideLogin);
        $this->linkGuardian($child, $parent);
        $this->linkGuardian($child, $inactive);
        $retired = $this->account('parent');
        $link = $this->linkGuardian($child, $retired);
        app(ParentChildLinks::class)->unlinkGuardian($child, $link);

        $expected = [
            Audience::Everyone->value => [$this->worker, $outsideCdw, $parent, $outsideParent, $login, $outsideLogin, $retired],
            Audience::Staff->value => [$this->worker, $outsideCdw],
            Audience::Families->value => [$parent, $outsideParent, $login, $outsideLogin, $retired],
            Audience::Section->value => [$this->worker, $parent, $login],
        ];
        foreach ($expected as $audience => $users) {
            $post = $this->announce($author, 'Audience '.$audience, [
                'audience' => $audience, 'section_id' => $this->section->id,
            ]);
            $actual = DB::table('notifications')->where('type', Type::AnnouncementPosted->notificationClass())
                ->where('subject_id', (string) $post->id)->pluck('notifiable_id')->all();
            $this->assertEqualsCanonicalizing(array_column($users, 'id'), $actual);
        }
    }

    // Hides private posts from the board, single view, comments and poll endpoints.
    public function test_announcement_board_and_interactions_enforce_audiences(): void
    {
        $this->startAttendanceDay();
        $author = $this->account('super_admin');
        $parent = $this->account('parent');
        $otherSection = $this->section($this->year, $this->account('teacher'), ['name' => 'Other section']);
        $post = $this->announce($author, 'Staff briefing', [
            'audience' => Audience::Staff->value,
            'poll_enabled' => true, 'poll_question' => 'Do we meet?', 'poll_options' => ['Yes', 'No'],
        ]);
        $private = $this->announce($author, 'Other section plans', [
            'audience' => Audience::Section->value, 'section_id' => $otherSection->id,
        ]);
        $legacyId = DB::table('announcements')->insertGetId([
            'author_id' => $author->id, 'title' => 'Legacy message', 'body' => 'Welcome.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $public = Announcement::findOrFail($legacyId);
        $this->assertSame(Audience::Everyone, $public->fresh()->audience);

        $this->actingAs($parent)->get(route('announcements.index'))->assertOk()
            ->assertSee($public->title)->assertDontSee($post->title)->assertDontSee($private->title);
        $this->get(route('announcements.show', $post))->assertNotFound();
        $this->post(route('announcements.comments.store', $post), ['body' => 'Hello'])->assertNotFound();
        $this->post(route('announcements.poll.vote', $post), ['options' => [$post->poll->options()->first()->id]])->assertNotFound();
        $this->actingAs($author)->get(route('announcements.show', $private))->assertOk()->assertSee($private->title);
        $this->actingAs($this->worker)->get(route('announcements.show', $private))->assertNotFound();
        $sectionNote = $this->announce($this->worker, 'Sunflower field trip', ['audience' => Audience::Section->value, 'section_id' => $this->section->id]);
        $this->actingAs($this->account('super_admin'))->get(route('announcements.show', $sectionNote))->assertOk()->assertSee($sectionNote->title);
        $this->actingAs($this->worker);
        $this->getJson(route('announcements.sections'))->assertOk()->assertJsonCount(1, 'items');
        $this->postJson(route('announcements.store'), [
            'title' => 'Wrong section', 'body' => 'Details', 'audience' => 'section', 'section_id' => $otherSection->id,
        ])->assertForbidden();
        $this->postJson(route('announcements.store'), [
            'title' => 'Missing section', 'body' => 'Details', 'audience' => 'section',
        ])->assertUnprocessable()->assertJsonValidationErrors('section_id');
    }

    // Clears a single post when opened, clears the board, and archives only unread entries.
    public function test_opening_announcements_and_archiving_updates_the_indicator(): void
    {
        $author = $this->account('teacher');
        $parent = $this->account('parent');
        $other = $this->account('parent');
        $first = $this->announce($author, 'First notice');
        $second = $this->announce($author, 'Second notice');

        $this->actingAs($parent)->get(route('announcements.show', $first))->assertOk();
        $this->assertSame([(string) $second->id], $parent->unreadNotifications()->pluck('subject_id')->all());
        $this->get(route('announcements.index'))->assertOk();
        $this->assertSame(0, $parent->unreadNotifications()->count());

        $this->actingAs($author)->put(route('announcements.archive', $first))->assertRedirect();
        $this->assertSame(2, $parent->readNotifications()->count());
        $this->assertSame([(string) $second->id], $other->unreadNotifications()->pluck('subject_id')->all());
        $this->actingAs($parent)->get(route('announcements.show', $first))->assertNotFound();
    }

    // Crosses the fan-out batch size and checks that no active recipient is lost.
    public function test_everyone_fanout_reaches_all_chunks_even_with_a_mandatory_preference_row(): void
    {
        config(['kidlink.notifications.fanout_chunk' => 2]);
        $author = $this->account('teacher');
        $recipients = [];
        for ($index = 0; $index < 7; $index++) {
            $recipients[] = $this->account('parent')->id;
        }
        DB::table('notification_preferences')->insert([
            'user_id' => $recipients[0], 'type' => Type::AnnouncementPosted->value, 'enabled' => false,
        ]);
        $this->actingAs($author)->post(route('announcements.store'), [
            'title' => 'Everyone gets this', 'body' => 'The center opens on Monday.',
        ])->assertRedirectToRoute('announcements.index');
        $this->assertEqualsCanonicalizing($recipients, DB::table('notifications')->pluck('notifiable_id')->all());
    }

    // Returns only the signed-in user's summary and restricts one-item and bulk reads to the owner.
    public function test_summary_and_read_actions_are_owner_scoped(): void
    {
        $author = $this->account('teacher');
        $parent = $this->account('parent');
        $other = $this->account('parent');
        $first = $this->announce($author, 'Morning update');
        $this->announce($author, 'Afternoon update');
        $one = $parent->notifications()->where('subject_id', (string) $first->id)->sole();
        $foreign = $other->notifications()->where('subject_id', (string) $first->id)->sole();

        $this->actingAs($parent)->getJson(route('notifications.summary'))->assertOk()
            ->assertJsonPath('unread', 2)->assertJsonCount(2, 'items')->assertJsonMissing(['id' => $foreign->id]);
        $this->post(route('notifications.open', $foreign->id))->assertNotFound();
        $this->post(route('notifications.open', $one->id))->assertRedirectToRoute('announcements.show', $first);
        $this->assertNotNull($one->fresh()->read_at);
        $this->get(route('notifications.index', ['unread' => 1]))->assertOk()
            ->assertSee('Afternoon update')
            ->assertViewHas('items', $this->oneItem(...));
        $this->post(route('notifications.read-all'))->assertRedirectToRoute('notifications.index');
        $this->assertSame(0, $parent->unreadNotifications()->count());
        $this->assertSame(2, $other->unreadNotifications()->count());
    }

    // Confirms the unread list returns only the expected unread entry.
    private function oneItem($items): bool
    {
        return $items->total() === 1 && $items->first()['text'] === 'Announcement: Afternoon update';
    }

    // Falls back to the list for unapproved routes and newly unlinked guardian destinations.
    public function test_open_rejects_off_list_and_no_longer_authorized_destinations(): void
    {
        $parent = $this->account('parent');
        $child = $this->child();
        $guardian = $this->linkGuardian($child, $parent);
        $offList = $this->deliver($parent, Type::ChildLate, 'login', [], $child->id);
        $unlinked = $this->deliver($parent, Type::ChildAbsent, 'parent.attendance.index', ['child_id' => $child->id], $child->id);
        $this->addCompleteGuardian($child);
        app(ParentChildLinks::class)->unlinkGuardian($child, $guardian);
        $this->actingAs($parent);

        foreach ([$offList, $unlinked] as $item) {
            $this->post(route('notifications.open', $item->id))->assertRedirectToRoute('notifications.index')
                ->assertSessionHas('status', __('notifications.unavailable'));
            $this->assertNotNull($item->fresh()->read_at);
        }
    }

    // Validates preference types and shows the bell in each adult layout.
    public function test_adult_layouts_and_preference_permissions(): void
    {
        $supervisor = $this->account('super_admin');
        $legacyAdmin = clone $supervisor;
        $legacyAdmin->role = 'admin';
        $worker = $this->account('teacher');
        $parent = $this->account('parent');
        foreach ([
            [$supervisor, 'admin.dashboard'], [$legacyAdmin, 'announcements.index'],
            [$worker, 'teacher.settings.index'], [$parent, 'parent.details.edit'],
        ] as [$user, $route]) {
            $this->actingAs($user)->get(route($route))->assertOk()->assertSee('data-notifications-bell', false);
        }

        $this->actingAs($parent)->get(route('notifications.settings.edit'))->assertOk()
            ->assertSee(__('notifications.preferences.child_late'))->assertDontSee(__('notifications.preferences.eccd_due'));
        $this->putJson(route('notifications.settings.update'), ['enabled' => ['announcement_posted' => 0]])
            ->assertUnprocessable()->assertJsonValidationErrors('enabled');
        $this->actingAs($supervisor)->get(route('notifications.settings.edit'))->assertForbidden();
    }

    // Notifies only the assigned child and clears their game's ribbon when they open it.
    public function test_game_assignment_creates_an_unread_ribbon_until_the_child_opens_the_game(): void
    {
        $this->startAttendanceDay();
        $childLogin = $this->account('student');
        $otherLogin = $this->account('student');
        $child = $this->enrolledChild(attributes: ['user_id' => $childLogin->id]);
        $other = $this->child($this->account('teacher'), $otherLogin);
        $this->putJson(route('teacher.game-assignments.student.update', $other), ['games' => ['colors']])->assertForbidden();
        $this->putJson(route('teacher.game-assignments.student.update', $child), ['games' => ['unknown']])->assertUnprocessable();
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->put(route('teacher.game-assignments.student.update', $child), ['games' => ['colors']])->assertRedirect();
        }
        $this->assertSame(0, $otherLogin->notifications()->count());
        $this->assertSame(0, $this->worker->notifications()->count());
        $this->actingAs($childLogin)->get(route('student.home'))->assertOk()
            ->assertSee('data-child-notifications data-unread-count="1"', false)
            ->assertSee('data-game-ribbon="colors" data-new="true"', false);
        $this->getJson(route('student.stats'))->assertOk()
            ->assertJsonPath('notifications.unread', 1)->assertJsonPath('notifications.new_games.0', 'colors');
        $this->get(route('student.games.colors.stage-select'))->assertOk();
        $this->getJson(route('student.stats'))->assertJsonPath('notifications.unread', 0)->assertJsonPath('notifications.new_games', []);
    }

    // Notifies children in a class only when they gain access through its assignment.
    public function test_class_game_assignment_excludes_other_classes_and_existing_direct_assignments(): void
    {
        $this->startAttendanceDay();
        $class = array_keys(\App\Support\SectionPlacement::ranges())[0];
        $newLogin = $this->account('student');
        $directLogin = $this->account('student');
        $outsideLogin = $this->account('student');
        $this->child($this->worker, $newLogin, ['class_name' => $class]);
        $direct = $this->child($this->worker, $directLogin, ['class_name' => $class]);
        $this->child($this->worker, $outsideLogin, ['class_name' => array_keys(\App\Support\SectionPlacement::ranges())[1]]);
        $this->put(route('teacher.game-assignments.student.update', $direct), ['games' => ['colors']])->assertRedirect();

        $this->put(route('teacher.game-assignments.class.update'), ['class_name' => $class, 'games' => ['colors']])->assertRedirect();
        $this->assertSame(1, $newLogin->notifications()->count());
        $this->assertSame(1, $directLogin->notifications()->count());
        $this->assertSame(0, $outsideLogin->notifications()->count());
    }

    // Opens Child Mode from a parent account and checks the inbox pictures and visibility.
    public function test_child_inbox_lists_only_allowed_types_and_current_audiences(): void
    {
        $this->startAttendanceDay();
        $login = $this->account('student');
        $child = $this->enrolledChild(attributes: ['user_id' => $login->id]);
        $author = $this->account('super_admin');
        $family = $this->announce($author, 'Family picnic', ['audience' => Audience::Families->value]);
        $staff = $this->announce($author, 'Confidential meeting', ['audience' => Audience::Staff->value]);
        $this->put(route('teacher.game-assignments.student.update', $child), ['games' => ['colors']])->assertRedirect();
        $this->deliver($login, Type::AnnouncementPosted, 'announcements.show', ['announcement' => $staff->id], $staff->id, Announcement::class);
        $this->deliver($login, Type::ChildAbsent, 'parent.attendance.index', ['child_id' => $child->id], $child->id);

        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $this->actingAs($parent)->post(route('child-mode.enter', $child))->assertRedirectToRoute('student.home');
        $this->get(route('notifications.index'))->assertOk()
            ->assertSee('Family picnic')->assertSee(__('notifications.read_to_me'))->assertSee('New game:')
            ->assertSee(Type::AnnouncementPosted->childPicture(), false)
            ->assertSee(Type::GameAssigned->childPicture('colors'), false)
            ->assertDontSee('Confidential meeting')->assertDontSee('was absent');
        $this->getJson(route('notifications.summary'))->assertJsonPath('unread', 0)->assertJsonCount(2, 'items');
        $this->assertSame(2, $login->unreadNotifications()->count());
        $this->get(route('announcements.show', $staff))->assertNotFound();
        $this->get(route('announcements.show', $family))->assertOk()->assertSee('Family picnic');
    }

    // Delivers one due reminder and one overdue notice per term at the term boundary.
    public function test_eccd_daily_reminders_deduplicate_across_days_and_status_changes(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['date_of_birth' => '2022-07-03']);
        $other = $this->account('teacher');
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $term = $this->year->assessmentTerms()->firstOrFail();
        $this->travelTo($term->ends_on->setHour(10));
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $this->assertSame([Type::EccdDue->notificationClass()], $this->worker->notifications()->pluck('type')->all());

        $this->travelTo($term->ends_on->addDay()->setHour(10));
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $this->assertEqualsCanonicalizing(
            [Type::EccdDue->notificationClass(), Type::EccdOverdue->notificationClass(), Type::EccdDue->notificationClass()],
            $this->worker->notifications()->pluck('type')->all(),
        );
        $this->assertSame(0, $other->notifications()->count());
        $this->assertSame(2, DB::table('eccd_due_notices')->where('student_id', $child->id)->where('instrument', 'term')
            ->where('window_key', (string) $term->id)->count());
        $notice = $this->worker->notifications()->where('type', Type::EccdOverdue->notificationClass())->sole();
        $this->assertSame($term->ends_on->toDateString(), $notice->data['parameters']['date']);
        $this->assertSame(route('children.eccd', $child, absolute: false), app(\App\Modules\Notifications\Services\NotificationDestination::class)->path($this->worker, $notice));
    }

    // Keeps the overdue term and reminder preference when the child moves to Record 2.
    public function test_term_turns_overdue_even_when_the_instrument_changes(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['date_of_birth' => '2023-06-01']);
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $term = $this->year->assessmentTerms()->firstOrFail();
        $key = ['student_id' => $child->id, 'instrument' => 'term', 'window_key' => (string) $term->id];
        $this->assertDatabaseHas('eccd_due_notices', $key + ['status' => 'due']);

        $this->travelTo($term->ends_on->addDay()->setHour(10));
        $this->put(route('notifications.settings.update'), ['enabled' => ['eccd_overdue' => 0]])->assertRedirect();
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $this->assertDatabaseMissing('eccd_due_notices', $key + ['status' => 'overdue']);

        $this->put(route('notifications.settings.update'), ['enabled' => ['eccd_overdue' => 1]])->assertRedirect();
        $this->artisan('kidlink:notify-eccd-due')->assertSuccessful();
        $this->assertDatabaseHas('eccd_due_notices', $key + ['status' => 'overdue']);
    }

    // Retains recent read notifications and old unread ones when pruning.
    public function test_pruning_removes_only_old_read_notifications(): void
    {
        config(['kidlink.notifications.retention_days' => 5]);
        $author = $this->account('teacher');
        $parent = $this->account('parent');
        $this->announce($author, 'Old read');
        $this->announce($author, 'New read');
        $this->announce($author, 'Old unread');
        $notices = $parent->notifications()->get()->keyBy(fn ($item) => $item->data['parameters']['title']);
        $notices['Old read']->update(['read_at' => now()->subDays(6)]);
        $notices['New read']->markAsRead();
        $notices['Old unread']->update(['created_at' => now()->subDays(6)]);

        $this->artisan('kidlink:prune-notifications')->assertSuccessful();
        $this->assertNull($notices['Old read']->fresh());
        $this->assertNotNull($notices['New read']->fresh());
        $this->assertNotNull($notices['Old unread']->fresh());
    }

    // Publishes through the same action as the announcement form.
    private function announce(User $author, string $title, array $fields = []): Announcement
    {
        return app(PublishAnnouncement::class)->execute($author, $fields + ['title' => $title, 'body' => 'An update from the center.']);
    }

    // Inserts a controlled notification using the real delivery service.
    private function deliver(User $user, Type $type, string $route, array $parameters, int $subject, string $model = Student::class): DatabaseNotification
    {
        $notice = $type->notice(['child' => 'Test Child', 'date' => '2026-06-10', 'title' => 'Confidential meeting'],
            $route, $parameters, 'flag', $model, $subject, 'inbox-test:'.$route.':'.$subject);
        app(NotificationDelivery::class)->send($notice, User::query()->whereKey($user->id));

        return $user->notifications()->where('type', $type->notificationClass())->where('subject_id', (string) $subject)->sole();
    }
}
