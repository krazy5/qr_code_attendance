<?php

namespace App\Livewire\Attendance;

use App\Models\ClassGroup;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ManualAttendanceForm extends Component
{
    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    public array $classGroupOptions = [];

    public ?int $selectedClassId = null;

    public string $selectedDate;

    public array $students = [];

    public array $attendance = [];

    public bool $isLoaded = false;

    public ?string $feedback = null;

    public function mount(): void
    {
        $this->selectedDate = now()->toDateString();

        if (count($this->classGroupOptions) === 1) {
            $this->selectedClassId = $this->classGroupOptions[0]['id'];
            $this->loadAttendance();
        }
    }

    public function render(): View
    {
        return view('livewire.attendance.manual-attendance-form');
    }

    public function updatedSelectedClassId(): void
    {
        $this->loadAttendance();
    }

    public function updatedSelectedDate(): void
    {
        if ($this->selectedClassId) {
            $this->loadAttendance();
        }
    }

    public function save(AttendanceService $attendanceService): void
    {
        $this->validate($this->rules());

        if (!$this->selectedClassId) {
            return;
        }

        $classGroup = ClassGroup::with('students')->findOrFail($this->selectedClassId);

        if (!$this->userCanAccessClass($classGroup->getKey())) {
            $this->addError('selectedClassId', 'You are not allowed to take attendance for this class.');
            return;
        }

        $payload = collect($this->attendance)
            ->only($classGroup->students->pluck('id')->all())
            ->map(fn ($entry) => [
                'status' => $entry['status'] ?? 'absent',
                'remarks' => $entry['remarks'] ?? null,
            ])
            ->toArray();

        $attendanceService->upsertManualAttendance(
            Auth::user(),
            $classGroup,
            $this->asCarbon($this->selectedDate),
            $payload
        );

        $this->feedback = 'Attendance saved successfully.';
    }

    protected function loadAttendance(): void
    {
        $this->reset(['students', 'attendance', 'isLoaded', 'feedback']);

        if (!$this->selectedClassId) {
            return;
        }

        $classGroup = ClassGroup::with('students')->find($this->selectedClassId);

        if (!$classGroup || !$this->userCanAccessClass($classGroup->getKey())) {
            $this->addError('selectedClassId', 'You are not allowed to take attendance for this class.');
            return;
        }

        $service = app(AttendanceService::class);
        $results = $service->hydrateClassAttendance($classGroup, $this->asCarbon($this->selectedDate));

        foreach ($results as $row) {
            $student = $row['student'];
            $this->students[$student->getKey()] = [
                'name' => $student->name,
                'student_id_number' => $student->student_id_number,
            ];
            $this->attendance[$student->getKey()] = [
                'status' => $row['status'],
                'remarks' => $row['remarks'],
            ];
        }

        $this->isLoaded = true;
    }

    protected function rules(): array
    {
        return [
            'selectedClassId' => ['required', 'exists:class_groups,id'],
            'selectedDate' => ['required', 'date'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::in(self::STATUSES)],
            'attendance.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function userCanAccessClass(int $classGroupId): bool
    {
        $user = Auth::user();

        if (!$user->can('attendance.take')) {
            return false;
        }

        if ($user->hasRole('admin') || $user->hasRole('manager') || $user->hasRole('reception')) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            return $user->taughtClassGroups()->where('class_group_id', $classGroupId)->exists();
        }

        return false;
    }

    protected function asCarbon(string $value): CarbonInterface
    {
        return Carbon::parse($value)->startOfDay();
    }
}
