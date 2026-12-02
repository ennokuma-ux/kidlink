<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class AttendanceSchemaTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Tests the physical deletion guard independently of enrollment and other records.
    public function test_the_database_refuses_to_delete_a_child_or_marker_with_attendance(): void
    {
        $this->startAttendanceDay();
        $marker = $this->account('teacher');
        $child = $this->child();
        $record = $this->legacy($child, 'Present', marker: $marker);
        $foreignKeys = $this->attendanceForeignKeys();

        $this->assertSame('set null', $foreignKeys['marked_by']);
        $this->assertSame('restrict', $foreignKeys['student_id']);
        $this->assertSame('restrict', $foreignKeys['attendance_sheet_id']);
        $this->assertTrue(collect(Schema::getColumns('attendance'))->firstWhere('name', 'marked_by')['nullable']);

        foreach ([$child, $marker] as $model) {
            try {
                DB::transaction(fn () => $model->delete());
                $this->fail('Attendance history must block physical deletion.');
            } catch (QueryException $exception) {
                $this->assertStringStartsWith('23', $exception->errorInfo[0]);
            }
        }

        $this->assertModelExists($record);
        $this->assertSame($marker->id, $record->refresh()->marked_by);
        $this->assertModelExists($child);
        $this->assertModelExists($marker);
    }

    // Runs rollback and reapplication against a populated attendance table.
    public function test_attendance_foreign_key_rollback_restores_old_constraints_and_preserves_rows(): void
    {
        $this->startAttendanceDay();
        $child = $this->child();
        $record = $this->legacy($child, 'Late');
        $corrections = require database_path('migrations/2026_12_02_000012_create_attendance_corrections.php');
        $foreignKeys = require database_path('migrations/2026_12_02_000011_protect_attendance_history.php');

        $corrections->down();
        $foreignKeys->down();

        $this->assertEquals(['student_id' => 'cascade', 'marked_by' => 'cascade'], $this->attendanceForeignKeys());
        $this->assertFalse(collect(Schema::getColumns('attendance'))->firstWhere('name', 'marked_by')['nullable']);
        $this->assertFalse(Schema::hasColumn('attendance', 'attendance_sheet_id'));
        $this->assertDatabaseHas('attendance', ['id' => $record->id, 'status' => 'Late', 'student_id' => $child->id]);

        DB::beginTransaction();
        try {
            $this->worker->delete();
            $this->assertDatabaseMissing('attendance', ['id' => $record->id]);
        } finally {
            DB::rollBack();
        }

        $foreignKeys->up();
        $corrections->up();
        $this->assertSame('set null', $this->attendanceForeignKeys()['marked_by']);
        $this->assertDatabaseHas('attendance', ['id' => $record->id, 'status' => 'Late', 'marked_by' => $this->worker->id, 'attendance_sheet_id' => null]);
        $this->assertSame('Late', Attendance::sole()->status);
    }

    // Returns the database's actual deletion action for each attendance foreign key.
    private function attendanceForeignKeys(): array
    {
        return collect(Schema::getForeignKeys('attendance'))
            ->mapWithKeys(fn (array $constraint) => [$constraint['columns'][0] => $constraint['on_delete']])->all();
    }
}
