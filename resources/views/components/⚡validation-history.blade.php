<?php

use Livewire\Component;
use App\Models\Validation;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

new class extends Component
{
    public array $rows = [];
    public bool $showQr = false;
    public string $qrSvg = '';

    // Livewire 3: Listener für Events aus anderen Komponenten
    protected $listeners = [
        'history-refresh' => 'loadRows',
    ];

    public function mount(): void
    {
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $this->rows = Validation::query()
            ->latest()
            ->take(100)
            ->get()
            ->toArray();
    }

    public function showQrFromRow(int $id): void
    {
        $row = Validation::findOrFail($id);

        $this->qrSvg = QrCode::format('svg')
            ->size(300)
            ->generate($row->qr_payload);

        $this->showQr = true;
    }
};
?>

<div>
    <h2 class="text-xl font-semibold mb-3">Validierungs-Historie</h2>

    <div class="overflow-x-auto">
        <table class="min-w-full border">
            <thead>
                <tr class="bg-gray-100">
                    <th class="p-2 border text-left">SVNR</th>
                    <th class="p-2 border text-left">Geburtsdatum</th>
                    <th class="p-2 border text-left">Zeitstempel</th>
                    <th class="p-2 border text-left">Status</th>
                    <th class="p-2 border text-left">Aktion</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td class="p-2 border">{{ $r['svnr'] }}</td>
                        <td class="p-2 border">{{ $r['dob'] }}</td>
                        <td class="p-2 border">
                            {{ \Carbon\Carbon::parse($r['created_at'])->format('d.m.Y H:i') }}
                        </td>
                        <td class="p-2 border">
                            @if($r['is_valid'])
                                <span class="px-2 py-1 rounded bg-green-100 text-green-800">gültig</span>
                            @else
                                <span class="px-2 py-1 rounded bg-red-100 text-red-800">ungültig</span>
                            @endif
                        </td>
                        <td class="p-2 border">
                            <button
                                type="button"
                                class="px-3 py-1 border rounded"
                                wire:click="showQrFromRow({{ $r['id'] }})"
                            >
                                QR-Code anzeigen
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="p-2 border" colspan="5">Noch keine Validierungen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showQr)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center p-4">
            <div class="bg-white rounded p-4 w-full max-w-md">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-lg font-semibold">QR-Code</h3>
                    <button type="button" class="px-2 py-1 border rounded" wire:click="$set('showQr', false)">X</button>
                </div>

                <div class="flex justify-center">
                    {!! $qrSvg !!}
                </div>

                <div class="mt-4 text-right">
                    <button type="button" class="px-3 py-1 border rounded" wire:click="$set('showQr', false)">Schließen</button>
                </div>
            </div>
        </div>
    @endif
</div>
