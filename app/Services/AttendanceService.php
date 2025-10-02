<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassGroup;
use App\Models\QrCode;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function hydrateClassAttendance(ClassGroup $classGroup, CarbonInterface $date): Collection
    {
        $studentIds = $classGroup->students()->pluck('id');

        $existing = Attendance::query()
            ->whereIn('student_id', $studentIds)
            ->whereDate('date', $date->toDateString())
            ->get()
            ->keyBy('student_id');

        return $classGroup->students->map(function (Student $student) use ($existing) {
            $record = $existing->get($student->getKey());

            return [
                'student' => $student,
                'status' => $record?->status ?? 'present',
                'remarks' => $record?->remarks,
            ];
        });
    }

    public function upsertManualAttendance(User $staff, ClassGroup $classGroup, CarbonInterface $date, array $payload): void
    {
        DB::transaction(function () use ($staff, $classGroup, $date, $payload) {
            foreach ($payload as $studentId => $entry) {
                Attendance::query()->updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'date' => $date->toDateString(),
                    ],
                    [
                        'marked_by_user_id' => $staff->getKey(),
                        'qr_code_id' => null,
                        'status' => $entry['status'] ?? 'absent',
                        'method' => 'manual',
                        'remarks' => $entry['remarks'] ?? null,
                    ]
                );
            }
        });
    }

    public function computeAdminStats(CarbonInterface $reference): array
    {
        $studentsTotal = Student::count();

        if ($studentsTotal === 0) {
            return [
                'students_total' => 0,
                'today_present_percent' => 0,
                'weekly' => collect(),
            ];
        }

        $today = Attendance::query()
            ->whereDate('date', $reference->toDateString())
            ->where('status', 'present')
            ->count();

        $percentage = round($today / $studentsTotal * 100, 1);

        $weeklyWindow = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = $reference->copy()->subDays($i);
            $present = Attendance::query()
                ->whereDate('date', $day->toDateString())
                ->where('status', 'present')
                ->count();

            $weeklyWindow->push([
                'date' => $day->toDateString(),
                'present_percent' => $studentsTotal ? round($present / $studentsTotal * 100, 1) : 0,
            ]);
        }

        return [
            'students_total' => $studentsTotal,
            'today_present_percent' => $percentage,
            'weekly' => $weeklyWindow,
        ];
    }

    public function markStudentWithQr(Student $student, QrCode $qrCode, CarbonInterface $date): Attendance
    {
        return DB::transaction(function () use ($student, $qrCode, $date) {
            $attendance = Attendance::query()->firstOrNew(
                [
                    'student_id' => $student->getKey(),
                    'date' => $date->toDateString(),
                ]
            );

            if (!$attendance->exists || $attendance->status !== 'present' || $attendance->method !== 'qr_code') {
                $attendance->fill([
                    'marked_by_user_id' => null,
                    'qr_code_id' => $qrCode->getKey(),
                    'status' => 'present',
                    'method' => 'qr_code',
                    'remarks' => null,
                ])->save();

                $qrCode->decrement('uses_remaining');
            }

            return $attendance;
        });
    }
}
