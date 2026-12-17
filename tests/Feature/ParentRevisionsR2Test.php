<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Facts\Fact;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Models\InterventionShare;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class ParentRevisionsR2Test extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Confirms only linked guardians receive and can open the plain-language message.
    public function test_acceptance_shares_only_the_safe_message_and_note_with_the_linked_guardians(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['first_name' => 'Lia']);
        $parent = $this->account('parent');
        $secondParent = $this->account('parent');
        $outsider = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $this->linkGuardian($child, $secondParent);
        $row = $this->recommendation($child);
        $note = 'Could we talk on Friday?';

        $this->get(route('teacher.recommendations.index'))->assertOk()
            ->assertSee(__('interventions.tell_guardians'))->assertSee('name="share" value="1"', false);
        $this->post(route('teacher.recommendations.accept', $row), ['review_note' => $note])->assertSessionHasNoErrors();

        $class = NotificationType::InterventionShared->notificationClass();
        $notice = $parent->notifications()->where('type', $class)->sole();
        $this->assertSame(1, $secondParent->notifications()->where('type', $class)->count());
        $this->assertSame(0, $outsider->notifications()->where('type', $class)->count());
        $this->assertEquals(['worker' => 'Phase', 'child' => 'Lia', 'area' => 'Gross Motor', 'note' => $note], $notice->data['parameters']);

        $url = route('parent.interventions.index', ['child_id' => $child->id]);
        $this->actingAs($outsider)->get($url)->assertNotFound();
        $this->actingAs($parent)->get(route('notifications.index'))->assertOk()
            ->assertSee('would like to talk with you')->assertSee($note)->assertDontSee('ECCD-01');
        $this->post(route('notifications.open', $notice->id))->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Gross Motor')->assertSee($note)
            ->assertDontSee('ECCD-01')->assertDontSee('scaled_score')->assertDontSee('referral');
    }

    // Supports opting out, validates the status and assignment, and shares an accepted row only once.
    public function test_a_cdw_can_share_an_accepted_recommendation_later(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $row = $this->recommendation($child);
        $accept = route('teacher.recommendations.accept', $row);
        $share = route('teacher.recommendations.share', $row);

        $this->postJson($share)->assertUnprocessable()->assertJsonValidationErrors('share');
        $this->postJson($accept, ['share' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('share');
        $this->post($accept, ['share' => '0'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('intervention_shares', 0);

        $this->actingAs($this->account('teacher'))->post($share)->assertForbidden();
        $this->actingAs($this->worker)->get(route('teacher.recommendations.index', ['tab' => 'history']))->assertOk()->assertSee($share);
        $this->post($share)->assertSessionHasNoErrors();
        $this->post($share)->assertSessionHasNoErrors();

        $this->assertSame(1, InterventionShare::count());
        $this->assertSame(1, $parent->notifications()->where('type', NotificationType::InterventionShared->notificationClass())->count());
    }

    // Keeps the old photo visible through the pending stage and records approval with original consent.
    public function test_parent_photo_is_private_and_pending_until_the_assigned_cdw_approves(): void
    {
        $this->startAttendanceDay();
        $disk = Storage::fake('local');
        config(['kidlink.media.disk' => 'local']);
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $wrongWorker = $this->account('teacher');
        $this->section($this->year, $wrongWorker, ['name' => 'Daisies']);
        $picture = route('children.photo', $child);
        $upload = route('parent.children.photo.store', $child);

        $this->post(route('children.photo.store', $child), $this->photoPayload('old.jpg'))->assertSessionHasNoErrors();
        $oldPath = $child->fresh()->photo_path;
        $oldBytes = $disk->get($oldPath);
        $this->actingAs($this->account('parent'))->post($upload, $this->photoPayload())->assertForbidden();
        $this->actingAs($parent)->post($upload, ['photo' => UploadedFile::fake()->image('new.png')])->assertSessionHasErrors('guardian_consent');
        $this->post($upload, $this->photoPayload())->assertSessionHasNoErrors();

        $review = ChildPhotoReview::sole();
        $path = $review->path;
        $disk->assertExists($path);
        $this->assertNotSame($oldPath, $path);
        $this->assertSame($oldBytes, $this->get($picture)->assertOk()->streamedContent());
        $this->get(route('parent.children.show', $child))->assertOk()->assertSee(__('photo_reviews.waiting'))
            ->assertDontSee(route('teacher.photo-reviews.photo', $review));
        $preview = route('teacher.photo-reviews.photo', $review);
        $approve = route('teacher.photo-reviews.approve', $review);
        $this->get($preview)->assertForbidden();
        $this->actingAs($wrongWorker)->post($approve)->assertForbidden();
        $this->get($preview)->assertForbidden();

        $notice = $this->worker->notifications()->where('type', NotificationType::PhotoReview->notificationClass())->sole();
        $this->actingAs($this->worker)->post(route('notifications.open', $notice->id))
            ->assertRedirect(route('teacher.photo-reviews.show', $review));
        $this->get(route('teacher.photo-reviews.show', $review))->assertOk()->assertSee($preview);
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post($approve)->assertSessionHasNoErrors();
        $this->post($approve)->assertConflict();
        $disk->assertMissing($oldPath);
        $this->assertSame($parent->id, (int) $child->fresh()->photo_consent_by);
        $this->assertSame($disk->get($path), $this->actingAs($parent)->get($picture)->assertOk()->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'child_photo.approved', 'user_id' => $this->worker->id]);
    }

    // Requires a reason for rejection, discards the pending file and notifies the submitting parent.
    public function test_rejecting_a_photo_deletes_it_and_sends_the_reason(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.media.disk' => 'local']);
        $disk = Storage::fake('local');
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $upload = route('parent.children.photo.store', $child);
        $this->actingAs($parent)->post($upload, $this->photoPayload())->assertSessionHasNoErrors();
        $this->post($upload, $this->photoPayload())->assertSessionHasErrors('photo');
        $review = ChildPhotoReview::sole();
        $path = $review->path;
        $this->assertSame([$path], $disk->allFiles());
        $this->assertNull($child->fresh()->photo_path);

        $reject = route('teacher.photo-reviews.reject', $review);
        $reason = 'Please send a clear photo of your child.';
        $this->actingAs($this->worker)->postJson($reject)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->post($reject, ['reason' => $reason])->assertSessionHasNoErrors();
        $disk->assertMissing($path);
        $this->assertNull($review->fresh()->path);
        $this->assertNull($child->fresh()->photo_path);
        $notice = $parent->notifications()->where('type', NotificationType::PhotoRejected->notificationClass())->sole();
        $this->assertSame($reason, $notice->data['parameters']['reason']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'child_photo.rejected', 'user_id' => $this->worker->id]);
    }

    // Verifies the parent icons and last settings links, and distinguishes the two guardian actions.
    public function test_navigation_and_guardian_controls_have_the_requested_icons_and_tokens(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $guardianScreen = $this->get(route('children.guardians.index', $child))->assertOk()
            ->assertSeeInOrder(['bg-kl-surface-muted text-kl-ink', 'ico-unlink'], false)
            ->assertSeeInOrder(['bg-kl-danger-container text-kl-on-danger-container', 'ico-archive'], false)
            ->assertSee(__('profiling.unlink_confirm'))->assertSee(__('profiling.archive_confirm'));

        $this->assertLastSettingsLink($guardianScreen->getContent(), route('teacher.settings.index'));
        $parentScreen = $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()
            ->assertSee('ico-person')->assertSee('ico-notepad')->assertSee('<body class="bg-kl-background ', false);
        $this->assertLastSettingsLink($parentScreen->getContent(), route('notifications.settings.edit'));
        $admin = $this->actingAs($this->account('super_admin'))->get(route('admin.center-settings.edit'))->assertOk();
        $this->assertLastSettingsLink($admin->getContent(), route('admin.center-settings.edit'));
    }

    // Builds a valid recommendation with private evidence and a named ECCD area.
    private function recommendation(Student $child): ExpertRecommendation
    {
        $rule = ExpertRule::query()->where('code', 'ECCD-01')->sole();

        return ExpertRecommendation::create([
            'student_id' => $child->id, 'school_year_id' => $this->year->id, 'section_id' => $this->section->id,
            'rule_id' => $rule->id, 'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(),
            'severity' => $rule->severity, 'status' => RecommendationStatus::Pending, 'trigger' => Trigger::Nightly,
            'facts_snapshot' => [
                'tokens' => ['domain' => 'Gross Motor', 'months' => 3],
                'conditions' => ['eccd.domain.scaled_score' => (new Fact(6, []))->snapshot()],
            ],
        ]);
    }

    // Provides a valid image and the guardian's consent checkbox value.
    private function photoPayload(string $file = 'new.png'): array
    {
        return ['photo' => UploadedFile::fake()->image($file), 'guardian_consent' => '1'];
    }

    // Checks that Settings is the final touch-sized link in the sidebar, followed only by Log Out.
    private function assertLastSettingsLink(string $html, string $url): void
    {
        $start = strpos($html, '<nav', strpos($html, 'id="app-sidebar"'));
        $sidebar = substr($html, $start, strpos($html, '</nav>', $start) - $start);
        preg_match_all('/<a\b[^>]*href="([^"]+)"[^>]*>/', $sidebar, $links);
        $this->assertSame($url, end($links[1]));
        $this->assertStringContainsString('kl-touch', end($links[0]));
        $this->assertStringContainsString('data-sidebar-logout', substr($sidebar, strrpos($sidebar, end($links[0]))));
    }
}
