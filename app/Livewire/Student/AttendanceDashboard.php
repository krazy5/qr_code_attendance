<?php

namespace App\Livewire\Student;

use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\QrCodeTokenService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

class AttendanceDashboard extends Component
{
    public array $calendarDays = [];

    public string $currentMonthLabel = '';

    public bool $scannerActive = false;

    public ?string $statusMessage = null;

    public string $statusLevel = 'info';

    public bool $attendanceMarkedToday = false;

    public int $leadingBlankDays = 0;

    public int $trailingBlankDays = 0;

    #[Layout('layouts.app')]
    public function render(): View
    {
        return view('livewire.student.attendance-dashboard');
    }

    public function mount(): void
    {
        $student = Auth::user()?->student;

        if (!$student) {
            $this->statusMessage = 'No student profile found. Please contact the school office.';
            $this->statusLevel = 'error';
            return;
        }

        $this->hydrateCalendar($student);
    }

    public function startScanner(): void
    {
        if (!Auth::user()?->can('attendance.scan')) {
            $this->statusMessage = 'You are not authorized to scan attendance QR codes.';
            $this->statusLevel = 'error';
            return;
        }

        if ($this->attendanceMarkedToday) {
            $this->statusMessage = 'Attendance already marked for today.';
            $this->statusLevel = 'info';
            return;
        }

        $this->scannerActive = true;
        $this->statusMessage = null;
        $this->dispatch('start-qr-scanner');
    }

    public function stopScanner(): void
    {
        $this->scannerActive = false;
        $this->dispatch('stop-qr-scanner');
    }

    #[On('qr-code-detected')]
    public function handleQrCode(?string $token = null): void
    {
        $token = trim($token ?? '');

        $user = Auth::user();
        $student = $user?->student;

        if (!$student) {
            $this->statusMessage = 'Student profile missing.';
            $this->statusLevel = 'error';
            return;
        }

        if (!$user?->can('attendance.scan')) {
            $this->statusMessage = 'You are not authorized to scan attendance QR codes.';
            $this->statusLevel = 'error';
            return;
        }

        if ($token === '') {
            $this->statusMessage = 'Invalid QR code payload.';
            $this->statusLevel = 'error';
            return;
        }

        $service = app(QrCodeTokenService::class);
        $qrCode = $service->findValidByPayload($token);

        if (!$qrCode) {
            $this->statusMessage = 'Invalid or expired QR code.';
            $this->statusLevel = 'error';
            $this->stopScanner();
            return;
        }

        $parts = explode('|', $qrCode->payload);
        $datePart = $parts[1] ?? null;
        $codeDate = $datePart ? Carbon::createFromFormat('Ymd', $datePart) : null;

        if (!$codeDate || !$codeDate->isSameDay(now())) {
            $this->statusMessage = 'This QR code is not valid for today.';
            $this->statusLevel = 'error';
            $this->stopScanner();
            return;
        }

        $attendanceService = app(AttendanceService::class);
        $attendanceService->markStudentWithQr($student, $qrCode, now());

        $this->statusMessage = 'Attendance Marked!';
        $this->statusLevel = 'success';
        $this->attendanceMarkedToday = true;
        $this->scannerActive = false;
        $this->dispatch('stop-qr-scanner');

        $this->hydrateCalendar($student);
    }

    #[On('qr-attachment-failed')]
    public function handleAttachmentFailed(): void
    {
        $this->statusMessage = 'Unable to read the QR code from the selected image. Please try a clearer photo or another file.';
        $this->statusLevel = 'error';
    }

    protected function hydrateCalendar(Student $student): void
    {
        $now = now();
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();

        $records = $student->attendances()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn ($attendance) => $attendance->date->toDateString());

        $days = [];
        $cursor = $start->copy();
        while ($cursor <= $end) {
            $key = $cursor->toDateString();
            $record = $records->get($key);

            $days[] = [
                'date' => $key,
                'label' => $cursor->format('d'),
                'status' => $record?->status,
            ];

            $cursor->addDay();
        }

        $this->calendarDays = $days;
        $this->currentMonthLabel = $start->format('F Y');
        $this->attendanceMarkedToday = (bool) $records->get($now->toDateString());

        $leading = (int) $start->dayOfWeek;
        $this->leadingBlankDays = $leading;
        $count = count($days);
        $this->trailingBlankDays = (7 - (($leading + $count) % 7)) % 7;
    }
}


