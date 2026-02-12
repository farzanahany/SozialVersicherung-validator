<?php

use Livewire\Component;
use Livewire\Attributes\On;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

new class extends Component
{
    public ?string $qrSvg = null;
    public ?string $message = null;

    public ?string $svnr = null;
    public ?string $dob = null;
    public ?string $validatedAt = null;
    public ?string $status = null;

    #[On('svnr-validated')]
    public function onValidated(string $svnr, string $dob, string $status, string $validatedAt): void
    {
        $this->svnr = $svnr;
        $this->dob = $dob;
        $this->status = $status;
        $this->validatedAt = $validatedAt;

        $payload = [
            'svnr' => $svnr,
            'dob' => $dob,
            'validated_at' => $validatedAt,
            'status' => $status,
        ];

        $this->qrSvg = QrCode::format('svg')
            ->size(240)
            ->margin(2)
            ->generate(json_encode($payload, JSON_UNESCAPED_UNICODE));

        $this->message = '✅ QR-Code erstellt.';
    }

    public function clearQr(): void
    {
        $this->qrSvg = null;
        $this->message = null;
        $this->svnr = $this->dob = $this->validatedAt = $this->status = null;
    }
};
?>

<div class="space-y-3">
    <div class="flex items-center gap-2">
        <h2 class="font-semibold">QR-Code</h2>
        <button type="button" wire:click="clearQr" class="border rounded px-2 py-1 text-sm">
            Leeren
        </button>
    </div>

    @if($message)
        <div class="text-green-700">{{ $message }}</div>
        <div class="text-sm text-gray-600">
            SVNR: {{ $svnr }} | DOB: {{ $dob }} | Zeitpunkt: {{ $validatedAt }} | Status: {{ $status }}
        </div>
    @endif

    @if($qrSvg)
        <div class="border rounded p-3 inline-block bg-white">
            {!! $qrSvg !!}
        </div>
    @endif
</div>
