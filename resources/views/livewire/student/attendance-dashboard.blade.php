<div class="space-y-6">
    @if ($statusMessage)
        <div @class([
            "p-4 rounded-md text-sm" => true,
            "bg-green-100 text-green-700" => $statusLevel === "success",
            "bg-red-100 text-red-700" => $statusLevel === "error",
            "bg-blue-100 text-blue-700" => $statusLevel === "info",
        ])>
            {{ $statusMessage }}
        </div>
    @endif

    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800">Attendance Summary</h2>
            <span class="text-sm text-gray-500">{{ $currentMonthLabel }}</span>
        </div>
        <div class="mt-4 grid grid-cols-7 gap-2 text-center text-xs font-medium text-gray-500 uppercase">
            <span>Sun</span>
            <span>Mon</span>
            <span>Tue</span>
            <span>Wed</span>
            <span>Thu</span>
            <span>Fri</span>
            <span>Sat</span>
        </div>
        <div class="mt-2 grid grid-cols-7 gap-2">
            @for ($i = 0; $i < $leadingBlankDays; $i++)
                <div class="h-16 rounded-lg bg-gray-100"></div>
            @endfor

            @php
                $statusStyles = [
                    'present' => 'bg-emerald-500 text-white',
                    'absent' => 'bg-red-500 text-white',
                    'late' => 'bg-yellow-400 text-gray-900',
                    'excused' => 'bg-blue-500 text-white',
                    null => 'bg-white text-gray-700 border border-gray-200',
                ];
            @endphp

            @foreach ($calendarDays as $day)
                @php($status = $day['status'] ?? null)
                <div class="h-16 flex flex-col items-center justify-center rounded-lg {{ $statusStyles[$status] ?? $statusStyles[null] }}">
                    <span class="text-lg font-semibold">{{ $day['label'] }}</span>
                    <span class="text-[10px] uppercase tracking-wide">{{ $status ?? '—' }}</span>
                </div>
            @endforeach

            @for ($i = 0; $i < $trailingBlankDays; $i++)
                <div class="h-16 rounded-lg bg-gray-100"></div>
            @endfor
        </div>
    </div>

    <div class="bg-white shadow rounded-lg p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800">QR Code Attendance</h2>
            @if ($attendanceMarkedToday)
                <span class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded-full">Marked Today</span>
            @endif
        </div>
        <p class="text-sm text-gray-600">Use your device camera or upload a QR code image to mark today&#039;s attendance.</p>
        <div class="flex flex-wrap items-center gap-3">
            <button wire:click="startScanner" wire:loading.attr="disabled" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md shadow hover:bg-indigo-500">
                <span wire:loading.remove wire:target="startScanner">Mark Attendance with QR Code</span>
                <span wire:loading wire:target="startScanner">Opening camera...</span>
            </button>
            <button type="button" id="qr-attachment-trigger" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white rounded-md shadow hover:bg-gray-700">
                Attachment
            </button>
            @if ($scannerActive)
                <button wire:click="stopScanner" class="inline-flex items-center px-3 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">Stop Scanner</button>
            @endif
            <input type="file" id="qr-image-input" accept="image/*" class="hidden" />
        </div>

        <div class="mt-4" wire:ignore>
            <div id="qr-reader" class="w-full border border-dashed border-gray-300 rounded-lg p-4 @if(! $scannerActive) hidden @endif"></div>
        </div>

        <p class="text-xs text-gray-500">Ensure the QR code is clearly visible. The attachment option lets you pick a saved QR code image if your camera is unavailable.</p>
    </div>
</div>

@once
    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let html5QrCode = null;
            let isScanning = false;
            const elementId = 'qr-reader';
            const ensureInstance = () => {
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode(elementId);
                }
                return html5QrCode;
            };

            const startScanner = () => {
                if (isScanning) {
                    return;
                }

                const qrRegion = document.getElementById(elementId);
                if (!qrRegion) {
                    return;
                }

                ensureInstance().start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: 250 },
                    (decodedText) => {
                        Livewire.dispatch('qr-code-detected', { token: decodedText });
                        stopScanner();
                    },
                    (errorMessage) => {
                        console.debug('QR scan error', errorMessage);
                    }
                ).then(() => {
                    isScanning = true;
                    qrRegion.classList.remove('hidden');
                }).catch(error => {
                    console.error('Unable to start scanner', error);
                    Livewire.dispatch('qr-attachment-failed');
                });
            };

            const stopScanner = () => {
                const instance = ensureInstance();
                if (isScanning) {
                    instance.stop().then(() => {
                        instance.clear();
                        isScanning = false;
                        document.getElementById(elementId)?.classList.add('hidden');
                    }).catch(error => console.error('Unable to stop scanner', error));
                }
            };

            const handleAttachment = async (file) => {
                if (!file) {
                    return;
                }

                try {
                    const instance = ensureInstance();
                    if (isScanning) {
                        await instance.stop();
                        await instance.clear();
                        isScanning = false;
                    }

                    const decodedText = await instance.scanFile(file, true);
                    Livewire.dispatch('qr-code-detected', { token: decodedText });
                } catch (error) {
                    console.error('Unable to read QR code from attachment', error);
                    Livewire.dispatch('qr-attachment-failed');
                } finally {
                    document.getElementById(elementId)?.classList.add('hidden');
                }
            };

            window.addEventListener('start-qr-scanner', startScanner);
            window.addEventListener('stop-qr-scanner', stopScanner);

            const trigger = document.getElementById('qr-attachment-trigger');
            const fileInput = document.getElementById('qr-image-input');

            if (trigger && fileInput) {
                trigger.addEventListener('click', () => {
                    fileInput.click();
                });

                fileInput.addEventListener('change', (event) => {
                    const [file] = event.target.files || [];
                    handleAttachment(file);
                    event.target.value = '';
                });
            }
        });
    </script>
@endonce

