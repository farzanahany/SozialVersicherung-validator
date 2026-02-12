<?php

use Livewire\Component;
use App\Models\Validation;

new class extends Component
{
    public string $svnr = '';
    public string $dob  = ''; // TT.MM.JJJJ

    public function updated($property): void
    {
        $this->validateOnly($property, $this->rules(), $this->messages());
    }

    protected function rules(): array
    {
        return [
            'svnr' => [
                'required',
                // ✅ direkt korrekt: 10 Ziffern + erste darf nicht 0 sein
                'regex:/^[1-9]\d{9}$/',
                function ($attribute, $value, $fail) {
                    // ✅ Prüfziffer Modulo-11 prüfen (4. Stelle = Index 3)
                    if (!$this->isValidChecksumModulo11($value)) {
                        $fail('SVNR: Prüfziffer ist ungültig (Modulo-11).');
                        return;
                    }

                    // ✅ DOB-Abgleich nur, wenn DOB wirklich ein echtes Datum ist
                    if ($this->isRealDob($this->dob)) {
                        if (!$this->matchesDobFromSvnr($value, $this->dob)) {
                            $fail('SVNR: Geburtsdatum (TTMMJJ) passt nicht zum eingegebenen Datum (inkl. Überlauf-Monate 13–15).');
                        }
                    }
                },
            ],

            'dob' => [
                'required',
                // Format TT.MM.JJJJ
                'regex:/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.(19|20)\d{2}$/',
                function ($attribute, $value, $fail) {
                    // ✅ echte Kalenderprüfung (31.02.2020 soll scheitern)
                    if (!$this->isRealDob($value)) {
                        $fail('Geburtsdatum ist kein gültiges Datum.');
                        return;
                    }

                    // ✅ Abgleich nur, wenn SVNR vollständig und Format korrekt
                    if (preg_match('/^[1-9]\d{9}$/', $this->svnr)) {
                        // Optional: nur abgleichen, wenn Prüfziffer passt (damit Fehlermeldungen sauber bleiben)
                        if ($this->isValidChecksumModulo11($this->svnr) && !$this->matchesDobFromSvnr($this->svnr, $value)) {
                            $fail('Geburtsdatum passt nicht zur SVNR (TTMMJJ, inkl. Überlauf-Monate 13–15).');
                        }
                    }
                },
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'svnr.required' => 'Bitte SVNR eingeben.',
            'svnr.regex'    => 'SVNR muss genau 10 Ziffern haben und die erste Ziffer darf nicht 0 sein.',
            'dob.required'  => 'Bitte Geburtsdatum eingeben.',
            'dob.regex'     => 'Geburtsdatum muss im Format TT.MM.JJJJ sein (z.B. 01.01.1980).',
        ];
    }
//hier weiter mit submit() und den Prüfziffer-Methoden
public function submit(): void
{
    $this->validate($this->rules(), $this->messages());

    $validatedAt = now()->toIso8601String();

    // ✅ 1) In DB speichern (weil nach validate() ist es gültig)
    $this->saveHistory(true);

    // ✅ 2) Event an QrGenerator schicken
    $this->dispatch('svnr-validated',
        svnr: $this->svnr,
        dob: $this->dob,
        status: 'VALID',
        validatedAt: $validatedAt,
    );

    session()->flash('ok', '✅ SVNR + Geburtsdatum sind gültig.');
}


    // ------------------------
    // Prüfziffer: Modulo 11 (SVNR)
    // ------------------------
    private function isValidChecksumModulo11(string $svnr): bool
    {
        // ✅ gleiche Format-Regel wie oben
        if (!preg_match('/^[1-9]\d{9}$/', $svnr)) {
            return false;
        }

        // Gewichte: L L L P T T M M J J  => 3,7,9,0,5,8,4,2,1,6
        // Prüfziffer ist Index 3 und entspricht Summe % 11 (Rest 10 gilt als ungültig)
        $weights = [3, 7, 9, 0, 5, 8, 4, 2, 1, 6];

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += ((int) $svnr[$i]) * $weights[$i];
        }

        $remainder = $sum % 11;
        if ($remainder === 10) {
            return false;
        }

        return $remainder === (int) $svnr[3];
    }

    // ------------------------
    // DOB: Format + echte Datumprüfung
    // ------------------------
    private function isRealDob(string $dob): bool
    {
        if (!preg_match('/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.(19|20)\d{2}$/', $dob)) {
            return false;
        }

        [$dd, $mm, $yyyy] = explode('.', $dob);
        return checkdate((int) $mm, (int) $dd, (int) $yyyy);
    }

    // ------------------------
    // DOB Matching: SVNR TTMMJJ (inkl. Überlauf-Monate 13–15)
    // ------------------------
    private function matchesDobFromSvnr(string $svnr, string $dob): bool
    {
        if (!preg_match('/^[1-9]\d{9}$/', $svnr) || !$this->isRealDob($dob)) {
            return false;
        }

        // Eingabe-DOB -> dd mm yy
        [$dd, $mm, $yyyy] = explode('.', $dob);
        $yy = substr($yyyy, -2);

        // SVNR letzte 6 Ziffern: TTMMJJ
        $ttmmjj = substr($svnr, 4, 6);
        $sv_dd = substr($ttmmjj, 0, 2);
        $sv_mm = (int) substr($ttmmjj, 2, 2);
        $sv_yy = substr($ttmmjj, 4, 2);

        // Überlauf-Monate 13/14/15 -> 01/02/03
        if ($sv_mm >= 13 && $sv_mm <= 15) {
            $sv_mm -= 12;
        }

        $sv_mm_str = str_pad((string) $sv_mm, 2, '0', STR_PAD_LEFT);

        return ($sv_dd === $dd) && ($sv_mm_str === $mm) && ($sv_yy === $yy);
    }

    private function saveHistory(bool $isValid): void
{
    $payload = json_encode([
        'svnr' => $this->svnr,
        'dob'  => $this->dob,
        'validated_at' => now()->toDateTimeString(),
        'status' => $isValid ? 'gueltig' : 'ungueltig',
    ], JSON_UNESCAPED_UNICODE);

    Validation::create([
        'svnr' => $this->svnr,
        'dob' => $this->dob,
        'is_valid' => $isValid,
        'qr_payload' => $payload,
    ]);

    // Optional: andere Komponente informieren, damit History neu lädt
    $this->dispatch('history-refresh');
}

};
?>

<div class="max-w-lg mx-auto p-6 space-y-4">
    <h1 class="text-xl font-semibold">SVNR & Geburtsdatum</h1>

    @if (session()->has('ok'))
        <div class="p-3 rounded bg-green-100 text-green-800">
            {{ session('ok') }}
        </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-4">
        <div>
            <label class="block text-sm font-medium mb-1">Sozialversicherungsnummer (10-stellig)</label>
            <input
                type="text"
                inputmode="numeric"
                autocomplete="off"
                maxlength="10"
                wire:model.live="svnr"
                class="w-full border rounded p-2"
                placeholder="z.B. 1237010180"
            />
            @error('svnr')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Geburtsdatum (TT.MM.JJJJ)</label>
            <input
                type="text"
                autocomplete="off"
                maxlength="10"
                wire:model.live="dob"
                class="w-full border rounded p-2"
                placeholder="z.B. 01.01.1980"
            />
            @error('dob')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="px-4 py-2 rounded bg-black text-white">
            Prüfen
        </button>
    </form>

    <p class="text-xs text-gray-600">
        Live-Validierung läuft während der Eingabe (Format, Prüfziffer Modulo-11, echtes Datum, DOB-Abgleich inkl. Überlauf-Monate 13–15).
    </p>
</div>
