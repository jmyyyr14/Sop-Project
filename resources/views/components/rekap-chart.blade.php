@props([
    'data' => [],
    'height' => 225,
    'print' => false,
    'mode' => 'screen',
])

@php
    $isPrint = (bool) $print || $mode === 'print';
    $totals = array_column($data, 'total');
    $maxTotal = !empty($totals) ? (int) max($totals) : 0;

    // Nilai maksimum = max(4, total terbesar dibulatkan ke atas ke angka bulat yang rapi); garis bantu hanya di angka bulat.
    if ($maxTotal <= 4) {
        $yMax = 4;
        $yTicks = [0, 1, 2, 3, 4];
    } else {
        $rawStep = $maxTotal / 4;
        $pow = pow(10, floor(log10(max(1, $rawStep))));
        $ratio = $rawStep / $pow;
        if ($ratio <= 1.2) {
            $step = 1 * $pow;
        } elseif ($ratio <= 2.5) {
            $step = 2 * $pow;
        } elseif ($ratio <= 6) {
            $step = 5 * $pow;
        } else {
            $step = 10 * $pow;
        }

        $step = max(1, (int) round($step));
        $yMax = (int) (ceil($maxTotal / $step) * $step);
        $yMax = max(4, $yMax);
        $yTicks = range(0, $yMax, $step);
    }

    $padLeft = $isPrint ? 32 : 36;
    $padRight = $isPrint ? 12 : 16;
    $padTop = $isPrint ? 16 : 22;
    $padBottom = $isPrint ? 26 : 34;
    $chartW = 600 - $padLeft - $padRight;
    $chartH = $height - $padTop - $padBottom;
    $yZero = $padTop + $chartH;

    $n = max(1, count($data));
    $slotW = $chartW / $n;
    $barW = min(56, max(20, (int) ($slotW * 0.52)));
@endphp

<div class="w-full flex flex-col justify-between">
    {{-- SVG Responsif --}}
    <div class="w-full overflow-hidden">
        <svg viewBox="0 0 600 {{ $height }}" class="w-full h-auto overflow-visible select-none" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
            @if ($isPrint)
                <defs>
                    <pattern id="rekap-print-draft-hatch" width="6" height="6" patternTransform="rotate(45 0 0)" patternUnits="userSpaceOnUse">
                        <line x1="0" y1="0" x2="0" y2="6" stroke="#444444" stroke-width="2" />
                    </pattern>
                </defs>
            @endif

            {{-- Garis Bantu & Label Sumbu Y (Hanya di angka bulat) --}}
            @foreach ($yTicks as $tick)
                @php
                    $yPos = $yZero - ($yMax > 0 ? ($tick / $yMax) * $chartH : 0);
                @endphp
                <line x1="{{ $padLeft }}" y1="{{ $yPos }}" x2="{{ 600 - $padRight }}" y2="{{ $yPos }}" stroke="{{ $isPrint ? '#CBD5E1' : 'var(--border)' }}" stroke-width="{{ $isPrint ? '0.75' : '1' }}" stroke-dasharray="3 3" />
                <text x="{{ $padLeft - 8 }}" y="{{ $yPos + 4 }}" text-anchor="end" font-size="{{ $isPrint ? '9' : '12' }}" fill="{{ $isPrint ? '#333333' : 'var(--text-2)' }}" font-family="Arial, 'Liberation Sans', sans-serif">{{ $tick }}</text>
            @endforeach

            {{-- Baseline Sumbu X --}}
            <line x1="{{ $padLeft }}" y1="{{ $yZero }}" x2="{{ 600 - $padRight }}" y2="{{ $yZero }}" stroke="{{ $isPrint ? '#000000' : 'var(--chart-axis)' }}" stroke-width="{{ $isPrint ? '1' : '1.25' }}" />

            {{-- Batang Grafis per Tahun --}}
            @foreach ($data as $i => $item)
                @php
                    $xCenter = $padLeft + ($i + 0.5) * $slotW;
                    $xBar = $xCenter - ($barW / 2);
                    $finalH = $yMax > 0 ? ($item['final'] / $yMax) * $chartH : 0;
                    $draftH = $yMax > 0 ? ($item['draft'] / $yMax) * $chartH : 0;
                    $yFinal = $yZero - $finalH;
                    $yDraft = $yFinal - $draftH;
                    $isCurrentYear = !empty($item['is_current_year']);
                    $totalBarH = $finalH + $draftH;
                    $hasData = $item['total'] > 0;
                @endphp

                @if (!$isPrint)
                    <a href="{{ route('sop.index', ['tahun' => $item['tahun']]) }}"
                       xlink:href="{{ route('sop.index', ['tahun' => $item['tahun']]) }}"
                       wire:navigate
                       aria-label="{{ $item['tahun'] }}: {{ $item['total'] }} SOP ({{ $item['final'] }} final, {{ $item['draft'] }} draft)"
                       class="group focus:outline-none cursor-pointer">
                        <title>{{ $item['tahun'] }}: {{ $item['total'] }} SOP ({{ $item['final'] }} final, {{ $item['draft'] }} draft)</title>

                        {{-- Highlight hover area --}}
                        <rect x="{{ $xBar - 4 }}" y="{{ $padTop - 4 }}" width="{{ $barW + 8 }}" height="{{ $chartH + 8 }}" fill="var(--chart-hover)" opacity="0" class="group-hover:opacity-100 group-focus:opacity-100 transition-opacity" rx="6" />

                        @if ($hasData)
                            {{-- Batang Tahun Berjalan: Ring/Border Tipis Biru (hanya jika total > 0) --}}
                            @if ($isCurrentYear && $totalBarH > 0)
                                <rect x="{{ $xBar - 2 }}"
                                      y="{{ $yDraft - 2 }}"
                                      width="{{ $barW + 4 }}"
                                      height="{{ $totalBarH + 4 }}"
                                      fill="none"
                                      stroke="var(--accent-text)"
                                      stroke-width="1.5"
                                      rx="4" />
                            @endif

                            {{-- Segmen Hijau (Final) di Bawah --}}
                            @if ($finalH > 0)
                                <rect x="{{ $xBar }}" y="{{ $yFinal }}" width="{{ $barW }}" height="{{ $finalH }}" fill="var(--green)" rx="{{ $draftH == 0 ? 3 : 0 }}" class="transition-opacity group-hover:opacity-90" />
                            @endif

                            {{-- Segmen Oranye (Draft) di Atas --}}
                            @if ($draftH > 0)
                                <rect x="{{ $xBar }}" y="{{ $yDraft }}" width="{{ $barW }}" height="{{ $draftH }}" fill="var(--orange)" rx="3" class="transition-opacity group-hover:opacity-90" />
                            @endif

                            {{-- Angka Total di Atas Batang --}}
                            <text x="{{ $xCenter }}" y="{{ $yDraft - 6 }}" text-anchor="middle" font-size="12" font-weight="700" fill="var(--text)" font-family="sans-serif">
                                {{ $item['total'] }}
                            </text>
                        @else
                            {{-- Tahun bernilai 0: label "0" abu-abu di atas garis dasar, tanpa batang --}}
                            <text x="{{ $xCenter }}" y="{{ $yZero - 6 }}" text-anchor="middle" font-size="12" font-weight="500" fill="var(--text-2)" font-family="sans-serif">
                                0
                            </text>
                        @endif

                        {{-- Label Sumbu X (Tahun) - Tebal biru untuk tahun berjalan tanpa titik di bawahnya --}}
                        <text x="{{ $xCenter }}" y="{{ $yZero + 18 }}" text-anchor="middle" font-size="12" font-weight="{{ $isCurrentYear ? '800' : '600' }}" fill="{{ $isCurrentYear ? 'var(--accent-text)' : 'var(--text-2)' }}" font-family="sans-serif">
                            {{ $item['tahun'] }}
                        </text>
                    </a>
                @else
                    {{-- Mode Cetak / Dokumen Resmi (B&W Friendly, Tanpa Penanda Tahun Berjalan) --}}
                    <g>
                        @if ($hasData)
                            {{-- Segmen Final: Hitam Pekat #222222 --}}
                            @if ($finalH > 0)
                                <rect x="{{ $xBar }}" y="{{ $yFinal }}" width="{{ $barW }}" height="{{ $finalH }}" fill="#222222" />
                            @endif

                            {{-- Segmen Draft: Arsiran Diagonal SVG Pattern di atas dasar abu --}}
                            @if ($draftH > 0)
                                <rect x="{{ $xBar }}" y="{{ $yDraft }}" width="{{ $barW }}" height="{{ $draftH }}" fill="#A8A8A8" />
                                <rect x="{{ $xBar }}" y="{{ $yDraft }}" width="{{ $barW }}" height="{{ $draftH }}" fill="url(#rekap-print-draft-hatch)" stroke="#333333" stroke-width="0.5" />
                            @endif

                            {{-- Angka Total di Atas Batang --}}
                            <text x="{{ $xCenter }}" y="{{ $yDraft - 5 }}" text-anchor="middle" font-size="10" font-weight="bold" fill="#000000" font-family="Arial, 'Liberation Sans', sans-serif">
                                {{ $item['total'] }}
                            </text>
                        @else
                            {{-- Tahun bernilai 0: label "0" di atas garis dasar tanpa batang --}}
                            <text x="{{ $xCenter }}" y="{{ $yZero - 5 }}" text-anchor="middle" font-size="9.5" font-weight="normal" fill="#555555" font-family="Arial, 'Liberation Sans', sans-serif">
                                0
                            </text>
                        @endif

                        {{-- Label Sumbu X (Tahun - Diperlakukan Sama Rata Tanpa Tebal Tambahan) --}}
                        <text x="{{ $xCenter }}" y="{{ $yZero + 16 }}" text-anchor="middle" font-size="10" font-weight="normal" fill="#000000" font-family="Arial, 'Liberation Sans', sans-serif">
                            {{ $item['tahun'] }}
                        </text>
                    </g>
                @endif
            @endforeach
        </svg>
    </div>

    {{-- Legenda di Bawah --}}
    @if (!$isPrint)
        <div class="flex flex-wrap items-center justify-center gap-4 pt-3 text-xs text-muted font-medium select-none">
            <div class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-xs shrink-0" style="background-color: var(--green);"></span>
                <span>Final</span>
            </div>
            <div class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-xs shrink-0" style="background-color: var(--orange);"></span>
                <span>Draft</span>
            </div>
            <div class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-2.5 rounded-xs border-2 border-accent-text bg-transparent shrink-0"></span>
                <span class="text-accent-text font-semibold">Tahun Berjalan</span>
            </div>
        </div>
    @else
        {{-- Legenda Mode Cetak Resmi (Hanya Final dan Draft, Tanpa "Tahun Berjalan") --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 24px; padding-top: 6px; font-size: 8.5pt; font-family: Arial, 'Liberation Sans', sans-serif; color: #000000;">
            <div style="display: inline-flex; align-items: center; gap: 6px;">
                <span style="display: inline-block; width: 12px; height: 12px; background-color: #222222; border: 0.5px solid #000;"></span>
                <span>SOP Final</span>
            </div>
            <div style="display: inline-flex; align-items: center; gap: 6px;">
                <span style="display: inline-block; width: 12px; height: 12px; background-color: #A8A8A8; background-image: repeating-linear-gradient(45deg, #444 0, #444 1.5px, transparent 0, transparent 4px); border: 0.5px solid #000;"></span>
                <span>SOP Draft</span>
            </div>
        </div>
    @endif
</div>
