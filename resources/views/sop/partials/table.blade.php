@php
use App\Services\FlowchartRouter;
use App\Services\SopPaginator;

$rawExecs = isset($executors) ? $executors : ($sop->executors ?? collect());
$execs = collect($rawExecs)->sortBy('urutan')->values();
$list = $execs->map(fn ($e) => trim(is_array($e) ? ($e['nama'] ?? '') : ($e->nama ?? (string) $e)))->filter()->values();
if ($list->isEmpty()) { $list = collect(['Pelaksana 1']); }
$numExecutors = max(1, $list->count());

$activities = isset($activities) ? collect($activities)->sortBy('urutan')->values() : collect();
$paginator = app(SopPaginator::class);
$pagination = $pagination ?? $paginator->paginateMemoized($sop, $execs, $activities);
$config = config('sop_layout');

$totalExecWidth = FlowchartRouter::TOTAL_EXECUTOR_WIDTH_MM;
$execColWidth = $totalExecWidth / $numExecutors;

$widths = [
    'no' => $config['columns']['no_mm'],
    'activity' => $config['columns']['aktivitas_mm'],
    'executor' => $execColWidth,
    'mutu' => $config['columns']['mutu_baku_mm'],
];
@endphp

<style>
.sop-page, .sop-page * { box-sizing: border-box; }
.sop-page { width: {{ $config['page_width_mm'] }}mm; height: {{ $config['page_height_mm'] }}mm; position: relative; background: #fff; color: #000; font-family: Arial, "Liberation Sans", Helvetica, sans-serif; font-size: {{ $config['typography']['font_size_pt'] }}pt; line-height: {{ $config['typography']['line_height_mm'] }}mm; break-after: page; page-break-after: always; }
.sop-page:last-child { break-after: auto; page-break-after: auto; }
.print-page-table table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; padding: 0; }
.print-page-table th, .print-page-table td { border: 0.35mm solid #000; box-sizing: border-box; margin: 0; padding: 0; }
.print-page-table th { background: #d9d9d9; text-align: center; vertical-align: middle; font-weight: bold; }
.print-page-table td { vertical-align: middle; }
.print-page-table .header-cell { overflow: hidden; height: 100%; display: flex; align-items: center; justify-content: center; text-align: center; font-weight: bold; padding: 0.5mm 1mm; font-size: {{ $config['typography']['font_size_pt'] }}pt; }
.print-page-table th.header-span-top { vertical-align: top; }
.print-page-table .header-cell-top { height: {{ $config['header']['row1_height_mm'] }}mm; }
.print-page-table .cell { overflow: hidden; height: 100%; padding: 2mm 1.5mm; font-size: {{ $config['typography']['font_size_pt'] }}pt; line-height: {{ $config['typography']['line_height_mm'] }}mm; word-break: break-word; }
.print-page-table .flow-svg { position: absolute; left: 0; top: 0; width: 277mm; pointer-events: none; overflow: visible; z-index: 2; }
.sop-cell-executor { overflow: visible !important; }
@media print { .sop-page { margin: 0 !important; box-shadow: none !important; } }
</style>

@foreach ($pagination['pages'] as $page)
    @php
        $pageRows = collect($page['rows']);
        $pageActivities = $pageRows->pluck('activity')->filter()->values();
        $flowchart = $page['flowchart'] ?? ($pageActivities->isNotEmpty() ? FlowchartRouter::route($sop, $execs, $pageActivities) : ['rows' => []]);
    @endphp
    <section class="sop-page print-page print-page-table page-break" id="sop-page-{{ $page['page_number'] }}" data-page="{{ $page['page_number'] }}">
        <table>
            <colgroup>
                <col style="width: {{ $widths['no'] }}mm">
                <col style="width: {{ $widths['activity'] }}mm">
                @foreach ($list as $name)
                    <col style="width: {{ $widths['executor'] }}mm">
                @endforeach
                @for ($i = 0; $i < 4; $i++)
                    <col style="width: {{ $widths['mutu'] }}mm">
                @endfor
            </colgroup>
            <thead>
                <tr style="height: {{ $config['header']['row1_height_mm'] }}mm; max-height: {{ $config['header']['row1_height_mm'] }}mm;">
                    <th rowspan="2" class="header-span-top" style="height: 17mm; max-height: 17mm; width: {{ $widths['no'] }}mm;">
                        <div class="header-cell header-cell-top">No.</div>
                    </th>
                    <th rowspan="2" class="header-span-top" style="height: 17mm; max-height: 17mm; width: {{ $widths['activity'] }}mm;">
                        <div class="header-cell header-cell-top">Kegiatan</div>
                    </th>
                    <th colspan="{{ $numExecutors }}" style="height: {{ $config['header']['row1_height_mm'] }}mm; max-height: {{ $config['header']['row1_height_mm'] }}mm;">
                        <div class="header-cell">Pelaksana</div>
                    </th>
                    <th colspan="3" style="height: {{ $config['header']['row1_height_mm'] }}mm; max-height: {{ $config['header']['row1_height_mm'] }}mm;">
                        <div class="header-cell">Mutu Baku</div>
                    </th>
                    <th rowspan="2" class="header-span-top" style="height: 17mm; max-height: 17mm; width: {{ $widths['mutu'] }}mm;">
                        <div class="header-cell header-cell-top">Keterangan</div>
                    </th>
                </tr>
                <tr style="height: {{ $config['header']['row2_height_mm'] }}mm; max-height: {{ $config['header']['row2_height_mm'] }}mm;">
                    @foreach ($list as $name)
                        <th style="height: {{ $config['header']['row2_height_mm'] }}mm; max-height: {{ $config['header']['row2_height_mm'] }}mm; width: {{ $widths['executor'] }}mm;">
                            <div class="header-cell">{{ $name }}</div>
                        </th>
                    @endforeach
                    <th style="height: {{ $config['header']['row2_height_mm'] }}mm; max-height: {{ $config['header']['row2_height_mm'] }}mm; width: {{ $widths['mutu'] }}mm;">
                        <div class="header-cell">Kelengkapan</div>
                    </th>
                    <th style="height: {{ $config['header']['row2_height_mm'] }}mm; max-height: {{ $config['header']['row2_height_mm'] }}mm; width: {{ $widths['mutu'] }}mm;">
                        <div class="header-cell">Waktu</div>
                    </th>
                    <th style="height: {{ $config['header']['row2_height_mm'] }}mm; max-height: {{ $config['header']['row2_height_mm'] }}mm; width: {{ $widths['mutu'] }}mm;">
                        <div class="header-cell">Output</div>
                    </th>
                </tr>
                <tr style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;">
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">(1)</div></th>
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">(2)</div></th>
                    @foreach ($list as $i => $name)
                        <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">({{ 3 + $i }})</div></th>
                    @endforeach
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">({{ 3 + $numExecutors }})</div></th>
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">({{ 4 + $numExecutors }})</div></th>
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">({{ 5 + $numExecutors }})</div></th>
                    <th style="height: {{ $config['header']['row3_height_mm'] }}mm; max-height: {{ $config['header']['row3_height_mm'] }}mm;"><div class="header-cell">({{ 6 + $numExecutors }})</div></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pageRows as $localIdx => $pageRow)
                    @php
                        $isConnector = ($pageRow['type'] ?? 'activity') === 'connector';
                        $act = $pageRow['activity'] ?? null;
                        $height = $isConnector
                            ? (float) ($pageRow['height_mm'] ?? 12.0)
                            : min($config['row']['max_height_mm'], max($config['row']['min_height_mm'], $pageRow['height_mm'] ?? $config['row']['min_height_mm']));
                        $row = $flowchart['rows'][$localIdx] ?? null;
                    @endphp
                    <tr style="height: {{ $height }}mm; max-height: {{ $height }}mm;" class="sop-table-row" data-row-type="{{ $isConnector ? 'connector' : 'activity' }}">
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['no'] }}mm; position: relative; overflow: visible;">
                            <div class="cell" style="display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                @if (!$isConnector && $act)
                                    {{ is_object($act) ? ($act->urutan ?? $pageRow['number']) : ($act['urutan'] ?? $pageRow['number']) }}
                                @else
                                    &nbsp;
                                @endif
                            </div>
                            @if ($row)
                                <svg class="flow-svg" width="277mm" height="{{ $height }}mm" viewBox="0 0 277 {{ $height }}" preserveAspectRatio="xMidYMid meet">
                                    {{-- Connecting Lines --}}
                                    @foreach ($row['lines'] as $line)
                                        <line x1="{{ $line['x1'] }}" y1="{{ $line['y1'] }}" x2="{{ $line['x2'] }}" y2="{{ $line['y2'] }}" stroke="#000" stroke-width="0.3" />
                                    @endforeach

                                    {{-- Arrowheads --}}
                                    @foreach ($row['arrows'] as $arr)
                                        <polygon points="{{ $arr['points'] }}" fill="#000000" style="print-color-adjust: exact; -webkit-print-color-adjust: exact;" />
                                    @endforeach

                                    {{-- Flowchart Shape (Activity) --}}
                                    @if (!empty($row['shape']))
                                        @php
                                            $shape = $row['shape'];
                                            $st = $shape['type'];
                                            $cx = $shape['cx'];
                                            $cy = $shape['cy'];
                                            $w = $shape['w'];
                                            $h = $shape['h'];
                                            $left = $shape['left'];
                                            $top = $cy - ($h / 2.0);
                                        @endphp

                                        @if ($st === 'start' || $st === 'end')
                                            <rect x="{{ $left }}" y="{{ $top }}" width="{{ $w }}" height="{{ $h }}" rx="{{ $h / 2.0 }}" ry="{{ $h / 2.0 }}" fill="#fff" stroke="#000" stroke-width="0.35" />
                                            <text x="{{ $cx }}" y="{{ $cy }}" text-anchor="middle" dominant-baseline="central" font-family="Arial, Helvetica, sans-serif" font-size="2.47" font-weight="600" fill="#000">{{ $shape['label'] }}</text>
                                        @elseif ($st === 'decision')
                                            @php
                                                $pts = sprintf('%.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                                                    $cx, $cy - ($h / 2.0),
                                                    $left + $w, $cy,
                                                    $cx, $cy + ($h / 2.0),
                                                    $left, $cy
                                                );
                                            @endphp
                                            <polygon points="{{ $pts }}" fill="#fff" stroke="#000" stroke-width="0.35" />
                                        @else
                                            <rect x="{{ $left }}" y="{{ $top }}" width="{{ $w }}" height="{{ $h }}" fill="#fff" stroke="#000" stroke-width="0.35" />
                                        @endif
                                    @endif

                                    {{-- Off-Page Connectors --}}
                                    @if (!empty($row['connectors']))
                                        @foreach ($row['connectors'] as $c)
                                            @php
                                                $cw = $c['w'] ?? min($widths['executor'] - 6.0, 14.0);
                                                $ch = $c['h'] ?? 9.0;
                                                $ccx = $c['cx'];
                                                $ctop = $c['top'] ?? 1.5;
                                                $cleft = $ccx - ($cw / 2.0);
                                                $cright = $ccx + ($cw / 2.0);
                                                $cshoulder = $ctop + (0.62 * $ch);
                                                $ctip = $ctop + $ch;
                                                $pts = $c['points'] ?? sprintf('%.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                                                    $cleft, $ctop,
                                                    $cright, $ctop,
                                                    $cright, $cshoulder,
                                                    $ccx, $ctip,
                                                    $cleft, $cshoulder
                                                );
                                            @endphp
                                            <polygon points="{{ $pts }}" fill="#ffffff" stroke="#000000" stroke-width="0.3" style="print-color-adjust: exact; -webkit-print-color-adjust: exact;" />
                                            <text x="{{ $ccx }}" y="{{ $c['cy_label'] ?? ($ctop + ($ch * 0.42)) }}" text-anchor="middle" dominant-baseline="central" font-family="Arial, 'Liberation Sans', sans-serif" font-size="3.2" font-weight="bold" fill="#000000">{{ $c['label'] }}</text>
                                        @endforeach
                                    @endif

                                    {{-- Labels (Ya / Tidak) --}}
                                    @foreach ($row['labels'] as $lbl)
                                        <text x="{{ $lbl['x'] }}" y="{{ $lbl['y'] }}" text-anchor="{{ $lbl['anchor'] }}" font-family="Arial, 'Liberation Sans', sans-serif" font-size="2.5" font-weight="bold" fill="#000" stroke="#ffffff" stroke-width="0.8" paint-order="stroke fill">{{ $lbl['text'] }}</text>
                                    @endforeach
                                </svg>
                            @endif
                        </td>
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['activity'] }}mm;">
                            <div class="cell">{{ !$isConnector && $act ? (is_object($act) ? ($act->uraian ?? '') : ($act['uraian'] ?? '')) : '' }}</div>
                        </td>
                        @foreach ($list as $executorIndex => $name)
                            <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['executor'] }}mm;">
                                <div class="cell" style="padding: 0;">&nbsp;</div>
                            </td>
                        @endforeach
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['mutu'] }}mm;">
                            @php $valInput = !$isConnector && $act ? (is_object($act) ? ($act->input ?? '') : ($act['input'] ?? '')) : ''; @endphp
                            @if ($valInput !== '' && $valInput !== null)@if($valInput === '-')-@else<div class="cell">{{ $valInput }}</div>@endif @endif
                        </td>
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['mutu'] }}mm;">
                            @php $valWaktu = !$isConnector && $act ? (is_object($act) ? ($act->waktu ?? '') : ($act['waktu'] ?? '')) : ''; @endphp
                            @if ($valWaktu !== '' && $valWaktu !== null)@if($valWaktu === '-')-@else<div class="cell">{{ $valWaktu }}</div>@endif @endif
                        </td>
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['mutu'] }}mm;">
                            @php $valOutput = !$isConnector && $act ? (is_object($act) ? ($act->output ?? '') : ($act['output'] ?? '')) : ''; @endphp
                            @if ($valOutput !== '' && $valOutput !== null)@if($valOutput === '-')-@else<div class="cell">{{ $valOutput }}</div>@endif @endif
                        </td>
                        <td style="height: {{ $height }}mm; max-height: {{ $height }}mm; width: {{ $widths['mutu'] }}mm;">
                            @php $valKet = !$isConnector && $act ? (is_object($act) ? ($act->keterangan ?? '') : ($act['keterangan'] ?? '')) : ''; @endphp
                            @if ($valKet !== '' && $valKet !== null)@if($valKet === '-')-@else<div class="cell">{{ $valKet }}</div>@endif @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endforeach
