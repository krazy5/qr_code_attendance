<div class="space-y-4">
    <button wire:click="generate" wire:loading.attr="disabled" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-md shadow hover:bg-emerald-500">
        <span wire:loading.remove wire:target="generate">Generate Today&#039;s QR Code</span>
        <span wire:loading wire:target="generate">Generating...</span>
    </button>

    @if ($message)
        <div class="p-3 text-sm text-emerald-700 bg-emerald-100 rounded-md">
            {{ $message }}
        </div>
    @endif

    @if ($qrSvg)
        <div class="flex flex-col items-center space-y-3">
            <div class="p-4 bg-white border rounded-md shadow">
                {!! $qrSvg !!}
            </div>
            <div class="text-xs text-gray-500">Payload: {{ $payload }}</div>
        </div>
    @endif
</div>
