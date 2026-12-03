<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Activity;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Profiling\Actions\StoreChildPhoto;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\PhotoMetadata;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\SectionPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class RevisionR4Test extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Confirms placement labels, configured bounds, and a reversible migration across stored representations.
    public function test_r4_migration_updates_older_labels_and_restores_original_values(): void
    {
        $migration = require database_path('migrations/2026_12_03_000012_update_center_age_groups.php');
        $migration->down();
        $this->startAttendanceDay();
        $old = '4 years to 4 years 11 months';
        [$younger, $older] = array_keys(SectionPlacement::ranges());
        $sunflowers = $this->section->forceFill(['age_min_months' => 24, 'age_max_months' => 47]);
        $sunflowers->save();
        $rainbows = $this->section($this->year, $this->worker, ['name' => 'Rainbows', 'age_min_months' => 48, 'age_max_months' => 59]);
        $legacySection = $this->section($this->year, $this->worker, ['name' => $old, 'age_min_months' => 48, 'age_max_months' => 59]);
        $this->section($this->year, $this->worker, ['name' => $older]);
        $changed = $this->child(attributes: ['class_name' => $old]);
        $unchanged = $this->child(attributes: ['class_name' => $older]);
        $request = AccountRequest::create([
            'requested_by' => $this->worker->id, 'role' => 'student', 'status' => 'pending', 'first_name' => 'Ana',
            'last_name' => 'Reyes', 'class_name' => $old, 'payload' => ['placement' => ['section' => $old, 'session' => 'morning']],
        ]);
        $assignment = StudentGameAssignment::create([
            'teacher_id' => $this->worker->id, 'assigned_by' => $this->worker->id, 'class_name' => $old, 'game_slug' => 'letters',
        ]);

        $migration->up();

        $this->assertSame([$older, $older], [$changed->fresh()->class_name, $unchanged->fresh()->class_name]);
        $this->assertSame($older, $request->fresh()->class_name);
        $this->assertSame($older, $request->fresh()->payload['placement']['section']);
        $this->assertSame($older, $assignment->fresh()->class_name);
        $this->assertSame(__('age_groups.section_named', ['ages' => __('age_groups.younger'), 'name' => 'Sunflowers']), $sunflowers->fresh()->display_name);
        $this->assertSame(__('age_groups.section_named', ['ages' => __('age_groups.older'), 'name' => 'Rainbows']), $rainbows->fresh()->display_name);
        $this->assertSame($older.' ('.$legacySection->id.')', $legacySection->fresh()->name);

        $migration->down();

        $this->assertFalse(Schema::hasTable('r4_age_group_changes'));
        $this->assertSame([$old, $older], [$changed->fresh()->class_name, $unchanged->fresh()->class_name]);
        $this->assertSame(['section' => $old, 'session' => 'morning'], $request->fresh()->payload['placement']);
        $this->assertSame($old, $assignment->fresh()->class_name);
        $this->assertSame([47, 48, $old], [$sunflowers->fresh()->age_max_months, $rainbows->fresh()->age_min_months, $legacySection->fresh()->name]);

        $migration->up();
    }

    // Filters the assigned roster by section, calendar age, and sex before sorting and pagination.
    public function test_eccd_roster_applies_all_filters_and_last_name_sort_in_sql(): void
    {
        $this->startAttendanceDay();
        config(['kidlink.records.page_size' => 1]);
        [$younger] = array_keys(SectionPlacement::ranges());
        $this->section->update(['age_min_months' => 24, 'age_max_months' => 35]);
        $sameAge = today()->subMonthsNoOverflow(30)->toDateString();
        $first = $this->enrolledChild(attributes: ['last_name' => 'Abad', 'date_of_birth' => $sameAge]);
        $last = $this->enrolledChild(attributes: ['last_name' => 'Zulueta', 'date_of_birth' => $sameAge]);
        $this->enrolledChild(attributes: ['last_name' => 'Older', 'date_of_birth' => today()->subMonthsNoOverflow(37)->toDateString()]);
        $this->enrolledChild(attributes: ['last_name' => 'Boy', 'date_of_birth' => $sameAge, 'sex' => 'Male']);
        $other = $this->section($this->year, $this->account('teacher'), ['name' => 'Other class']);
        $this->enrolledChild($other, ['last_name' => 'Outside', 'date_of_birth' => $sameAge]);
        $filters = ['section' => $this->section->id, 'age_group' => $younger, 'sex' => 'Female'];

        $page = $this->get(route('teacher.eccd.index', $filters + ['sort' => 'name_asc']))->assertOk()
            ->assertSee(__('age_groups.section_named', ['ages' => __('age_groups.younger'), 'name' => 'Sunflowers']))->viewData('children');
        $this->assertSame(2, $page->total());
        $this->assertSame([$first->id], $page->modelKeys());
        $this->assertStringContainsString('sort=name_asc', $page->nextPageUrl());
        $this->assertStringContainsString('age_group=', $page->nextPageUrl());
        $this->assertSame([$last->id], $this->get(route('teacher.eccd.index', $filters + ['sort' => 'name_desc']))
            ->assertOk()->viewData('children')->modelKeys());
        $this->getJson(route('teacher.eccd.index', ['sex' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('sex');
        $this->actingAs($this->account('parent'))->get(route('teacher.eccd.index'))->assertForbidden();
    }

    // Checks the shared filters and page boundaries across CDW record views.
    public function test_cdw_record_lists_preserve_filters_and_exclude_other_children(): void
    {
        $this->startAttendanceDay();
        $this->withCookie('kidlink_device_token', 'r4-records-browser');
        config(['kidlink.records.page_size' => 1]);
        [$group] = array_keys(SectionPlacement::ranges());
        $birthday = today()->subMonthsNoOverflow(30)->toDateString();
        $first = $this->enrolledChild(attributes: ['last_name' => 'Abad', 'date_of_birth' => $birthday]);
        $second = $this->enrolledChild(attributes: ['last_name' => 'Bartolome', 'date_of_birth' => $birthday]);
        $outside = $this->enrolledChild(attributes: ['last_name' => 'Older', 'date_of_birth' => today()->subMonthsNoOverflow(45)->toDateString()]);
        foreach ([$first, $second, $outside] as $child) {
            $this->linkGuardian($child, $this->account('parent'));
            $this->legacy($child, 'Late');
            $this->recommend($child);
        }
        $this->addCompleteGuardian($first);
        $activity = $this->activity('Roster', ['target_mode' => 'individual', 'target_student_ids' => [$first->id, $second->id, $outside->id]]);
        $this->activity('Second', ['target_mode' => 'individual', 'target_student_ids' => [$first->id]]);
        $this->activity('Excluded', ['target_mode' => 'individual', 'target_student_ids' => [$outside->id]]);
        $filters = ['section' => $this->section->id, 'age_group' => $group];

        foreach ([
            ['teacher.accounts.index', [], 'students'],
            ['teacher.accounts.index', ['view' => 'parents'], 'activeParents'],
            ['children.guardians.index', ['student' => $first], 'guardians'],
            ['teacher.attendance.history', [], 'legacy'],
            ['teacher.recommendations.index', [], 'recommendations'],
            ['teacher.game-assignments.index', ['individual' => 1], 'students'],
            ['teacher.activities.index', [], 'activityPage'],
            ['teacher.activities.participation', ['activity' => $activity], 'students'],
        ] as [$route, $parameters, $viewKey]) {
            $page = $this->get(route($route, $parameters + $filters))->assertOk()->viewData($viewKey);
            $this->assertSame(2, $page->total(), $route.' '.$viewKey);
            $this->assertSame(1, $page->count(), $route);
            $this->assertStringContainsString('age_group=', $page->nextPageUrl(), $route);
            $this->assertStringContainsString('section='.$this->section->id, $page->nextPageUrl(), $route);
        }

        $activity->attendances()->create(['student_id' => $second->id, 'score' => 80]);
        $this->put(route('teacher.activities.participation.save', ['activity' => $activity] + $filters), [
            'shown' => [$first->id], 'participating' => [$first->id], 'score' => [$first->id => 90],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_attendance', ['activity_id' => $activity->id, 'student_id' => $second->id, 'score' => 80]);
    }

    // Requires guardian contact at intake and exposes only the caller's incomplete profiles.
    public function test_guardian_requirement_applies_to_admin_cdw_and_existing_child_intake(): void
    {
        $this->startAttendanceDay();
        $child = $this->child($this->worker, attributes: ['first_name' => 'NeedsContact']);
        $outside = $this->child($this->account('teacher'), attributes: ['first_name' => 'OutsideRoster']);
        $admin = $this->account('super_admin');
        $url = route('children.enrollments.store', $child);

        $this->actingAs($admin)->postJson(route('admin.users.store'), $this->adminChildAccountForm($this->year, ['guardians' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('guardians');
        $this->get(route('children.needs-guardian'))->assertOk()->assertSee($child->name)->assertSee($outside->name);
        $this->actingAs($this->worker)->postJson(route('teacher.account-requests.store'), $this->intake(guardians: [
            ['first_name' => 'No', 'last_name' => 'Phone', 'relationship' => 'mother'],
        ]))->assertUnprocessable()->assertJsonValidationErrors('guardians.0.contact');
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('guardians');
        $this->get(route('children.needs-guardian'))->assertOk()->assertSee($child->name)->assertDontSee($outside->name);
        $this->addCompleteGuardian($child);
        $this->get(route('children.needs-guardian'))->assertOk()->assertDontSee($child->name);
        $this->post($url, [])->assertSessionHasNoErrors();
    }

    // Blocks removal of the final guardian through both role-authorized actions.
    public function test_last_guardian_cannot_be_archived_or_unlinked(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $guardian = $this->addCompleteGuardian($child);
        foreach ([$this->worker, $this->account('super_admin')] as $staff) {
            $this->actingAs($staff)->deleteJson(route('children.guardians.unlink', [$child, $guardian]))
                ->assertUnprocessable()->assertJsonPath('errors.guardian.0', __('records.last_guardian'));
            $this->deleteJson(route('children.guardians.destroy', [$child, $guardian]))
                ->assertUnprocessable()->assertJsonPath('errors.guardian.0', __('records.last_guardian'));
        }
        $this->assertSame(1, $child->guardians()->count());
        $this->assertNotSoftDeleted($guardian);
    }

    // Offers the existing years and validates posted year IDs and matching age groups.
    public function test_form_choices_match_server_validation(): void
    {
        $this->startAttendanceDay();
        $oldYear = SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31']);
        [$younger, $older] = array_keys(SectionPlacement::ranges());
        $admin = $this->account('super_admin');
        $child = $this->child($this->worker, attributes: ['date_of_birth' => '2023-06-02']);
        $this->addCompleteGuardian($child);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee($oldYear->label)->assertSee('value="'.$this->year->id.'" selected', false)->assertSee($older);
        $this->postJson(route('admin.users.store'), $this->adminChildAccountForm($this->year, ['school_year_id' => 99999, 'age_group' => 'invented']))
            ->assertUnprocessable()->assertJsonValidationErrors(['school_year_id', 'age_group']);
        $this->actingAs($this->worker)->get(route('teacher.account-requests.create'))->assertOk()
            ->assertSee($oldYear->label)->assertSee('enrollment[age_group]', false);
        $this->postJson(route('teacher.account-requests.store'), $this->intake(enrollment: ['age_group' => 'invented']))
            ->assertUnprocessable()->assertJsonValidationErrors('enrollment.age_group');
        $this->get(route('children.enrollments.create', $child))->assertOk()
            ->assertSee($oldYear->label)->assertSee($younger);
        $url = route('children.enrollments.store', $child);
        $this->postJson($url, ['school_year_id' => $oldYear->id, 'age_group' => $younger])->assertUnprocessable()
            ->assertJsonValidationErrors('school_year');
        $this->postJson($url, ['age_group' => $older])->assertUnprocessable()->assertJsonValidationErrors('age_group');
        $this->post($url, ['age_group' => $younger])->assertSessionHasNoErrors();
    }

    // Rejects past local dates and times both on creation and when moving an existing activity.
    public function test_activity_date_minimum_and_past_slot_refusal(): void
    {
        $this->startAttendanceDay();
        $this->withCookie('kidlink_device_token', 'r4-planner-browser')->withCredentials();
        $this->withoutMiddleware(\App\Http\Middleware\PreventDuplicateSubmission::class);
        $tomorrow = today()->addDay()->toDateString();
        $entry = ['title' => 'New activity', 'type' => 'Story', 'start_time' => '09:00', 'end_time' => '09:30', 'target_mode' => 'section'];
        $this->get(route('teacher.activities.index'))->assertOk()->assertSee('min="'.today()->toDateString().'"', false);
        foreach ([today()->subDay()->toDateString(), today()->toDateString()] as $past) {
            $this->postJson(route('teacher.activities.store'), ['scheduled_on' => $past] + $entry)
                ->assertUnprocessable()->assertJsonPath('errors.start_time.0', __('records.past_activity'));
        }
        $this->post(route('teacher.activities.store'), ['scheduled_on' => $tomorrow] + $entry)->assertSessionHasNoErrors();
        $activity = Activity::sole();
        $this->putJson(route('teacher.activities.update', $activity), ['scheduled_on' => today()->toDateString()] + $entry)
            ->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->assertSame('Thursday', $activity->fresh()->day_of_week);
    }

    // Verifies shared theme tokens and removes citations from CDW recommendations.
    public function test_dashboard_and_record_lists_render_the_same_tokens(): void
    {
        $this->startAttendanceDay();
        $this->section->update(['age_min_months' => 24, 'age_max_months' => 35]);
        $child = $this->enrolledChild(attributes: ['class_name' => $this->section->name]);
        $recommendation = $this->recommend($child);
        $this->legacy($child, 'Late');
        $dashboard = $this->get(route('teacher.dashboard', ['scope' => 'all']))->assertOk();
        $list = $this->get(route('teacher.recommendations.index'))->assertOk();
        $attendance = $this->get(route('teacher.attendance.history'))->assertOk();
        $roster = $this->get(route('teacher.eccd.index'))->assertOk();
        $citation = $recommendation->rule_snapshot['source']['citation'];

        $dashboard->assertSee('data-color-token="warning-surface"', false)->assertSee('data-color-token="section-younger"', false)
            ->assertDontSee($citation);
        $attendance->assertSee('data-color-token="warning-surface"', false);
        $roster->assertSee('data-color-token="section-younger"', false);
        $token = \App\Support\RecordColors::token('severity', $recommendation->severity->value);
        $dashboard->assertSee('data-color-token="'.$token.'"', false);
        $list->assertSee('data-color-token="'.$token.'"', false)->assertDontSee($citation);
    }

    // Checks the icon map and local picture paths used by sidebars and notification types.
    public function test_sidebar_icons_and_child_notification_pictures_exist_on_disk(): void
    {
        $css = file_get_contents(public_path('css/icons.css'));
        foreach (['parent', 'teacher', 'admin'] as $role) {
            $sidebar = file_get_contents(resource_path('views/components/'.$role.'_sidebar.blade.php'));
            preg_match_all('/(?:<x-icon name="|assets\/icons\/|,\s*\x27)([a-z-]+)(?="|\.svg|\x27\])/', $sidebar, $matches);
            foreach (array_unique($matches[1]) as $name) {
                $this->assertFileExists(public_path('assets/icons/'.$name.'.svg'));
                $this->assertStringContainsString('.ico-'.$name, $css);
            }
        }
        foreach (NotificationType::cases() as $type) {
            $this->assertFileExists(public_path($type->childPicture()));
        }
        foreach (\App\Games\GameCatalog::all() as $game) {
            $this->assertFileExists(public_path(NotificationType::GameAssigned->childPicture($game['slug'])));
        }
    }

    // Runs the upload against both the resizer and the original-pixel fallback.
    public static function photoModes(): array
    {
        return ['GD' => [true], 'no GD' => [false]];
    }

    #[DataProvider('photoModes')]
    // Verifies parent uploads strip JPEG and PNG metadata while retaining a decodable image.
    public function test_parent_photo_upload_strips_metadata_on_both_paths(bool $gd): void
    {
        $this->startAttendanceDay();
        config(['kidlink.media.photo_size' => 32]);
        Storage::fake('local');
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        if (! $gd) {
            $this->instance(StoreChildPhoto::class, new class (app(ChildPhotoStorage::class), app(PhotoMetadata::class)) extends StoreChildPhoto
            {
                // Simulates a PHP runtime without an image driver.
                public function canResize(): bool
                {
                    return false;
                }
            });
        }

        foreach (['jpg', 'png'] as $format) {
            $upload = $this->photoWithMetadata($format);
            $this->actingAs($parent)->post(route('parent.children.photo.store', $child), ['photo' => $upload, 'guardian_consent' => '1'])
                ->assertSessionHasNoErrors();
            $review = \App\Modules\Profiling\Models\ChildPhotoReview::query()->latest('id')->firstOrFail();
            $bytes = Storage::disk('local')->get($review->path);
            $this->assertStringNotContainsString('KidLink private metadata', $bytes);
            $this->assertStringNotContainsString("Exif\x00\x00", $bytes);
            $this->assertSame($gd ? [32, 32] : [60, 40], array_slice(getimagesizefromstring($bytes), 0, 2));
            $this->assertNotFalse(imagecreatefromstring($bytes));
            $this->actingAs($this->worker)->post(route('teacher.photo-reviews.approve', $review))->assertSessionHasNoErrors();
            $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertSee('object-cover');
            $this->get(route('children.photo', $child))->assertOk();
        }
    }

    // Creates a recommendation with a concrete rule and section for the records screens.
    private function recommend(Student $student): ExpertRecommendation
    {
        $rule = ExpertRule::query()->where('code', 'ECCD-01')->sole();

        return ExpertRecommendation::create([
            'student_id' => $student->id, 'school_year_id' => $this->year->id, 'section_id' => $this->section->id,
            'rule_id' => $rule->id, 'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(),
            'severity' => $rule->severity, 'status' => RecommendationStatus::Pending, 'trigger' => Trigger::Nightly,
            'facts_snapshot' => [
                'tokens' => ['domain' => 'Gross Motor', 'months' => 3],
                'conditions' => ['eccd.domain.scaled_score' => (new \App\Modules\Expert\Facts\Fact(6, []))->snapshot()],
            ],
        ]);
    }

    // Creates a weekly activity fixture for roster and planner pagination.
    private function activity(string $title, array $attributes): Activity
    {
        return Activity::create($attributes + [
            'title' => $title, 'type' => 'Story', 'day_of_week' => 'Thursday', 'start_time' => '09:00', 'end_time' => '09:30',
            'teacher_id' => $this->worker->id, 'week_start' => today()->startOfWeek()->toDateString(),
        ]);
    }

    // Adds realistic EXIF and text segments to a valid PNG or JPEG fixture.
    private function photoWithMetadata(string $format): UploadedFile
    {
        $base = UploadedFile::fake()->image('fixture.'.$format, 60, 40);
        $bytes = file_get_contents($base->getPathname());
        $text = 'KidLink private metadata';
        $tiff = "II\x2a\x00".pack('V', 8).pack('v', 1).pack('vvVvvV', 0x0112, 3, 1, 6, 0, 0);
        if ($format === 'jpg') {
            $exif = "Exif\x00\x00".$tiff;
            $bytes = substr($bytes, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif
                ."\xff\xed".pack('n', strlen($text) + 2).$text.substr($bytes, 2);
        } else {
            $chunks = ['tEXt' => "gps\x00".$text, 'iTXt' => "gps\x00\x00\x00\x00\x00".$text,
                'zTXt' => "gps\x00\x00".gzcompress($text), 'eXIf' => $tiff];
            $metadata = '';
            foreach ($chunks as $type => $contents) {
                $metadata .= pack('N', strlen($contents)).$type.$contents.hash('crc32b', $type.$contents, true);
            }
            $bytes = substr($bytes, 0, 33).$metadata.substr($bytes, 33);
        }

        return UploadedFile::fake()->createWithContent('fixture.'.$format, $bytes);
    }
}
