<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Attendance used to be saved with semester_id = null when no semester was
 * active. Those records are missing from the attendance report (it filters by
 * semester) and made tardies add up over the student's whole history. Give
 * each one the semester of its school whose dates contain the record's date.
 * Records whose date falls in no semester are left as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('attendance_records')
            ->whereNull('semester_id')
            ->update([
                'semester_id' => DB::raw('(
                    SELECT semesters.id FROM semesters
                    WHERE semesters.school_id = attendance_records.school_id
                      AND semesters.start_date <= attendance_records.date
                      AND semesters.end_date >= attendance_records.date
                    ORDER BY semesters.is_active DESC, semesters.id
                    LIMIT 1
                )'),
            ]);
    }

    public function down(): void
    {
        // Data fix: the previous nulls can't (and shouldn't) be restored.
    }
};
