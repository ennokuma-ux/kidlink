<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Extends attendance without changing existing rows and enforces archive-only marker accounts.
    public function up(): void
    {
        Schema::table('attendance', function (Blueprint $table): void {
            $table->foreignId('attendance_sheet_id')->nullable();
            $table->time('arrival_time')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('corrected_at')->nullable();
        });

        $this->replaceForeignKeys(rollback: false);

        Schema::table('attendance', function (Blueprint $table): void {
            $table->index('attendance_sheet_id');
            $table->index('marked_by');
            $table->index(['date', 'id']);
        });

        $this->protectMarkerAccounts();
    }

    // Restores the original foreign keys, nullability and columns without deleting attendance rows.
    public function down(): void
    {
        if (DB::table('attendance')->whereNull('marked_by')->exists()) {
            throw new RuntimeException('Rollback requires a recorded marker for every attendance row.');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS attendance_archive_marker ON users');
            DB::statement('DROP FUNCTION IF EXISTS attendance_restrict_marker_delete()');
        } else {
            DB::statement('DROP TRIGGER attendance_archive_marker');
        }

        Schema::table('attendance', function (Blueprint $table): void {
            $table->dropIndex(['attendance_sheet_id']);
            $table->dropIndex(['marked_by']);
            $table->dropIndex(['date', 'id']);
        });

        $this->replaceForeignKeys(rollback: true);

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('attendance', function (Blueprint $table): void {
                $table->dropColumn(['attendance_sheet_id', 'arrival_time', 'reason', 'corrected_at']);
            });
        }
    }

    // Rebuilds SQLite with its status check and switches the original foreign key actions.
    private function replaceForeignKeys(bool $rollback): void
    {
        Schema::table('attendance', function (Blueprint $table) use ($rollback): void {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['marked_by']);
            $table->foreignId('marked_by')->nullable(! $rollback)->change();

            if (DB::getDriverName() === 'sqlite') {
                $table->enum('status', ['Present', 'Absent', 'Late', 'Excused'])->change();
            }

            if ($rollback) {
                $table->dropForeign(['attendance_sheet_id']);
                $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
                $table->foreign('marked_by')->references('id')->on('users')->cascadeOnDelete();

                if (DB::getDriverName() === 'sqlite') {
                    $table->dropColumn(['attendance_sheet_id', 'arrival_time', 'reason', 'corrected_at']);
                }

                return;
            }

            $table->foreign('attendance_sheet_id')->references('id')->on('attendance_sheets')->restrictOnDelete();
            $table->foreign('student_id')->references('id')->on('students')->restrictOnDelete();
            $table->foreign('marked_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    // Blocks physical deletion of historical markers while leaving the marker column nullable.
    private function protectMarkerAccounts(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION attendance_restrict_marker_delete() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    IF EXISTS (SELECT 1 FROM attendance WHERE marked_by = OLD.id) THEN
                        RAISE foreign_key_violation USING MESSAGE = 'Attendance marker accounts must be archived.';
                    END IF;
                    RETURN OLD;
                END;
                $$;
                CREATE TRIGGER attendance_archive_marker BEFORE DELETE ON users
                    FOR EACH ROW EXECUTE FUNCTION attendance_restrict_marker_delete();
                SQL);

            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER attendance_archive_marker BEFORE DELETE ON users
            WHEN EXISTS (SELECT 1 FROM attendance WHERE marked_by = OLD.id)
            BEGIN
                SELECT RAISE(ABORT, 'Attendance marker accounts must be archived.');
            END;
            SQL);
    }
};
