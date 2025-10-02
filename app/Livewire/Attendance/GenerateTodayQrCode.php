<?php

namespace App\Livewire\Attendance;

use App\Services\QrCodeTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use SimpleSoftwareIO\QrCode\Facades\QrCode as QrCodeFacade;

class GenerateTodayQrCode extends Component
{
    public ?string $qrSvg = null;

    public ?string $payload = null;

    public ?string $message = null;

    public function render(): View
    {
        return view('livewire.attendance.generate-today-qr-code');
    }

    public function generate(QrCodeTokenService $service): void
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['admin', 'manager', 'teacher', 'reception'])) {
            $this->message = 'You are not authorized to generate QR codes.';
            return;
        }

        $qrCode = $service->generateForToday($user);
        $this->payload = $qrCode->payload;
        $this->qrSvg = QrCodeFacade::format('svg')->size(280)->generate($qrCode->payload);
        $this->message = 'QR code generated for ' . now()->format('d M Y') . '.';
    }
}

