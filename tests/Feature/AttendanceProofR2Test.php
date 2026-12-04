<?php

namespace Tests\Feature;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceDraftMark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class AttendanceProofR2Test extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Starts a school day with isolated proof storage.
    protected function setUp(): void
    {
        parent::setUp();
        $this->startAttendanceDay();
        config(['kidlink.media.disk' => 'local']);
        Storage::fake('local');
        Storage::fake('public');
    }

    // Shows the status icons, proof limit, and draft controls before pagination.
    public function test_draft_controls_show_each_status_and_order_the_actions_before_pagination(): void
    {
        config(['kidlink.attendance.roster_page_size' => 1]);
        $this->enrolledChild();
        $this->enrolledChild();
        $draft = $this->get(route('teacher.attendance.index'))->assertOk()->assertSeeText('Use a JPG or PNG file up to 4 MB.');

        foreach (AttendanceStatus::cases() as $status) {
            $draft->assertSee($status->label())->assertSee($status->appearance())->assertSee('ico-'.$status->icon());
        }

        $draft->assertSeeInOrder([__('attendance.save'), __('attendance.review'), __('school_year.pagination.next')]);
    }

    // Validates format, configured size and required proof while retaining a previously saved upload.
    public function test_an_excused_draft_requires_a_valid_private_photo(): void
    {
        $child = $this->enrolledChild();
        $url = route('teacher.attendance.draft.save');
        $excused = ['status' => 'Excused', 'reason' => 'Medical visit'];
        $key = 'marks.'.$child->id.'.proof';

        $this->putJson($url, $this->draft([$child->id => $excused]))
            ->assertUnprocessable()->assertJsonValidationErrors($key);
        $this->put($url, $this->draft([$child->id => $excused + ['proof' => UploadedFile::fake()->image('wrong.gif')]]))
            ->assertSessionHasErrors($key);
        $this->put($url, $this->draft([$child->id => $excused + [
            'proof' => UploadedFile::fake()->image('large.png')->size(config('kidlink.attendance.proof_max_kb') + 1),
        ]]))->assertSessionHasErrors($key);
        $this->assertDatabaseCount('attendance_draft_marks', 0);

        $this->put($url, $this->draft([$child->id => $excused + ['proof' => UploadedFile::fake()->image('proof.png')]]))
            ->assertSessionHasNoErrors();
        $mark = AttendanceDraftMark::sole();
        $path = $mark->proof_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $this->assertFileDoesNotExist(public_path($path));
        $this->get(route('teacher.attendance.index'))->assertOk()->assertSee(route('attendance.proof.draft', $mark));

        $sheet = $this->publish([$child->id => $excused]);
        $record = $sheet->records()->sole();
        $this->assertSame($path, $record->proof_path);
        $proof = route('attendance.proof.record', $record);
        $this->get($proof)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->account('teacher'))->get($proof)->assertForbidden();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $this->actingAs($parent)->get($proof)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($proof)->assertOk();
        $this->get(route('admin.attendance.reports.daily', ['section' => $sheet->section_id, 'date' => $sheet->date->toDateString()]))
            ->assertOk()->assertSee($proof)->assertSee('kl-attendance-excused');
    }

    // Shows the correction proof limit, requires proof, and exposes approved evidence only to staff.
    public function test_correction_to_excused_requires_proof_and_carries_it_into_the_published_record(): void
    {
        $child = $this->enrolledChild();
        $record = $this->publish([$child->id => ['status' => 'Present']])->records()->sole();
        $url = route('teacher.attendance.corrections.store', $record);
        $request = ['status' => 'Excused', 'reason' => 'Parent note received'];

        $this->get(route('teacher.attendance.corrections.show', $record))->assertOk()
            ->assertSeeText('Use a JPG or PNG file up to 4 MB.');
        $this->postJson($url, $request)->assertUnprocessable()->assertJsonValidationErrors('proof');
        $this->post($url, $request + ['proof' => UploadedFile::fake()->image('note.jpg')])->assertSessionHasNoErrors();
        $correction = AttendanceCorrection::sole();
        Storage::disk('local')->assertExists($correction->proof_path);

        $proof = route('attendance.proof.correction', [$correction, 'proposed']);
        $this->actingAs($this->account('teacher'))->get($proof)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get(route('admin.attendance.corrections.index'))->assertOk()->assertSee($proof);
        $this->get($proof)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->post(route('admin.attendance.corrections.approve', $correction))->assertSessionHasNoErrors();

        $this->assertSame($correction->proof_path, $record->fresh()->proof_path);
        $this->assertSame(AttendanceStatus::Excused, $record->fresh()->recordedStatus());
    }

    // Allows publication without evidence when the configured proof requirement is disabled.
    public function test_the_center_can_disable_the_proof_requirement(): void
    {
        config(['kidlink.attendance.excused_proof_required' => false]);
        $child = $this->enrolledChild();
        $sheet = $this->publish([$child->id => ['status' => 'Excused', 'reason' => 'Parent note']]);

        $this->assertNull($sheet->records()->sole()->proof_path);
    }
}
