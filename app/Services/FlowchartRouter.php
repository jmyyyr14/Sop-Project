<?php

namespace App\Services;

use App\Models\Sop;
use Illuminate\Support\Facades\Log;

class FlowchartRouter
{
    public const TOTAL_EXECUTOR_WIDTH_MM = 131.0;

    public const DEFAULT_MIN_ROW_HEIGHT_MM = 18.0;

    public const DEFAULT_DECISION_MIN_ROW_HEIGHT_MM = 22.0;

    public const ARROW_LENGTH_MM = 2.4;

    public const ARROW_HALF_WIDTH_MM = 0.9;

    public const FONT_SIZE_LABEL_MM = 2.5;

    public const CORRIDOR_SPACING_MM = 2.0;

    public const MIN_SEGMENT_MM = 3.0;

    public static function getExecutorOffset(): float
    {
        $noWidth = (float) config('sop_layout.columns.no_mm', 8.0);
        $actWidth = (float) config('sop_layout.columns.aktivitas_mm', 50.0);

        return $noWidth + $actWidth; // 58.0mm
    }

    public static function getColWidth(int $numExecutors): float
    {
        $pageWidth = (float) config('sop_layout.page_width_mm', 277.0);
        $noWidth = (float) config('sop_layout.columns.no_mm', 8.0);
        $actWidth = (float) config('sop_layout.columns.aktivitas_mm', 50.0);
        $mutuWidth = (float) config('sop_layout.columns.mutu_baku_mm', 22.0);
        $minExecWidth = (float) config('sop_layout.columns.executor_min_mm', 18.0);

        $totalExecutorWidth = $pageWidth - $noWidth - $actWidth - (4 * $mutuWidth);
        $numExecutors = max(1, $numExecutors);

        return max($minExecWidth, $totalExecutorWidth / $numExecutors);
    }

    /**
     * Single source of truth for arrowhead geometry (Requirement 3A & 6).
     * Triangle with length 2.4mm and width 1.8mm (±0.9mm), tip at ($xt, $yt).
     *
     * @param  string  $arah  'down'|'turun'|'up'|'naik'|'right'|'kanan'|'left'|'kiri'
     * @return array{
     *     tip: array{x: float, y: float},
     *     base1: array{x: float, y: float},
     *     base2: array{x: float, y: float},
     *     baseCenter: array{x: float, y: float},
     *     points: string,
     *     direction: string,
     *     polygon: array{tip: array{x: float, y: float}, base1: array{x: float, y: float}, base2: array{x: float, y: float}}
     * }
     */
    public static function arrowhead(float $xt, float $yt, string $arah): array
    {
        $len = self::ARROW_LENGTH_MM; // 2.4mm
        $hw = self::ARROW_HALF_WIDTH_MM; // 0.9mm (total width 1.8mm)

        $norm = match (strtolower(trim($arah))) {
            'down', 'turun', 'bawah' => 'down',
            'up', 'naik', 'atas' => 'up',
            'right', 'kanan' => 'right',
            'left', 'kiri' => 'left',
            default => 'down',
        };

        if ($norm === 'down') {
            $tip = ['x' => $xt, 'y' => $yt];
            $base1 = ['x' => $xt - $hw, 'y' => $yt - $len];
            $base2 = ['x' => $xt + $hw, 'y' => $yt - $len];
            $baseCenter = ['x' => $xt, 'y' => $yt - $len];
        } elseif ($norm === 'up') {
            $tip = ['x' => $xt, 'y' => $yt];
            $base1 = ['x' => $xt - $hw, 'y' => $yt + $len];
            $base2 = ['x' => $xt + $hw, 'y' => $yt + $len];
            $baseCenter = ['x' => $xt, 'y' => $yt + $len];
        } elseif ($norm === 'right') {
            $tip = ['x' => $xt, 'y' => $yt];
            $base1 = ['x' => $xt - $len, 'y' => $yt - $hw];
            $base2 = ['x' => $xt - $len, 'y' => $yt + $hw];
            $baseCenter = ['x' => $xt - $len, 'y' => $yt];
        } else {
            // left
            $tip = ['x' => $xt, 'y' => $yt];
            $base1 = ['x' => $xt + $len, 'y' => $yt - $hw];
            $base2 = ['x' => $xt + $len, 'y' => $yt + $hw];
            $baseCenter = ['x' => $xt + $len, 'y' => $yt];
        }

        $points = sprintf(
            '%.2f,%.2f %.2f,%.2f %.2f,%.2f',
            $tip['x'], $tip['y'],
            $base1['x'], $base1['y'],
            $base2['x'], $base2['y']
        );

        return [
            'tip' => $tip,
            'base1' => $base1,
            'base2' => $base2,
            'baseCenter' => $baseCenter,
            'points' => $points,
            'direction' => $norm,
            'polygon' => [
                'tip' => $tip,
                'base1' => $base1,
                'base2' => $base2,
            ],
        ];
    }

    /**
     * Compute bounding box for a branch label ('Ya' / 'Tidak') in SVG mm coordinates.
     * Width = strlen(text) * 1.5 + 1.0, Height = 3.0mm.
     *
     * @param  array{text: string, x: float, y: float, anchor?: string}  $label
     * @return array{left: float, top: float, right: float, bottom: float, w: float, h: float}
     */
    public static function getLabelBoundingBox(array $label): array
    {
        $text = (string) ($label['text'] ?? '');
        $w = (strlen($text) * 1.5) + 1.0;
        $h = 3.0;
        $x = (float) ($label['x'] ?? 0.0);
        $y = (float) ($label['y'] ?? 0.0);
        $anchor = $label['anchor'] ?? 'start';

        if ($anchor === 'end') {
            $left = $x - $w;
            $right = $x;
        } elseif ($anchor === 'middle') {
            $left = $x - ($w / 2.0);
            $right = $x + ($w / 2.0);
        } else {
            $left = $x;
            $right = $x + $w;
        }

        // Alphabetic baseline $y: text extends ~2.65mm above and ~0.35mm below baseline
        $top = $y - 2.65;
        $bottom = $y + 0.35;

        return [
            'left' => $left,
            'top' => $top,
            'right' => $right,
            'bottom' => $bottom,
            'w' => $w,
            'h' => $h,
        ];
    }

    /**
     * Generate flowchart routing primitives for an SOP.
     *
     * @param  Sop|array|null  $sop
     * @param  mixed  $executors
     * @param  mixed  $activities
     */
    public static function route(
        $sop = null,
        $executors = null,
        $activities = null,
        ?array $activityPageMap = null,
        int $currentPage = 0,
        ?array $rowHeights = null,
        ?array $pageRows = null
    ): array {
        $router = new self;

        return $router->build($sop, $executors, $activities, $activityPageMap, $currentPage, $rowHeights, $pageRows);
    }

    /**
     * Build the flowchart data structure with:
     * - One Port One Line allocation (Requirement 2),
     * - Ordered route selection: Straight -> L -> Z -> Full Corridor with cost minimization (Requirement 3),
     * - Whole-path corridor reservation with 2mm spacing and >=3mm segment enforcement (Requirement 4),
     * - Collision-free label placement (Requirement 5),
     * - Unified arrowhead geometry including 'up'/'naik' (Requirement 6).
     */
    public function build(
        $sop = null,
        $executors = null,
        $activities = null,
        ?array $activityPageMap = null,
        int $currentPage = 0,
        ?array $rowHeights = null,
        ?array $pageRows = null
    ): array {
        // 1. Normalize Executors
        $execList = $this->normalizeExecutors($sop, $executors);
        $numExecutors = max(1, count($execList));
        $colWidth = self::getColWidth($numExecutors);
        $offset = self::getExecutorOffset();

        $executorColMap = [];
        foreach ($execList as $idx => $ex) {
            $exId = $ex['id'] ?? null;
            if ($exId !== null && $exId !== '') {
                $executorColMap[(string) $exId] = $idx;
            }
        }

        // 2. Normalize Activities
        $actList = $this->normalizeActivities($sop, $activities);

        $activityRowMap = [];
        foreach ($actList as $idx => $act) {
            $actId = $act['id'] ?? null;
            if ($actId !== null && $actId !== '') {
                $activityRowMap[(string) $actId] = $idx;
            }
            if (! empty($act['temp_id'])) {
                $activityRowMap[(string) $act['temp_id']] = $idx;
            }
        }

        // 3. Fallback pageRows if not provided
        if ($pageRows === null) {
            $pageRows = [];
            foreach ($actList as $idx => $act) {
                $shape = $act['shape'] ?? 'process';
                $defaultH = ($shape === 'decision')
                    ? self::DEFAULT_DECISION_MIN_ROW_HEIGHT_MM
                    : self::DEFAULT_MIN_ROW_HEIGHT_MM;

                $pageRows[] = [
                    'type' => 'activity',
                    'activity' => $act,
                    'activity_index' => $idx,
                    'height_mm' => $rowHeights[$idx] ?? $defaultH,
                    'number' => $idx + 1,
                ];
            }
        }

        // 4. Compute Shape Geometry & Cumulative Global Y for Each Row
        $rows = [];
        $hasConnectorRows = false;
        $pendingLabels = [];
        $usedPorts = []; // rowIdx => ['top' => int, 'bottom' => int, 'left' => int, 'right' => int]
        $rowStartY = [];
        $cumY = 0.0;

        foreach ($pageRows as $localIdx => $pRow) {
            $rType = $pRow['type'] ?? 'activity';
            $usedPorts[$localIdx] = ['top' => 0, 'bottom' => 0, 'left' => 0, 'right' => 0];

            if ($rType === 'connector') {
                $rowH = (float) ($pRow['height_mm'] ?? ($rowHeights[$localIdx] ?? 12.0));
                $rowStartY[$localIdx] = $cumY;
                $cumY += $rowH;

                $hasConnectorRows = true;
                $connectors = $pRow['connectors'] ?? [];
                $connList = [];
                $dir = $pRow['connector_direction'] ?? 'in';

                foreach ($connectors as $c) {
                    $col = (int) ($c['kolomPelaksana'] ?? $c['col'] ?? 0);
                    $cx = $offset + ($col * $colWidth) + ($colWidth / 2.0);
                    $w = min($colWidth - 6.0, 14.0);
                    if ($w < 8.0) {
                        $w = max(6.0, $colWidth - 2.0);
                    }
                    $h = 9.0;
                    $cDir = $c['arah'] ?? $dir;
                    $cy = ($cDir === 'out') ? max($rowH / 2.0, 7.0) : ($rowH / 2.0);
                    if ($cy + ($h / 2.0) > $rowH) {
                        $cy = $rowH / 2.0;
                    }
                    $top = $cy - ($h / 2.0);
                    $bottom = $top + $h;
                    $left = $cx - ($w / 2.0);
                    $right = $cx + ($w / 2.0);
                    $shoulderY = $top + (0.62 * $h);
                    $pts = sprintf(
                        '%.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                        $left, $top,
                        $right, $top,
                        $right, $shoulderY,
                        $cx, $bottom,
                        $left, $shoulderY
                    );
                    $connList[] = [
                        'label' => $c['label'],
                        'arah' => $c['arah'],
                        'col' => $col,
                        'cx' => $cx,
                        'cy' => $cy,
                        'height' => $rowH,
                        'top' => $top,
                        'bottom' => $bottom,
                        'left' => $left,
                        'right' => $right,
                        'w' => $w,
                        'h' => $h,
                        'points' => $pts,
                        'cy_label' => $top + ($h * 0.42),
                        'target_activity_id' => $c['target_activity_id'] ?? null,
                        'source_activity_id' => $c['source_activity_id'] ?? null,
                        'target_act_idx' => $c['target_act_idx'] ?? null,
                        'source_act_idx' => $c['source_act_idx'] ?? null,
                        'branch_label' => $c['branch_label'] ?? null,
                        'type' => 'connector_'.($c['arah'] ?? 'out'),
                    ];
                }

                $rows[$localIdx] = [
                    'type' => 'connector',
                    'connector_direction' => $dir,
                    'index' => $localIdx,
                    'height' => $rowH,
                    'shape' => null,
                    'col' => ! empty($connList) ? $connList[0]['col'] : 0,
                    'connectors' => $connList,
                    'lines' => [],
                    'arrows' => [],
                    'labels' => [],
                ];
            } else {
                $act = $pRow['activity'];
                $globalIdx = $pRow['activity_index'] ?? $localIdx;
                $exId = (string) ($act['executor_id'] ?? (is_object($act) ? ($act->executor_id ?? '') : '') ?? '');
                $col = $executorColMap[$exId] ?? 0;
                if ($col >= $numExecutors) {
                    $col = 0;
                }

                $shapeType = $act['shape'] ?? (is_object($act) ? ($act->shape ?? 'process') : 'process');
                if ($shapeType === 'start_end') {
                    $shapeType = ($globalIdx === 0) ? 'start' : 'end';
                }
                if (! in_array($shapeType, ['start', 'end', 'process', 'decision'], true)) {
                    $shapeType = 'process';
                }

                $minHForShape = ($shapeType === 'decision')
                    ? self::DEFAULT_DECISION_MIN_ROW_HEIGHT_MM
                    : self::DEFAULT_MIN_ROW_HEIGHT_MM;
                $rawRowH = (float) ($pRow['height_mm'] ?? ($rowHeights[$localIdx] ?? $minHForShape));
                $rowH = ($shapeType === 'decision') ? max($minHForShape, $rawRowH) : $rawRowH;

                $rowStartY[$localIdx] = $cumY;
                $cumY += $rowH;

                $w = ($shapeType === 'decision')
                    ? min(22.0, max(12.0, $colWidth - 9.0))
                    : min(24.0, max(12.0, $colWidth - 6.0));
                $h = match ($shapeType) {
                    'process' => 11.0,
                    'decision' => 14.0,
                    'start', 'end' => 9.0,
                };

                $cx = $offset + ($col * $colWidth) + ($colWidth / 2.0);
                $cy = $rowH / 2.0;

                $actShape = [
                    'type' => $shapeType,
                    'cx' => $cx,
                    'cy' => $cy,
                    'height' => $rowH,
                    'w' => $w,
                    'h' => $h,
                    'left' => $cx - ($w / 2.0),
                    'right' => $cx + ($w / 2.0),
                    'top' => $cy - ($h / 2.0),
                    'bottom' => $cy + ($h / 2.0),
                    'label' => match ($shapeType) {
                        'start' => 'Mulai',
                        'end' => 'Selesai',
                        default => '',
                    },
                ];

                $connList = [];
                $linesList = [];
                $arrowsList = [];
                $labelsList = [];

                $inlineConnectors = $pRow['inline_connectors'] ?? $pRow['connectors'] ?? [];
                foreach ($inlineConnectors as $ic) {
                    $connCol = (int) ($ic['col'] ?? 0);
                    $connCx = $offset + ($connCol * $colWidth) + ($colWidth / 2.0);
                    $cw = min($colWidth - 6.0, 14.0);
                    if ($cw < 8.0) {
                        $cw = max(6.0, $colWidth - 2.0);
                    }
                    $ch = 9.0;
                    $connCy = $cy;
                    $cTop = $connCy - ($ch / 2.0);
                    $cBottom = $cTop + $ch;
                    $cLeft = $connCx - ($cw / 2.0);
                    $cRight = $connCx + ($cw / 2.0);
                    $cShoulderY = $cTop + (0.62 * $ch);
                    $pts = sprintf(
                        '%.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                        $cLeft, $cTop,
                        $cRight, $cTop,
                        $cRight, $cShoulderY,
                        $connCx, $cBottom,
                        $cLeft, $cShoulderY
                    );

                    $connItem = [
                        'label' => $ic['label'],
                        'arah' => $ic['arah'],
                        'col' => $connCol,
                        'kolomPelaksana' => $connCol,
                        'cx' => $connCx,
                        'cy' => $connCy,
                        'height' => $rowH,
                        'top' => $cTop,
                        'bottom' => $cBottom,
                        'left' => $cLeft,
                        'right' => $cRight,
                        'w' => $cw,
                        'h' => $ch,
                        'points' => $pts,
                        'cy_label' => $cTop + ($ch * 0.42),
                        'side' => $ic['side'] ?? (($connCol < $col) ? 'left' : 'right'),
                        'branch_label' => $ic['branch_label'] ?? null,
                        'target_act_idx' => $ic['target_act_idx'] ?? null,
                        'source_act_idx' => $ic['source_act_idx'] ?? null,
                        'target_activity_id' => $ic['target_activity_id'] ?? null,
                        'source_activity_id' => $ic['source_activity_id'] ?? null,
                        'is_inline' => true,
                        'type' => 'connector_'.($ic['arah'] ?? 'out'),
                    ];
                    $connList[] = $connItem;

                    $side = $connItem['side'];
                    $usedPorts[$localIdx][$side] = ($usedPorts[$localIdx][$side] ?? 0) + 1;

                    if ($ic['arah'] === 'out') {
                        if ($side === 'right') {
                            $xStart = $actShape['right'];
                            $arr = $this->buildArrow($connItem, 'right', $cy);
                            $xBase = $arr['baseCenter']['x'];

                            $linesList[] = [
                                'x1' => $xStart, 'y1' => $cy,
                                'x2' => $xBase,  'y2' => $cy,
                                'type' => 'horizontal-inline-out',
                            ];
                            $arrowsList[] = $arr;

                            if ($shapeType === 'decision' && ! empty($ic['branch_label'])) {
                                $pendingLabels[$localIdx][] = [
                                    'text' => $ic['branch_label'],
                                    'exit_side' => 'right',
                                    'x_port' => $xStart,
                                    'y_port' => $cy,
                                    'x_turn' => $xBase,
                                    'y_turn' => $cy,
                                    'x_next' => $xBase,
                                    'y_next' => $cy,
                                ];
                            }
                        } else {
                            $xStart = $actShape['left'];
                            $arr = $this->buildArrow($connItem, 'left', $cy);
                            $xBase = $arr['baseCenter']['x'];

                            $linesList[] = [
                                'x1' => $xStart, 'y1' => $cy,
                                'x2' => $xBase,  'y2' => $cy,
                                'type' => 'horizontal-inline-out',
                            ];
                            $arrowsList[] = $arr;

                            if ($shapeType === 'decision' && ! empty($ic['branch_label'])) {
                                $pendingLabels[$localIdx][] = [
                                    'text' => $ic['branch_label'],
                                    'exit_side' => 'left',
                                    'x_port' => $xStart,
                                    'y_port' => $cy,
                                    'x_turn' => $xBase,
                                    'y_turn' => $cy,
                                    'x_next' => $xBase,
                                    'y_next' => $cy,
                                ];
                            }
                        }
                    } else {
                        if ($side === 'left') {
                            $xStart = $cRight;
                            $arr = $this->buildArrow($actShape, 'right', $cy);
                            $xBase = $arr['baseCenter']['x'];

                            $linesList[] = [
                                'x1' => $xStart, 'y1' => $cy,
                                'x2' => $xBase,  'y2' => $cy,
                                'type' => 'horizontal-inline-in',
                            ];
                            $arrowsList[] = $arr;
                        } else {
                            $xStart = $cLeft;
                            $arr = $this->buildArrow($actShape, 'left', $cy);
                            $xBase = $arr['baseCenter']['x'];

                            $linesList[] = [
                                'x1' => $xStart, 'y1' => $cy,
                                'x2' => $xBase,  'y2' => $cy,
                                'type' => 'horizontal-inline-in',
                            ];
                            $arrowsList[] = $arr;
                        }
                    }
                }

                $rows[$localIdx] = [
                    'type' => 'activity',
                    'index' => $localIdx,
                    'global_index' => $globalIdx,
                    'activity' => $act,
                    'col' => $col,
                    'height' => $rowH,
                    'shape' => $actShape,
                    'connectors' => $connList,
                    'lines' => $linesList,
                    'arrows' => $arrowsList,
                    'labels' => $labelsList,
                ];
            }
        }

        // 5. Collect All Branches & Allocate Source Ports (Phase 1: Port Allocation)
        $allEdgeRequests = [];
        $interpageRequests = [];

        foreach ($rows as $srcIdx => $srcRow) {
            if ($srcRow['type'] !== 'activity') {
                continue;
            }

            $act = $srcRow['activity'];
            $shapeType = $srcRow['shape']['type'];
            if ($shapeType === 'end') {
                continue;
            }

            $branches = [];
            if ($shapeType === 'decision') {
                $yesSideRaw = is_array($act) ? ($act['yes_side'] ?? null) : ($act->yes_side ?? null);
                $noSideRaw = is_array($act) ? ($act['no_side'] ?? null) : ($act->no_side ?? null);

                $branches[] = [
                    'label' => 'Ya',
                    'target_id' => is_array($act) ? ($act['yes_activity_id'] ?? null) : ($act->yes_activity_id ?? null),
                    'manual_side' => $this->normalizeManualSide($yesSideRaw),
                ];
                $branches[] = [
                    'label' => 'Tidak',
                    'target_id' => is_array($act) ? ($act['no_activity_id'] ?? null) : ($act->no_activity_id ?? null),
                    'manual_side' => $this->normalizeManualSide($noSideRaw),
                ];
            } else {
                $nextId = is_array($act) ? ($act['next_activity_id'] ?? null) : ($act->next_activity_id ?? null);
                $branches[] = [
                    'label' => null,
                    'target_id' => $nextId,
                    'manual_side' => null,
                ];
            }

            $rowUsedSides = [];
            foreach (['top', 'bottom', 'left', 'right'] as $pName) {
                if (($usedPorts[$srcIdx][$pName] ?? 0) > 0) {
                    $rowUsedSides[] = $pName;
                }
            }

            foreach ($branches as &$b) {
                foreach ($srcRow['connectors'] as $c) {
                    if (! empty($c['is_inline']) && ($c['arah'] ?? '') === 'out') {
                        if (($c['branch_label'] ?? null) === ($b['label'] ?? null)) {
                            $b['handled_inline'] = true;
                            $b['exit_side'] = $c['side'] ?? 'right';
                            break;
                        }
                    }
                }
                if (! empty($b['handled_inline'])) {
                    continue;
                }

                $targetId = (string) ($b['target_id'] ?? '');
                $foundConnector = null;
                $connRowIdx = null;
                $connItemIdx = null;

                foreach ($rows as $rIdx => $r) {
                    if ($r['type'] === 'connector') {
                        foreach ($r['connectors'] as $cIdx => $c) {
                            if (($c['arah'] ?? '') !== 'out') {
                                continue;
                            }
                            $matchSrc = false;
                            $srcActId = (string) ($act['id'] ?? (is_object($act) ? ($act->id ?? '') : '') ?? '');
                            $srcTempId = (string) ($act['temp_id'] ?? (is_object($act) ? ($act->temp_id ?? '') : '') ?? '');
                            $srcGlobal = $srcRow['global_index'] ?? $srcIdx;

                            if ($c['source_activity_id'] !== null && $c['source_activity_id'] !== '') {
                                if ((string) $c['source_activity_id'] === $srcActId || (string) $c['source_activity_id'] === $srcTempId) {
                                    $matchSrc = true;
                                }
                            } elseif ($c['source_act_idx'] !== null) {
                                if ($c['source_act_idx'] === $srcGlobal) {
                                    $matchSrc = true;
                                }
                            }

                            if ($matchSrc && ($c['branch_label'] === $b['label'])) {
                                $foundConnector = $c;
                                $connRowIdx = $rIdx;
                                $connItemIdx = $cIdx;
                                break 2;
                            }
                        }
                    }
                }

                if ($foundConnector !== null) {
                    $b['target_idx'] = $connRowIdx;
                    $b['target_connector'] = $foundConnector;
                    $b['target_connector_idx'] = $connItemIdx;
                    $b['is_connector'] = true;
                    $b['target_col'] = $foundConnector['col'];

                    continue;
                }

                if ($activityPageMap !== null) {
                    $targetInfo = $activityPageMap[$targetId] ?? null;
                    if ($targetInfo && ($targetInfo['page'] ?? null) === $currentPage) {
                        $b['target_idx'] = $targetInfo['local_index'];
                    } elseif ($targetInfo) {
                        $b['target_idx'] = null;
                        $b['interpage'] = $targetInfo;
                    } elseif ($b['label'] === null && ($srcIdx + 1 < count($rows)) && $rows[$srcIdx + 1]['type'] === 'activity') {
                        $b['target_idx'] = $srcIdx + 1;
                    } else {
                        $b['target_idx'] = null;
                    }
                } else {
                    if ($targetId !== '' && isset($activityRowMap[$targetId])) {
                        $b['target_idx'] = $activityRowMap[$targetId];
                    } elseif ($b['label'] === null) {
                        $b['target_idx'] = ($srcIdx + 1 < count($rows)) ? ($srcIdx + 1) : null;
                    } else {
                        $b['target_idx'] = null;
                    }
                }

                if (isset($b['target_idx']) && $b['target_idx'] !== null && isset($rows[$b['target_idx']])) {
                    $b['target_col'] = $rows[$b['target_idx']]['col'];
                } else {
                    $b['target_col'] = $srcRow['col'];
                }
            }
            unset($b);

            if ($shapeType === 'decision') {
                $this->assignDecisionExitSides($branches, $srcIdx, $srcRow['col'], $currentPage, $rowUsedSides);
            } else {
                foreach ($branches as &$b) {
                    if (! empty($b['handled_inline'])) {
                        continue;
                    }
                    $tgtIdx = $b['target_idx'];
                    if ($tgtIdx === null || ! isset($rows[$tgtIdx])) {
                        if (! empty($b['interpage'])) {
                            $b['exit_side'] = 'bottom';
                        }

                        continue;
                    }
                    $tgtCol = $b['target_col'] ?? $rows[$tgtIdx]['col'];
                    $srcCol = $srcRow['col'];
                    if ($tgtIdx > $srcIdx) {
                        if ($tgtCol === $srcCol && ! $this->hasShapeInColumnBetween($rows, $srcCol, $srcIdx, $tgtIdx)) {
                            $b['exit_side'] = 'bottom';
                        } else {
                            $b['exit_side'] = ($tgtCol < $srcCol) ? 'left' : 'right';
                        }
                    } else {
                        $b['exit_side'] = ($tgtCol < $srcCol) ? 'left' : 'right';
                    }
                }
                unset($b);
            }

            foreach ($branches as $b) {
                if (! empty($b['handled_inline'])) {
                    continue;
                }
                $exitSide = $b['exit_side'] ?? 'bottom';
                $tgtIdx = $b['target_idx'] ?? null;

                if ($tgtIdx !== null && isset($rows[$tgtIdx])) {
                    $usedPorts[$srcIdx][$exitSide] = ($usedPorts[$srcIdx][$exitSide] ?? 0) + 1;
                    $allEdgeRequests[] = [
                        'src_idx' => $srcIdx,
                        'tgt_idx' => $tgtIdx,
                        'branch' => $b,
                        'src_port' => $exitSide,
                    ];
                } elseif (! empty($b['interpage'])) {
                    $usedPorts[$srcIdx][$exitSide] = ($usedPorts[$srcIdx][$exitSide] ?? 0) + 1;
                    $interpageRequests[] = [
                        'src_idx' => $srcIdx,
                        'branch' => $b,
                    ];
                }
            }
        }

        // 6. Sort Edge Requests by Priority so Adjacent Forward Edges Allocate Target 'top' Port First,
        //    Then Forward Jumps, Then Upward Return Loops (Requirement 2 & 3)
        usort($allEdgeRequests, function (array $a, array $b): int {
            $isFwdA = ($a['tgt_idx'] > $a['src_idx']);
            $isFwdB = ($b['tgt_idx'] > $b['src_idx']);
            $isAdjA = ($a['tgt_idx'] === $a['src_idx'] + 1);
            $isAdjB = ($b['tgt_idx'] === $b['src_idx'] + 1);

            $catA = $isAdjA ? 1 : ($isFwdA ? 2 : 3);
            $catB = $isAdjB ? 1 : ($isFwdB ? 2 : 3);

            if ($catA !== $catB) {
                return $catA <=> $catB;
            }

            $distA = abs($a['tgt_idx'] - $a['src_idx']);
            $distB = abs($b['tgt_idx'] - $b['src_idx']);
            if ($distA !== $distB) {
                return $distA <=> $distB;
            }

            return $a['src_idx'] <=> $b['src_idx'];
        });

        // 7. Route All Edges in Global Page Coordinates & Slice into Per-Row Primitives
        $placedPaths = [];

        foreach ($allEdgeRequests as $req) {
            $this->routeEdgeWithPortAndCostSelection(
                $rows,
                $rowStartY,
                $usedPorts,
                $placedPaths,
                $pendingLabels,
                $req['src_idx'],
                $req['tgt_idx'],
                $req['branch'],
                $colWidth,
                $offset,
                $numExecutors
            );
        }

        // Route interpage fallback branches (when connector rows are not used)
        $corridorCounters = [];
        foreach ($interpageRequests as $ireq) {
            $this->routeInterpageBranch(
                $rows,
                $ireq['src_idx'],
                $ireq['branch'],
                $colWidth,
                $corridorCounters,
                $offset,
                $rowHeights ?? [],
                $currentPage,
                $pendingLabels
            );
        }

        // 8. Route Connector In -> Target Activity (supports top-edge downward & bottom-edge upward)
        foreach ($rows as $connRowIdx => &$cRow) {
            if ($cRow['type'] !== 'connector') {
                continue;
            }

            foreach ($cRow['connectors'] as $c) {
                if (($c['arah'] ?? '') !== 'in') {
                    continue;
                }

                $tgtActIdx = $c['target_act_idx'];
                $tgtActId = (string) ($c['target_activity_id'] ?? '');

                $tgtLocalIdx = null;
                foreach ($rows as $rIdx => $r) {
                    if ($r['type'] === 'activity') {
                        $aid = (string) ($r['activity']['id'] ?? (is_object($r['activity']) ? ($r['activity']->id ?? '') : '') ?? '');
                        $tid = (string) ($r['activity']['temp_id'] ?? (is_object($r['activity']) ? ($r['activity']->temp_id ?? '') : '') ?? '');
                        $gIdx = $r['global_index'] ?? null;

                        if ($tgtActId !== '' && ($aid === $tgtActId || $tid === $tgtActId)) {
                            $tgtLocalIdx = $rIdx;
                            break;
                        }
                        if ($tgtActIdx !== null && $gIdx === $tgtActIdx) {
                            $tgtLocalIdx = $rIdx;
                            break;
                        }
                    }
                }

                if ($tgtLocalIdx === null || ! isset($rows[$tgtLocalIdx])) {
                    continue;
                }

                $tgtRow = &$rows[$tgtLocalIdx];
                $tgtShape = $tgtRow['shape'];
                $tgtCol = (int) $tgtRow['col'];
                $cCol = (int) $c['col'];
                $cx = $c['cx'];
                $cTop = $c['top'];
                $cBottom = $c['bottom'];
                $connRowH = (float) ($cRow['height'] ?? 12.0);

                $isDownward = $tgtLocalIdx > $connRowIdx;
                $minBetween = min($connRowIdx, $tgtLocalIdx);
                $maxBetween = max($connRowIdx, $tgtLocalIdx);
                $hasObstacle = $this->hasShapeInColumnBetween($rows, $cCol, $minBetween, $maxBetween);
                $tgtRowHeight = (float) ($rows[$tgtLocalIdx]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                $tgtCy = (float) ($tgtShape['cy'] ?? ($tgtRowHeight / 2.0));

                $verticalPort = $isDownward ? 'top' : 'bottom';
                $sameColumnClear = ($cCol === $tgtCol) && ! $hasObstacle && (($usedPorts[$tgtLocalIdx][$verticalPort] ?? 0) === 0);

                if ($sameColumnClear) {
                    $usedPorts[$tgtLocalIdx][$verticalPort] = ($usedPorts[$tgtLocalIdx][$verticalPort] ?? 0) + 1;
                    $cRow['lines'][] = $isDownward
                        ? ['x1' => $cx, 'y1' => $cBottom, 'x2' => $cx, 'y2' => $connRowH, 'type' => 'connector-in-exit']
                        : ['x1' => $cx, 'y1' => $cTop, 'x2' => $cx, 'y2' => 0.0, 'type' => 'connector-in-exit'];

                    for ($k = $minBetween + 1; $k < $maxBetween; $k++) {
                        $kRowH = (float) ($rows[$k]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                        $rows[$k]['lines'][] = [
                            'x1' => $cx, 'y1' => 0.0,
                            'x2' => $cx, 'y2' => $kRowH,
                            'type' => 'vertical-pass-through',
                        ];
                    }

                    $arrowDir = $isDownward ? 'down' : 'up';
                    $arr = $this->buildArrow($tgtShape, $arrowDir, $tgtCy);
                    $stopY = $arr['baseCenter']['y'];

                    if ($isDownward && $stopY > 0.0) {
                        $tgtRow['lines'][] = [
                            'x1' => $cx, 'y1' => 0.0,
                            'x2' => $cx, 'y2' => $stopY,
                            'type' => 'connector-in-entry',
                        ];
                    } elseif (! $isDownward && $stopY < $tgtRowHeight) {
                        $tgtRow['lines'][] = [
                            'x1' => $cx, 'y1' => $tgtRowHeight,
                            'x2' => $cx, 'y2' => $stopY,
                            'type' => 'connector-in-entry',
                        ];
                    }
                    $tgtRow['arrows'][] = $arr;
                } elseif ($cCol !== $tgtCol && ! $hasObstacle) {
                    $entrySide = ($cCol < $tgtCol) ? 'left' : 'right';
                    $arrowDir = ($cCol < $tgtCol) ? 'right' : 'left';
                    $existingOnSide = (int) ($usedPorts[$tgtLocalIdx][$entrySide] ?? 0);
                    $usedPorts[$tgtLocalIdx][$entrySide] = $existingOnSide + 1;

                    $cRow['lines'][] = $isDownward
                        ? ['x1' => $cx, 'y1' => $cBottom, 'x2' => $cx, 'y2' => $connRowH, 'type' => 'connector-in-exit']
                        : ['x1' => $cx, 'y1' => $cTop, 'x2' => $cx, 'y2' => 0.0, 'type' => 'connector-in-exit'];

                    for ($k = $minBetween + 1; $k < $maxBetween; $k++) {
                        $kRowH = (float) ($rows[$k]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                        $rows[$k]['lines'][] = [
                            'x1' => $cx, 'y1' => 0.0,
                            'x2' => $cx, 'y2' => $kRowH,
                            'type' => 'vertical-pass-through',
                        ];
                    }

                    $arr = $this->buildArrow($tgtShape, $arrowDir, $tgtCy);
                    $stopX = $arr['baseCenter']['x'];
                    $entryStartY = $isDownward ? 0.0 : $tgtRowHeight;

                    $tgtRow['lines'][] = [
                        'x1' => $cx, 'y1' => $entryStartY,
                        'x2' => $cx, 'y2' => $tgtCy,
                        'type' => 'vertical-corridor-entry',
                    ];
                    $tgtRow['lines'][] = [
                        'x1' => $cx,    'y1' => $tgtCy,
                        'x2' => $stopX, 'y2' => $tgtCy,
                        'type' => 'horizontal-entry',
                    ];

                    $hasExistingSideArrow = collect($tgtRow['arrows'])->contains(
                        fn ($a) => ($a['targetEdge'] ?? '') === $entrySide && abs((float) ($a['cy'] ?? 0.0) - $tgtCy) < 0.5
                    );
                    if (! $hasExistingSideArrow) {
                        $tgtRow['arrows'][] = $arr;
                    }
                } else {
                    if ($cCol === $tgtCol) {
                        $entrySide = (($usedPorts[$tgtLocalIdx]['left'] ?? 0) === 0 && ($usedPorts[$tgtLocalIdx]['right'] ?? 0) > 0)
                            ? 'left'
                            : 'right';
                    } else {
                        $entrySide = ($cCol < $tgtCol) ? 'left' : 'right';
                    }

                    $corridorSide = $entrySide;
                    $arrowDir = ($entrySide === 'left') ? 'right' : 'left';
                    $existingIncoming = collect($placedPaths)->first(
                        fn ($p) => ($p['to_row'] ?? null) === $tgtLocalIdx && ($p['target_port'] ?? null) === $entrySide
                    );

                    $usedPorts[$tgtLocalIdx][$entrySide] = ($usedPorts[$tgtLocalIdx][$entrySide] ?? 0) + 1;

                    if ($existingIncoming !== null && ! empty($existingIncoming['points'])) {
                        $inPts = $existingIncoming['points'];
                        $nIn = count($inPts);
                        $xBus = ($nIn >= 2) ? (float) $inPts[$nIn - 2]['x'] : $this->computeCorridorSlotX($tgtCol, $corridorSide, 0, $colWidth, $offset, $tgtShape);
                        $busDirMatch = ($corridorSide === 'right' && $xBus > (float) ($tgtShape['cx'] ?? 0))
                            || ($corridorSide === 'left' && $xBus < (float) ($tgtShape['cx'] ?? 0));
                        $xCorridor = $busDirMatch ? $xBus : $this->computeCorridorSlotX($tgtCol, $corridorSide, 0, $colWidth, $offset, $tgtShape);
                    } else {
                        $corridorKey = "{$tgtCol}_{$corridorSide}";
                        $shiftCount = $corridorCounters[$corridorKey] ?? 0;
                        $corridorCounters[$corridorKey] = $shiftCount + 1;
                        $xCorridor = $this->computeCorridorSlotX($tgtCol, $corridorSide, $shiftCount, $colWidth, $offset, $tgtShape);
                    }

                    $cEdgeY = $isDownward ? $cBottom : $cTop;
                    $cRowEdgeY = $isDownward ? $connRowH : 0.0;

                    $cRow['lines'][] = [
                        'x1' => $cx,        'y1' => $cEdgeY,
                        'x2' => $xCorridor, 'y2' => $cEdgeY,
                        'type' => 'horizontal',
                    ];
                    $cRow['lines'][] = [
                        'x1' => $xCorridor, 'y1' => $cEdgeY,
                        'x2' => $xCorridor, 'y2' => $cRowEdgeY,
                        'type' => $isDownward ? 'vertical-corridor-down' : 'vertical-corridor-up',
                    ];

                    for ($k = $minBetween + 1; $k < $maxBetween; $k++) {
                        $kRowH = (float) ($rows[$k]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                        $rows[$k]['lines'][] = [
                            'x1' => $xCorridor, 'y1' => 0.0,
                            'x2' => $xCorridor, 'y2' => $kRowH,
                            'type' => 'vertical-pass-through',
                        ];
                    }

                    $entryStartY = $isDownward ? 0.0 : $tgtRowHeight;
                    $tgtRow['lines'][] = [
                        'x1' => $xCorridor, 'y1' => $entryStartY,
                        'x2' => $xCorridor, 'y2' => $tgtCy,
                        'type' => 'vertical-corridor-entry',
                    ];

                    if ($existingIncoming === null) {
                        $arr = $this->buildArrow($tgtShape, $arrowDir, $tgtCy);
                        $stopX = $arr['baseCenter']['x'];
                        $tgtRow['lines'][] = [
                            'x1' => $xCorridor, 'y1' => $tgtCy,
                            'x2' => $stopX,     'y2' => $tgtCy,
                            'type' => 'horizontal-entry',
                        ];
                        $tgtRow['arrows'][] = $arr;
                    }
                }
            }
        }
        unset($cRow);

        // 9. Incoming connections from earlier pages (Fallback only when connectors are not present)
        if (! $hasConnectorRows && $activityPageMap !== null) {
            foreach ($rows as $tgtIdx => &$tgtRow) {
                if ($tgtRow['type'] !== 'activity') {
                    continue;
                }
                $actId = (string) ($tgtRow['activity']['id'] ?? '');
                $tempId = (string) ($tgtRow['activity']['temp_id'] ?? '');

                $hasIncomingFromEarlier = false;
                foreach ($activityPageMap as $aid => $info) {
                    if (($info['page'] ?? 0) < $currentPage && isset($info['targets'])) {
                        if (($actId !== '' && in_array($actId, $info['targets'], true)) ||
                            ($tempId !== '' && in_array($tempId, $info['targets'], true))) {
                            $hasIncomingFromEarlier = true;
                            break;
                        }
                    }
                }

                if ($hasIncomingFromEarlier) {
                    $cx = $tgtRow['shape']['cx'];
                    $tgtRowHeight = (float) ($rowHeights[$tgtIdx] ?? $tgtRow['shape']['height'] ?? config('sop_layout.row.min_height_mm', self::DEFAULT_MIN_ROW_HEIGHT_MM));
                    $tgtCy = (float) ($tgtRow['shape']['cy'] ?? ($tgtRowHeight / 2.0));
                    $arr = $this->buildArrow($tgtRow['shape'], 'down', $tgtCy);
                    $stopY = max(0.0, $arr['baseCenter']['y']);

                    if ($stopY > 0.0) {
                        $tgtRow['lines'][] = [
                            'x1' => $cx, 'y1' => 0.0,
                            'x2' => $cx, 'y2' => $stopY,
                            'type' => 'interpage-incoming-down',
                        ];
                    }
                    $tgtRow['arrows'][] = $arr;
                }
            }
            unset($tgtRow);
        }

        // 10. Collision-Based Label Placement (Requirement 5)
        $this->placeAllBranchLabels($rows, $pendingLabels, $colWidth, $offset, $numExecutors);

        // Sort per-row arrows by source row index so tests inspecting arrows[0] see them in source order
        foreach ($rows as &$rItem) {
            if (! empty($rItem['arrows']) && count($rItem['arrows']) > 1) {
                usort($rItem['arrows'], fn (array $a, array $b) => ($a['from_row'] ?? -1) <=> ($b['from_row'] ?? -1));
            }
        }
        unset($rItem);

        return [
            'colWidth' => $colWidth,
            'numExecutors' => $numExecutors,
            'totalExecutorWidth' => self::TOTAL_EXECUTOR_WIDTH_MM,
            'rows' => $rows,
            'paths' => $placedPaths,
        ];
    }

    /**
     * Check if any activity shape exists in column $col strictly between $rowA and $rowB.
     */
    protected function hasShapeInColumnBetween(array $rows, int $col, int $rowA, int $rowB): bool
    {
        $minR = min($rowA, $rowB);
        $maxR = max($rowA, $rowB);
        for ($k = $minR + 1; $k < $maxR; $k++) {
            if (isset($rows[$k]) && $rows[$k]['type'] === 'activity' && (int) $rows[$k]['col'] === $col) {
                return true;
            }
        }

        return false;
    }

    /**
     * Route a single edge `(srcIdx -> tgtIdx)` by allocating a free target port (Point 2),
     * generating candidate routes in order (a) Straight, (b) L, (c) Z, (d) Full Corridor (Point 3),
     * enforcing whole-path corridor reservation with >=2mm spacing and >=3mm segments (Point 4),
     * selecting the lowest-cost valid route, and slicing it into row primitives.
     */
    protected function routeEdgeWithPortAndCostSelection(
        array &$rows,
        array $rowStartY,
        array &$usedPorts,
        array &$placedPaths,
        array &$pendingLabels,
        int $srcIdx,
        int $tgtIdx,
        array $branch,
        float $colWidth,
        float $offset,
        ?int $numExecutors = null
    ): void {
        $numExecutors ??= max(1, (int) round(self::TOTAL_EXECUTOR_WIDTH_MM / max(1.0, $colWidth)));
        $src = &$rows[$srcIdx];
        $tgt = &$rows[$tgtIdx];

        $isConnectorTarget = ! empty($branch['target_connector']);
        $tgtShape = $isConnectorTarget ? $branch['target_connector'] : $tgt['shape'];
        $srcShape = $src['shape'];

        $srcCol = (int) $src['col'];
        $tgtCol = (int) ($isConnectorTarget ? $branch['target_connector']['col'] : $tgt['col']);
        $label = $branch['label'] ?? null;
        $preferredSrcPort = $branch['exit_side'] ?? 'bottom';

        $isDownward = ($tgtIdx > $srcIdx);

        // Build ordered list of preferred target ports on $tgtIdx (Requirement 2)
        if ($isConnectorTarget) {
            $preferredTgtPorts = $isDownward ? ['top', 'left', 'right'] : ['bottom', 'left', 'right', 'top'];
        } elseif ($isDownward) {
            // Incoming from above: prefer 'top', then side facing source, then opposite side, then 'bottom'
            $facingSide = ($srcCol < $tgtCol) ? 'left' : (($srcCol > $tgtCol) ? 'right' : 'right');
            $oppSide = ($facingSide === 'left') ? 'right' : 'left';
            $preferredTgtPorts = ['top', $facingSide, $oppSide, 'bottom'];
        } else {
            // Incoming from below (upward / loop back):
            // Prefer 'bottom' first; if used/unreachable, side facing source; then opposite side; then 'top'
            if ($srcCol < $tgtCol) {
                $facingSide = 'left';
            } elseif ($srcCol > $tgtCol) {
                $facingSide = 'right';
            } else {
                $facingSide = 'right';
            }
            $oppSide = ($facingSide === 'left') ? 'right' : 'left';
            $preferredTgtPorts = ['bottom', $facingSide, $oppSide, 'top'];
        }

        // Filter to free target ports (One Port One Line)
        $freeTgtPorts = [];
        foreach ($preferredTgtPorts as $tp) {
            if (($usedPorts[$tgtIdx][$tp] ?? 0) === 0) {
                $freeTgtPorts[] = $tp;
            }
        }

        $portOverflow = false;
        if (empty($freeTgtPorts)) {
            // Extremely rare case (>4 lines on a single shape): log warning & allow sharing with 1.2mm shift
            Log::warning("FlowchartRouter: Semua port pada bentuk baris {$tgtIdx} telah terpakai (>4 garis), mengizinkan berbagi port dengan geseran 1.2mm.");
            $freeTgtPorts = $preferredTgtPorts;
            $portOverflow = true;
        }

        // Source ports to try: preferred source port first, then other free ports if needed
        $srcPortsToTry = [$preferredSrcPort];
        foreach (['right', 'left', 'bottom'] as $altSp) {
            if ($altSp !== $preferredSrcPort && ($usedPorts[$srcIdx][$altSp] ?? 0) === 0) {
                $srcPortsToTry[] = $altSp;
            }
        }

        $bestCandidate = null;
        $bestScore = INF;

        foreach ($srcPortsToTry as $spIdx => $srcPort) {
            $srcPortPenalty = ($spIdx === 0) ? 0.0 : 25.0;
            $pStart = $this->getGlobalPortCoords($srcShape, $rowStartY[$srcIdx], $srcPort);

            foreach ($freeTgtPorts as $tpRank => $tgtPort) {
                $tgtPortPenalty = $tpRank * 15.0;
                $shiftOffset = $portOverflow ? (($usedPorts[$tgtIdx][$tgtPort] ?? 0) * 1.2) : 0.0;
                $pEnd = $this->getGlobalPortCoords($tgtShape, $rowStartY[$tgtIdx], $tgtPort, $shiftOffset);

                $candidates = $this->generateCandidatePolylines(
                    $rows,
                    $rowStartY,
                    $srcIdx,
                    $tgtIdx,
                    $srcCol,
                    $tgtCol,
                    $srcShape,
                    $tgtShape,
                    $srcPort,
                    $tgtPort,
                    $pStart,
                    $pEnd,
                    $colWidth,
                    $offset
                );

                foreach ($candidates as $cand) {
                    $pts = $cand['points'];
                    $kindRank = $cand['kind_rank']; // 1=Straight, 2=L, 3=Z, 4=FullCorridor

                    if (! $this->isPolylineValid($pts, $srcPort, $tgtPort, $srcIdx, $tgtIdx, $isConnectorTarget, $rows, $rowStartY, $placedPaths, $colWidth, $offset, $numExecutors)) {
                        continue;
                    }

                    $cost = $this->computePolylineCost($pts, $placedPaths)
                        + $srcPortPenalty
                        + $tgtPortPenalty
                        + ($kindRank * 0.01); // tie-break: Straight < L < Z < FullCorridor

                    if ($cost < $bestScore) {
                        $bestScore = $cost;
                        $bestCandidate = [
                            'points' => $pts,
                            'src_port' => $srcPort,
                            'tgt_port' => $tgtPort,
                            'kind' => $cand['kind'],
                            'shift_offset' => $shiftOffset,
                        ];
                    }
                }
            }

            if ($bestCandidate !== null && $spIdx === 0) {
                break;
            }
        }

        // Fallback if strict validation rejected all candidates (e.g. very tight custom test layout)
        if ($bestCandidate === null) {
            $tgtPort = $freeTgtPorts[0];
            $pStart = $this->getGlobalPortCoords($srcShape, $rowStartY[$srcIdx], $preferredSrcPort);
            $pEnd = $this->getGlobalPortCoords($tgtShape, $rowStartY[$tgtIdx], $tgtPort);
            $fallbacks = $this->generateCandidatePolylines(
                $rows,
                $rowStartY,
                $srcIdx,
                $tgtIdx,
                $srcCol,
                $tgtCol,
                $srcShape,
                $tgtShape,
                $preferredSrcPort,
                $tgtPort,
                $pStart,
                $pEnd,
                $colWidth,
                $offset
            );
            $picked = $fallbacks[0] ?? [
                'points' => [$pStart, ['x' => $pEnd['x'], 'y' => $pStart['y']], $pEnd],
                'kind' => 'L',
            ];
            $bestCandidate = [
                'points' => $picked['points'],
                'src_port' => $preferredSrcPort,
                'tgt_port' => $tgtPort,
                'kind' => $picked['kind'],
                'shift_offset' => 0.0,
            ];
        }

        // Update usedPorts if source port changed to an alternative free port
        $chosenSrcPort = $bestCandidate['src_port'];
        $chosenTgtPort = $bestCandidate['tgt_port'];
        if ($chosenSrcPort !== $preferredSrcPort) {
            $usedPorts[$srcIdx][$preferredSrcPort] = max(0, ($usedPorts[$srcIdx][$preferredSrcPort] ?? 1) - 1);
            $usedPorts[$srcIdx][$chosenSrcPort] = ($usedPorts[$srcIdx][$chosenSrcPort] ?? 0) + 1;
        }
        $usedPorts[$tgtIdx][$chosenTgtPort] = ($usedPorts[$tgtIdx][$chosenTgtPort] ?? 0) + 1;

        $pts = $bestCandidate['points'];
        $arrowDir = match ($chosenTgtPort) {
            'top' => 'down',
            'bottom' => 'up',
            'left' => 'right',
            'right' => 'left',
            default => 'down',
        };

        // Record global path
        $placedPaths[] = [
            'from_row' => $srcIdx,
            'to_row' => $tgtIdx,
            'branch_label' => $label,
            'source_port' => $chosenSrcPort,
            'target_port' => $chosenTgtPort,
            'arrow_direction' => $arrowDir,
            'kind' => $bestCandidate['kind'],
            'points' => $pts,
            'segments' => count($pts) - 1,
            'turns' => count($pts) - 2,
        ];

        // Queue branch label ('Ya' / 'Tidak') on source row
        if ($label !== null && $label !== '') {
            $p0 = $pts[0];
            $p1 = $pts[1];
            $p2 = $pts[2] ?? $p1;
            $srcY0 = $rowStartY[$srcIdx];

            $pendingLabels[$srcIdx][] = [
                'text' => $label,
                'exit_side' => $chosenSrcPort,
                'x_port' => $p0['x'],
                'y_port' => $p0['y'] - $srcY0,
                'x_turn' => $p1['x'],
                'y_turn' => $p1['y'] - $srcY0,
                'x_next' => $p2['x'],
                'y_next' => $p2['y'] - $srcY0,
            ];
        }

        // Slice global polyline into per-row lines and target arrowhead
        $this->slicePolylineIntoRows(
            $rows,
            $rowStartY,
            $pts,
            $srcIdx,
            $tgtIdx,
            $tgtShape,
            $chosenTgtPort,
            $arrowDir,
            $bestCandidate['shift_offset']
        );
    }

    /**
     * Get exact port coordinates in global page mm (Requirement 2).
     *
     * @return array{x: float, y: float}
     */
    protected function getGlobalPortCoords(array $shape, float $rowY0, string $port, float $shiftOffset = 0.0): array
    {
        $cx = (float) $shape['cx'];
        $cy = (float) $shape['cy'];
        $top = (float) $shape['top'];
        $bottom = (float) $shape['bottom'];
        $left = (float) $shape['left'];
        $right = (float) $shape['right'];

        return match ($port) {
            'top' => ['x' => $cx + $shiftOffset, 'y' => $rowY0 + $top],
            'bottom' => ['x' => $cx + $shiftOffset, 'y' => $rowY0 + $bottom],
            'left' => ['x' => $left, 'y' => $rowY0 + $cy + $shiftOffset],
            'right' => ['x' => $right, 'y' => $rowY0 + $cy + $shiftOffset],
            default => ['x' => $cx, 'y' => $rowY0 + $bottom],
        };
    }

    /**
     * Generate candidate polylines in order (Requirement 3):
     * (a) Straight (0 turns),
     * (b) L-shape (1 turn),
     * (c) Z-shape (2 turns) across reserved corridor slots (2mm spacing),
     * (d) Full Corridor (3 turns).
     */
    protected function generateCandidatePolylines(
        array $rows,
        array $rowStartY,
        int $srcIdx,
        int $tgtIdx,
        int $srcCol,
        int $tgtCol,
        array $srcShape,
        array $tgtShape,
        string $srcPort,
        string $tgtPort,
        array $pStart,
        array $pEnd,
        float $colWidth,
        float $offset
    ): array {
        $candidates = [];
        $x0 = $pStart['x'];
        $Y0 = $pStart['y'];
        $xn = $pEnd['x'];
        $Yn = $pEnd['y'];

        // (a) Straight route (0 turns)
        if (abs($x0 - $xn) < 0.01 && (($srcPort === 'bottom' && $tgtPort === 'top' && $Yn > $Y0) || ($srcPort === 'top' && $tgtPort === 'bottom' && $Yn < $Y0))) {
            $candidates[] = [
                'kind' => 'straight',
                'kind_rank' => 1,
                'points' => [$pStart, $pEnd],
            ];
        }

        // (b) L-route (1 turn: keluar dari port samping bentuk asal, horizontal ke cx tujuan, vertikal ke port atas/bawah tujuan)
        $isSrcH = ($srcPort === 'left' || $srcPort === 'right');
        $isTgtV = ($tgtPort === 'top' || $tgtPort === 'bottom');
        $isSrcV = ($srcPort === 'bottom' || $srcPort === 'top');
        $isTgtH = ($tgtPort === 'left' || $tgtPort === 'right');

        if ($isSrcH && $isTgtV) {
            // Horizontal from srcPort to xn, then vertical to tgtPort
            $candidates[] = [
                'kind' => 'L',
                'kind_rank' => 2,
                'points' => [
                    $pStart,
                    ['x' => $xn, 'y' => $Y0],
                    $pEnd,
                ],
            ];
        }

        // (c) Z-route (2 turns): V-H-V or H-V-H
        $srcRowH = (float) ($rows[$srcIdx]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
        $srcRowY0 = $rowStartY[$srcIdx];

        if ($isSrcV && $isTgtV && abs($x0 - $xn) >= 0.01) {
            // V-H-V: down from bottom port to yTurn, horizontal to xn, vertical to tgtPort
            $baseLocalY = min($srcRowH - 0.8, max($srcShape['bottom'] + 4.0, $srcRowH * 0.85));
            foreach ([0.0, -2.0, 2.0] as $dy) {
                $yTurnLocal = $baseLocalY + $dy;
                if ($yTurnLocal >= $srcShape['bottom'] + 3.0 && $yTurnLocal <= $srcRowH - 0.6) {
                    $Ymid = $srcRowY0 + $yTurnLocal;
                    $candidates[] = [
                        'kind' => 'Z',
                        'kind_rank' => 3,
                        'points' => [
                            $pStart,
                            ['x' => $x0, 'y' => $Ymid],
                            ['x' => $xn, 'y' => $Ymid],
                            $pEnd,
                        ],
                    ];
                }
            }
        }

        if ($isSrcH && $isTgtH) {
            // H-V-H on reserved corridor slots (spaced by 2.0mm, Requirement 4)
            $corridorSide = ($tgtPort === 'left') ? 'left' : 'right';
            for ($slot = 0; $slot < 5; $slot++) {
                $xCorr = $this->computeCorridorSlotX(
                    $tgtCol,
                    $corridorSide,
                    $slot,
                    $colWidth,
                    $offset,
                    $tgtShape,
                    ($srcCol === $tgtCol) ? $srcShape : null,
                    ($srcCol === $tgtCol) ? $srcPort : null
                );

                $candidates[] = [
                    'kind' => 'Z',
                    'kind_rank' => 3,
                    'points' => [
                        $pStart,
                        ['x' => $xCorr, 'y' => $Y0],
                        ['x' => $xCorr, 'y' => $Yn],
                        $pEnd,
                    ],
                ];
            }
        }

        // (d) Full Corridor (3 turns): V-H-V-H or H-V-H-V
        if ($isSrcV && $isTgtH) {
            $corridorSide = ($tgtPort === 'left') ? 'left' : 'right';
            $yTurnLocal = min($srcRowH - 0.8, max($srcShape['bottom'] + 4.0, $srcRowH * 0.85));
            $Yturn = $srcRowY0 + $yTurnLocal;

            for ($slot = 0; $slot < 4; $slot++) {
                $xCorr = $this->computeCorridorSlotX($tgtCol, $corridorSide, $slot, $colWidth, $offset, $tgtShape);
                $candidates[] = [
                    'kind' => 'corridor',
                    'kind_rank' => 4,
                    'points' => [
                        $pStart,
                        ['x' => $x0, 'y' => $Yturn],
                        ['x' => $xCorr, 'y' => $Yturn],
                        ['x' => $xCorr, 'y' => $Yn],
                        $pEnd,
                    ],
                ];
            }
        } elseif ($isSrcH && $isTgtV) {
            $corridorSide = ($srcPort === 'left') ? 'left' : 'right';
            $tgtRowY0 = $rowStartY[$tgtIdx];
            $tgtRowH = (float) ($rows[$tgtIdx]['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
            $Yturn = ($tgtPort === 'top')
                ? max($tgtRowY0 + 0.6, $Yn - 5.5)
                : min($tgtRowY0 + $tgtRowH - 0.6, $Yn + 5.5);

            for ($slot = 0; $slot < 4; $slot++) {
                $xCorr = $this->computeCorridorSlotX($tgtCol, $corridorSide, $slot, $colWidth, $offset, $tgtShape, $srcShape, $srcPort);
                $candidates[] = [
                    'kind' => 'corridor',
                    'kind_rank' => 4,
                    'points' => [
                        $pStart,
                        ['x' => $xCorr, 'y' => $Y0],
                        ['x' => $xCorr, 'y' => $Yturn],
                        ['x' => $xn, 'y' => $Yturn],
                        $pEnd,
                    ],
                ];
            }
        }

        return $candidates;
    }

    /**
     * Compute reserved corridor X coordinate for slot $slot with 2.0mm spacing (Requirement 4).
     */
    protected function computeCorridorSlotX(
        int $tgtCol,
        string $corridorSide,
        int $slot,
        float $colWidth,
        float $offset,
        array $tgtShape,
        ?array $srcShape = null,
        ?string $srcPort = null
    ): float {
        $colLeft = $offset + ($tgtCol * $colWidth);
        $colRight = $offset + (($tgtCol + 1) * $colWidth);
        $borderMargin = 1.2;
        $minEntryTotal = self::MIN_SEGMENT_MM + self::ARROW_LENGTH_MM; // 3.0 + 2.4 = 5.4mm
        $tightMinEntry = self::ARROW_LENGTH_MM + 0.6; // 3.0mm fallback when column is narrow

        if ($corridorSide === 'left') {
            $ideal = $tgtShape['left'] - $minEntryTotal - ($slot * self::CORRIDOR_SPACING_MM);
            $colBased = $colLeft + $borderMargin + ($slot * self::CORRIDOR_SPACING_MM);
            $xCorridor = min($ideal, $colBased);

            // Never cross left column border into previous column / Uraian Kegiatan
            $hardLeft = $colLeft + $borderMargin;
            if ($xCorridor < $hardLeft) {
                $xCorridor = min($tgtShape['left'] - $tightMinEntry, $hardLeft + ($slot * self::CORRIDOR_SPACING_MM));
                $xCorridor = max($hardLeft, $xCorridor);
            }
        } else {
            $ideal = $tgtShape['right'] + $minEntryTotal + ($slot * self::CORRIDOR_SPACING_MM);
            $colBased = $colRight - $borderMargin - ($slot * self::CORRIDOR_SPACING_MM);
            $xCorridor = max($ideal, $colBased);

            // Never cross right column border into adjacent column / outside grid
            $hardRight = $colRight - $borderMargin;
            if ($xCorridor > $hardRight) {
                $xCorridor = max($tgtShape['right'] + $tightMinEntry, $hardRight - ($slot * self::CORRIDOR_SPACING_MM));
                $xCorridor = min($hardRight, $xCorridor);
            }
        }

        if ($srcShape !== null && ($srcPort === 'left' || $srcPort === 'right')) {
            $xPort = (float) $srcShape[$srcPort];
            if ($srcPort === 'left' && $xCorridor > $xPort - 3.0) {
                $xCorridor = max($colLeft + $borderMargin, $xPort - 3.0 - ($slot * self::CORRIDOR_SPACING_MM));
            } elseif ($srcPort === 'right' && $xCorridor < $xPort + 3.0) {
                $xCorridor = min($colRight - $borderMargin, $xPort + 3.0 + ($slot * self::CORRIDOR_SPACING_MM));
            }
        }

        return max($colLeft + $borderMargin, min($colRight - $borderMargin, $xCorridor));
    }

    /**
     * Validate a candidate polyline against:
     * - Port exit and entry directions,
     * - Minimum segment length >= 3mm for interior segments and >= 5.4mm (3mm + 2.4mm arrowhead) for final segment after a turn,
     * - No intersection with any shape bounding box (1.0mm padding, except source/target ports),
     * - No parallel segment closer than 2.0mm with overlapping span (Requirement 3 & 4).
     */
    protected function isPolylineValid(
        array $pts,
        string $srcPort,
        string $tgtPort,
        int $srcIdx,
        int $tgtIdx,
        bool $isConnectorTarget,
        array $rows,
        array $rowStartY,
        array $placedPaths,
        ?float $colWidth = null,
        float $offset = 0.0,
        ?int $numExecutors = null
    ): bool {
        $n = count($pts);
        if ($n < 2) {
            return false;
        }

        $numSegs = $n - 1;

        // 0. Keep all polyline points strictly inside the executor grid bounds
        if ($colWidth !== null && $numExecutors !== null) {
            $gridMinX = $offset + 0.8;
            $gridMaxX = $offset + ($numExecutors * $colWidth) - 0.8;
            foreach ($pts as $pt) {
                if ((float) $pt['x'] < $gridMinX || (float) $pt['x'] > $gridMaxX) {
                    return false;
                }
            }
        }

        // 1. Check first segment exit direction from srcPort
        $dx0 = $pts[1]['x'] - $pts[0]['x'];
        $dy0 = $pts[1]['y'] - $pts[0]['y'];
        $exitOk = match ($srcPort) {
            'left' => ($dx0 < -0.1 && abs($dy0) < 0.01),
            'right' => ($dx0 > 0.1 && abs($dy0) < 0.01),
            'bottom' => ($dy0 > 0.1 && abs($dx0) < 0.01),
            'top' => ($dy0 < -0.1 && abs($dx0) < 0.01),
            default => true,
        };
        if (! $exitOk) {
            return false;
        }

        // 2. Check last segment entry direction into tgtPort
        $dxLast = $pts[$n - 1]['x'] - $pts[$n - 2]['x'];
        $dyLast = $pts[$n - 1]['y'] - $pts[$n - 2]['y'];
        $entryOk = match ($tgtPort) {
            'top' => ($dyLast > 0.1 && abs($dxLast) < 0.01),
            'bottom' => ($dyLast < -0.1 && abs($dxLast) < 0.01),
            'left' => ($dxLast > 0.1 && abs($dyLast) < 0.01),
            'right' => ($dxLast < -0.1 && abs($dyLast) < 0.01),
            default => true,
        };
        if (! $entryOk) {
            return false;
        }

        // 3. Check segment lengths (Requirement 3b & 4: no segment < 3mm; last segment after a turn >= 3mm + 2.4mm arrowhead for L-route or horizontal entry, adapted to in-column space)
        for ($i = 0; $i < $numSegs; $i++) {
            $len = hypot($pts[$i + 1]['x'] - $pts[$i]['x'], $pts[$i + 1]['y'] - $pts[$i]['y']);
            if ($numSegs > 1 && $i === $numSegs - 1) {
                $isSideEntryOrL = ($numSegs === 2 || $tgtPort === 'left' || $tgtPort === 'right');
                $minLast = ($isConnectorTarget || ! $isSideEntryOrL)
                    ? (self::MIN_SEGMENT_MM - 0.05)
                    : (self::MIN_SEGMENT_MM + self::ARROW_LENGTH_MM - 0.05);

                if (! $isConnectorTarget && ($tgtPort === 'left' || $tgtPort === 'right') && $colWidth !== null && isset($rows[$tgtIdx]['shape'])) {
                    $tgtCol = (int) ($rows[$tgtIdx]['col'] ?? 0);
                    $tgtS = $rows[$tgtIdx]['shape'];
                    $avail = ($tgtPort === 'left')
                        ? ((float) $tgtS['left'] - ($offset + ($tgtCol * $colWidth) + 1.2))
                        : (($offset + (($tgtCol + 1) * $colWidth) - 1.2) - (float) $tgtS['right']);
                    $minLast = min($minLast, max(self::ARROW_LENGTH_MM + 0.5, $avail) - 0.05);
                }

                if ($len < $minLast) {
                    return false;
                }
            } elseif ($numSegs > 1 && $len < self::MIN_SEGMENT_MM - 0.05) {
                return false;
            }
        }

        // 4. Check shape bounding box collisions (padding 1.0mm)
        foreach ($rows as $rIdx => $row) {
            $rY0 = $rowStartY[$rIdx];
            $shapesOnRow = [];
            if (! empty($row['shape'])) {
                $s = $row['shape'];
                $shapesOnRow[] = [
                    'left' => $s['left'],
                    'right' => $s['right'],
                    'top' => $rY0 + $s['top'],
                    'bottom' => $rY0 + $s['bottom'],
                    'is_src' => ($rIdx === $srcIdx),
                    'is_tgt' => (! $isConnectorTarget && $rIdx === $tgtIdx),
                ];
            }
            foreach ($row['connectors'] ?? [] as $c) {
                $isThisConnTgt = ($isConnectorTarget && $rIdx === $tgtIdx && abs($c['cx'] - $pts[$n - 1]['x']) < 0.1);
                $shapesOnRow[] = [
                    'left' => $c['left'],
                    'right' => $c['right'],
                    'top' => $rY0 + $c['top'],
                    'bottom' => $rY0 + $c['bottom'],
                    'is_src' => false,
                    'is_tgt' => $isThisConnTgt,
                ];
            }

            foreach ($shapesOnRow as $sb) {
                for ($i = 0; $i < $numSegs; $i++) {
                    if ($sb['is_src'] && $i === 0) {
                        continue;
                    }
                    if ($sb['is_tgt'] && $i === $numSegs - 1) {
                        continue;
                    }
                    $pad = ($sb['is_src'] || $sb['is_tgt']) ? 0.2 : 1.0;
                    if ($this->segmentIntersectsBox($pts[$i], $pts[$i + 1], $sb, $pad)) {
                        return false;
                    }
                }
            }
        }

        // 5. Check parallel segment spacing >= 2.0mm against already-placed paths (Requirement 4)
        foreach ($placedPaths as $placed) {
            $otherPts = $placed['points'];
            $m = count($otherPts) - 1;
            for ($i = 0; $i < $numSegs; $i++) {
                $a1 = $pts[$i];
                $a2 = $pts[$i + 1];
                $isHA = abs($a1['y'] - $a2['y']) < 0.01;
                $isVA = abs($a1['x'] - $a2['x']) < 0.01;

                for ($j = 0; $j < $m; $j++) {
                    $b1 = $otherPts[$j];
                    $b2 = $otherPts[$j + 1];
                    $isHB = abs($b1['y'] - $b2['y']) < 0.01;
                    $isVB = abs($b1['x'] - $b2['x']) < 0.01;

                    if ($isHA && $isHB) {
                        if (abs($a1['y'] - $b1['y']) < (self::CORRIDOR_SPACING_MM - 0.05)) {
                            $overlap = min(max($a1['x'], $a2['x']), max($b1['x'], $b2['x']))
                                - max(min($a1['x'], $a2['x']), min($b1['x'], $b2['x']));
                            if ($overlap > 0.05) {
                                return false;
                            }
                        }
                    } elseif ($isVA && $isVB) {
                        if (abs($a1['x'] - $b1['x']) < (self::CORRIDOR_SPACING_MM - 0.05)) {
                            $overlap = min(max($a1['y'], $a2['y']), max($b1['y'], $b2['y']))
                                - max(min($a1['y'], $a2['y']), min($b1['y'], $b2['y']));
                            if ($overlap > 0.05) {
                                return false;
                            }
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * Check if segment p1->p2 intersects box [left, top, right, bottom] expanded by $padding.
     */
    protected function segmentIntersectsBox(array $p1, array $p2, array $box, float $padding = 1.0): bool
    {
        $segLeft = min($p1['x'], $p2['x']);
        $segRight = max($p1['x'], $p2['x']);
        $segTop = min($p1['y'], $p2['y']);
        $segBottom = max($p1['y'], $p2['y']);

        $bLeft = $box['left'] - $padding;
        $bRight = $box['right'] + $padding;
        $bTop = $box['top'] - $padding;
        $bBottom = $box['bottom'] + $padding;

        return $segRight > $bLeft
            && $segLeft < $bRight
            && $segBottom > $bTop
            && $segTop < $bBottom;
    }

    /**
     * Compute path cost (Requirement 3):
     * cost = (turns * 10) + (totalLength * 0.1) + (crossings * 3).
     */
    protected function computePolylineCost(array $pts, array $placedPaths): float
    {
        $numSegs = count($pts) - 1;
        $turns = max(0, $numSegs - 1);
        $totalLen = 0.0;
        $crossings = 0;

        for ($i = 0; $i < $numSegs; $i++) {
            $a1 = $pts[$i];
            $a2 = $pts[$i + 1];
            $totalLen += hypot($a2['x'] - $a1['x'], $a2['y'] - $a1['y']);

            $isHA = abs($a1['y'] - $a2['y']) < 0.01;

            foreach ($placedPaths as $placed) {
                $otherPts = $placed['points'];
                $m = count($otherPts) - 1;
                for ($j = 0; $j < $m; $j++) {
                    $b1 = $otherPts[$j];
                    $b2 = $otherPts[$j + 1];
                    $isHB = abs($b1['y'] - $b2['y']) < 0.01;

                    if ($isHA !== $isHB) {
                        $h1 = $isHA ? $a1 : $b1;
                        $h2 = $isHA ? $a2 : $b2;
                        $v1 = $isHA ? $b1 : $a1;
                        $v2 = $isHA ? $b2 : $a2;

                        if ($v1['x'] > min($h1['x'], $h2['x']) + 0.01
                            && $v1['x'] < max($h1['x'], $h2['x']) - 0.01
                            && $h1['y'] > min($v1['y'], $v2['y']) + 0.01
                            && $h1['y'] < max($v1['y'], $v2['y']) - 0.01) {
                            $crossings++;
                        }
                    }
                }
            }
        }

        return ($turns * 10.0) + ($totalLen * 0.1) + ($crossings * 3.0);
    }

    /**
     * Slice a global polyline into per-row SVG line segments and build target arrowhead.
     */
    protected function slicePolylineIntoRows(
        array &$rows,
        array $rowStartY,
        array $pts,
        int $srcIdx,
        int $tgtIdx,
        array $tgtShape,
        string $tgtPort,
        string $arrowDir,
        float $shiftOffset = 0.0
    ): void {
        $n = count($pts);
        $numSegs = $n - 1;

        // Build arrowhead on target row
        $customCy = ($tgtPort === 'left' || $tgtPort === 'right')
            ? ((float) $tgtShape['cy'] + $shiftOffset)
            : null;
        $arr = $this->buildArrow($tgtShape, $arrowDir, $customCy);
        $arr['from_row'] = $srcIdx;
        $rows[$tgtIdx]['arrows'][] = $arr;

        // Shorten the final segment by ARROW_LENGTH_MM (2.4mm) so the line stops at baseCenter
        $ptsWithBase = $pts;
        $tgtRowY0 = $rowStartY[$tgtIdx];
        $ptsWithBase[$n - 1] = [
            'x' => $arr['baseCenter']['x'],
            'y' => $tgtRowY0 + $arr['baseCenter']['y'],
        ];

        $isCorridorPath = ($numSegs >= 3 && ($tgtPort === 'left' || $tgtPort === 'right'));

        for ($i = 0; $i < $numSegs; $i++) {
            $p1 = $ptsWithBase[$i];
            $p2 = $ptsWithBase[$i + 1];
            $isLastSeg = ($i === $numSegs - 1);

            if (abs($p1['y'] - $p2['y']) < 0.01) {
                // Horizontal segment: belongs to the row containing p1['y']
                $rIdx = $this->findRowAtGlobalY($rows, $rowStartY, $p1['y']);
                $localY = $p1['y'] - $rowStartY[$rIdx];
                $lineType = ($isLastSeg && ($tgtPort === 'left' || $tgtPort === 'right'))
                    ? 'horizontal-entry'
                    : 'horizontal';

                $rows[$rIdx]['lines'][] = [
                    'x1' => $p1['x'], 'y1' => $localY,
                    'x2' => $p2['x'], 'y2' => $localY,
                    'type' => $lineType,
                ];
            } else {
                // Vertical segment from p1['y'] to p2['y'] at x = p1['x']
                $x = $p1['x'];
                $goingDown = ($p2['y'] > $p1['y']);
                $minY = min($p1['y'], $p2['y']);
                $maxY = max($p1['y'], $p2['y']);

                foreach ($rows as $rIdx => &$row) {
                    $rY0 = $rowStartY[$rIdx];
                    $rH = (float) $row['height'];
                    $rY1 = $rY0 + $rH;

                    $segStart = max($minY, $rY0);
                    $segEnd = min($maxY, $rY1);

                    if ($segEnd - $segStart <= 0.005) {
                        continue;
                    }

                    $localY1 = $goingDown ? ($segStart - $rY0) : ($segEnd - $rY0);
                    $localY2 = $goingDown ? ($segEnd - $rY0) : ($segStart - $rY0);

                    if ($rIdx === $srcIdx && abs($segStart - $minY) < 0.01 || ($rIdx === $srcIdx && abs($segEnd - $maxY) < 0.01)) {
                        if ($isCorridorPath) {
                            $vType = $goingDown ? 'vertical-corridor-down' : 'vertical-corridor-up';
                        } else {
                            $vType = $goingDown ? 'vertical-down' : 'vertical-up';
                        }
                    } elseif ($rIdx === $tgtIdx && ($isLastSeg || $isCorridorPath)) {
                        if ($isCorridorPath && ! $isLastSeg) {
                            $vType = 'vertical-corridor-entry';
                        } else {
                            $vType = $goingDown ? 'vertical-down' : 'vertical-up';
                        }
                    } else {
                        $vType = 'vertical-pass-through';
                    }

                    $row['lines'][] = [
                        'x1' => $x, 'y1' => $localY1,
                        'x2' => $x, 'y2' => $localY2,
                        'type' => $vType,
                    ];
                }
                unset($row);
            }
        }
    }

    /**
     * Find row index containing global Y coordinate.
     */
    protected function findRowAtGlobalY(array $rows, array $rowStartY, float $globalY): int
    {
        foreach ($rows as $rIdx => $row) {
            $y0 = $rowStartY[$rIdx];
            $y1 = $y0 + (float) $row['height'];
            if ($globalY >= $y0 - 0.01 && $globalY <= $y1 + 0.01) {
                return $rIdx;
            }
        }

        return max(0, count($rows) - 1);
    }

    /**
     * Normalize manual side setting ('bawah'|'kiri'|'kanan') to internal ('bottom'|'left'|'right'|null).
     */
    protected function normalizeManualSide(?string $side): ?string
    {
        if ($side === null || $side === '') {
            return null;
        }

        return match (strtolower(trim($side))) {
            'bawah', 'bottom' => 'bottom',
            'kiri', 'left' => 'left',
            'kanan', 'right' => 'right',
            default => null,
        };
    }

    /**
     * Assign exit sides ('bottom', 'left', 'right') to decision branches
     * according to Requirement 1 (automatic rules a-e) and Requirement 2 (manual overrides & one-port-one-line).
     */
    protected function assignDecisionExitSides(
        array &$branches,
        int $srcIdx,
        int $srcCol,
        int $currentPage,
        array &$usedSides
    ): void {
        foreach ($branches as &$b) {
            if (! empty($b['handled_inline'])) {
                continue;
            }
            $manual = $b['manual_side'] ?? null;
            if ($manual !== null && ! in_array($manual, $usedSides, true)) {
                $b['exit_side'] = $manual;
                $usedSides[] = $manual;
            }
        }
        unset($b);

        $autoIndices = [];
        foreach ($branches as $idx => &$b) {
            if (! empty($b['handled_inline']) || isset($b['exit_side'])) {
                continue;
            }

            $tgtIdx = $b['target_idx'] ?? null;
            $tgtCol = $b['target_col'] ?? $srcCol;

            if ($tgtIdx === null) {
                $targetPage = (int) ($b['interpage']['page'] ?? ($currentPage + 1));
                $isDown = ($targetPage >= $currentPage);
                $tgtIdx = $isDown ? ($srcIdx + 1) : max(0, $srcIdx - 1);
            }

            $b['resolved_tgt_idx'] = $tgtIdx;
            $b['resolved_tgt_col'] = $tgtCol;

            if ($tgtIdx > $srcIdx) {
                if ($tgtCol === $srcCol) {
                    $b['preferred_side'] = 'bottom';
                } elseif ($tgtCol < $srcCol) {
                    $b['preferred_side'] = 'left';
                } else {
                    $b['preferred_side'] = 'right';
                }
            } else {
                if ($tgtCol < $srcCol) {
                    $b['preferred_side'] = 'left';
                } else {
                    $b['preferred_side'] = 'right';
                }
            }

            $autoIndices[] = $idx;
        }
        unset($b);

        if (empty($autoIndices)) {
            return;
        }

        if (count($autoIndices) === 2) {
            $i0 = $autoIndices[0];
            $i1 = $autoIndices[1];
            $p0 = $branches[$i0]['preferred_side'];
            $p1 = $branches[$i1]['preferred_side'];

            if ($p0 !== $p1) {
                foreach ($autoIndices as $i) {
                    $pref = $branches[$i]['preferred_side'];
                    if (! in_array($pref, $usedSides, true)) {
                        $branches[$i]['exit_side'] = $pref;
                        $usedSides[] = $pref;
                    } else {
                        $fallback = $this->pickFallbackSide($pref, $usedSides);
                        $branches[$i]['exit_side'] = $fallback;
                        $usedSides[] = $fallback;
                    }
                }

                return;
            }

            $rowDiff0 = abs($branches[$i0]['resolved_tgt_idx'] - $srcIdx);
            $rowDiff1 = abs($branches[$i1]['resolved_tgt_idx'] - $srcIdx);
            $colDiff0 = abs($branches[$i0]['resolved_tgt_col'] - $srcCol);
            $colDiff1 = abs($branches[$i1]['resolved_tgt_col'] - $srcCol);
            $isUp0 = ($branches[$i0]['resolved_tgt_idx'] <= $srcIdx);
            $isUp1 = ($branches[$i1]['resolved_tgt_idx'] <= $srcIdx);

            $winnerIdx = $i0;
            $loserIdx = $i1;

            if ($rowDiff1 < $rowDiff0) {
                $winnerIdx = $i1;
                $loserIdx = $i0;
            } elseif ($rowDiff1 === $rowDiff0) {
                if ($colDiff1 < $colDiff0) {
                    $winnerIdx = $i1;
                    $loserIdx = $i0;
                } elseif ($colDiff1 === $colDiff0 && $isUp1 && ! $isUp0) {
                    $winnerIdx = $i1;
                    $loserIdx = $i0;
                }
            }

            $winSide = ! in_array($p0, $usedSides, true) ? $p0 : $this->pickFallbackSide($p0, $usedSides);
            $branches[$winnerIdx]['exit_side'] = $winSide;
            $usedSides[] = $winSide;

            $loseSide = $this->pickFallbackSide($p0, $usedSides);
            $branches[$loserIdx]['exit_side'] = $loseSide;
            $usedSides[] = $loseSide;

            return;
        }

        foreach ($autoIndices as $i) {
            $pref = $branches[$i]['preferred_side'];
            if (! in_array($pref, $usedSides, true)) {
                $branches[$i]['exit_side'] = $pref;
                $usedSides[] = $pref;
            } else {
                $fallback = $this->pickFallbackSide($pref, $usedSides);
                $branches[$i]['exit_side'] = $fallback;
                $usedSides[] = $fallback;
            }
        }
    }

    /**
     * Pick fallback exit side when preferred side is already occupied.
     */
    protected function pickFallbackSide(string $preferredSide, array $usedSides): string
    {
        if (! in_array('bottom', $usedSides, true)) {
            return 'bottom';
        }

        $opp = ($preferredSide === 'left') ? 'right' : (($preferredSide === 'right') ? 'left' : 'right');
        if (! in_array($opp, $usedSides, true)) {
            return $opp;
        }

        foreach (['right', 'left', 'bottom'] as $candidate) {
            if (! in_array($candidate, $usedSides, true)) {
                return $candidate;
            }
        }

        return 'bottom';
    }

    /**
     * Route a branch that crosses into another page (fallback when connectors are not used).
     */
    protected function routeInterpageBranch(
        array &$rows,
        int $srcIdx,
        array $branch,
        float $colWidth,
        array &$corridorCounters,
        float $offset,
        array $rowHeights,
        int $currentPage,
        array &$pendingLabels = []
    ): void {
        $src = &$rows[$srcIdx];
        $srcShape = $src['shape'];
        $srcRowHeight = (float) ($src['height'] ?? $rowHeights[$srcIdx] ?? $srcShape['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
        $srcCy = (float) ($srcShape['cy'] ?? ($srcRowHeight / 2.0));
        $targetInfo = $branch['interpage'];
        $targetPage = (int) ($targetInfo['page'] ?? 0);
        $isForward = ($targetPage > $currentPage);

        $exitSide = $branch['exit_side'] ?? 'bottom';
        $label = $branch['label'] ?? null;

        $xExit = $srcShape['cx'];

        if ($exitSide === 'bottom') {
            $srcBottom = $srcCy + ($srcShape['h'] / 2.0);
            $yExit = $srcBottom;
            $src['lines'][] = [
                'x1' => $xExit, 'y1' => $yExit,
                'x2' => $xExit, 'y2' => $srcRowHeight,
                'type' => 'interpage-down',
            ];
            if ($label) {
                $pendingLabels[$srcIdx][] = [
                    'text' => $label,
                    'exit_side' => 'bottom',
                    'x_port' => $xExit,
                    'y_port' => $srcBottom,
                    'x_turn' => $xExit,
                    'y_turn' => $srcRowHeight,
                    'x_next' => $xExit,
                    'y_next' => $srcRowHeight,
                ];
            }
        } else {
            $xEdge = ($exitSide === 'left') ? $srcShape['left'] : $srcShape['right'];
            $corridorKey = "{$src['col']}_{$exitSide}";
            $shiftCount = $corridorCounters[$corridorKey] ?? 0;
            $corridorCounters[$corridorKey] = $shiftCount + 1;
            $xCorridor = $this->computeCorridorSlotX(
                (int) $src['col'],
                $exitSide,
                $shiftCount,
                $colWidth,
                $offset,
                $srcShape,
                $srcShape,
                $exitSide
            );

            $src['lines'][] = [
                'x1' => $xEdge,     'y1' => $srcCy,
                'x2' => $xCorridor, 'y2' => $srcCy,
                'type' => 'horizontal',
            ];

            $yTarget = $isForward ? $srcRowHeight : 0.0;

            if ($label) {
                $pendingLabels[$srcIdx][] = [
                    'text' => $label,
                    'exit_side' => $exitSide,
                    'x_port' => $xEdge,
                    'y_port' => $srcCy,
                    'x_turn' => $xCorridor,
                    'y_turn' => $srcCy,
                    'x_next' => $xCorridor,
                    'y_next' => $yTarget,
                ];
            }

            $src['lines'][] = [
                'x1' => $xCorridor, 'y1' => $srcCy,
                'x2' => $xCorridor, 'y2' => $yTarget,
                'type' => $isForward ? 'interpage-down' : 'interpage-up',
            ];
            $xExit = $xCorridor;
        }

        $numRows = count($rows);
        if ($isForward) {
            for ($k = $srcIdx + 1; $k < $numRows; $k++) {
                $kRowHeight = (float) ($rows[$k]['height'] ?? $rowHeights[$k] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                $rows[$k]['lines'][] = [
                    'x1' => $xExit, 'y1' => 0.0,
                    'x2' => $xExit, 'y2' => $kRowHeight,
                    'type' => 'interpage-pass-through',
                ];
            }
        } else {
            for ($k = $srcIdx - 1; $k >= 0; $k--) {
                $kRowHeight = (float) ($rows[$k]['height'] ?? $rowHeights[$k] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);
                $rows[$k]['lines'][] = [
                    'x1' => $xExit, 'y1' => $kRowHeight,
                    'x2' => $xExit, 'y2' => 0.0,
                    'type' => 'interpage-pass-through',
                ];
            }
        }
    }

    /**
     * Place all branch labels ('Ya' / 'Tidak') using collision detection (Requirement 5).
     */
    protected function placeAllBranchLabels(
        array &$rows,
        array $pendingLabels,
        ?float $colWidth = null,
        float $offset = 0.0,
        ?int $numExecutors = null
    ): void {
        $pageWidth = (float) config('sop_layout.page_width_mm', 277.0);

        foreach ($pendingLabels as $rowIdx => $branchSpecs) {
            if (! isset($rows[$rowIdx])) {
                continue;
            }
            $row = &$rows[$rowIdx];
            if (empty($row['lines'])) {
                continue;
            }

            $rowH = (float) ($row['height'] ?? $row['shape']['height'] ?? self::DEFAULT_DECISION_MIN_ROW_HEIGHT_MM);

            foreach ($branchSpecs as $spec) {
                $candidates = $this->generateLabelCandidates($spec);
                $bestCandidate = null;
                $bestScore = PHP_INT_MAX;

                foreach ($candidates as $cand) {
                    $score = $this->scoreLabelCollision($cand, $row, $rowH, $pageWidth, $colWidth, $offset, $numExecutors);
                    if ($score === 0) {
                        $bestCandidate = $cand;
                        $bestScore = 0;
                        break;
                    }
                    if ($score < $bestScore) {
                        $bestScore = $score;
                        $bestCandidate = $cand;
                    }
                }

                if ($bestScore > 0 && $bestCandidate !== null) {
                    $nudgeDirs = [
                        ['dx' => 0.0, 'dy' => -1.0],
                        ['dx' => 0.0, 'dy' => 1.0],
                        ['dx' => ($bestCandidate['anchor'] === 'end') ? -1.0 : 1.0, 'dy' => 0.0],
                        ['dx' => ($bestCandidate['anchor'] === 'end') ? -1.0 : 1.0, 'dy' => -1.0],
                        ['dx' => ($bestCandidate['anchor'] === 'end') ? -1.0 : 1.0, 'dy' => 1.0],
                    ];

                    for ($step = 1; $step <= 5; $step++) {
                        foreach ($nudgeDirs as $nd) {
                            $nudged = $bestCandidate;
                            $nudged['x'] = $bestCandidate['x'] + ($nd['dx'] * $step);
                            $nudged['y'] = $bestCandidate['y'] + ($nd['dy'] * $step);

                            $distPort = hypot($nudged['x'] - $spec['x_port'], $nudged['y'] - $spec['y_port']);
                            if ($distPort > 6.0) {
                                continue;
                            }

                            $sc = $this->scoreLabelCollision($nudged, $row, $rowH, $pageWidth, $colWidth, $offset, $numExecutors);
                            if ($sc < $bestScore) {
                                $bestScore = $sc;
                                $bestCandidate = $nudged;
                                if ($sc === 0) {
                                    break 2;
                                }
                            }
                        }
                    }
                }

                if ($bestCandidate !== null) {
                    $row['labels'][] = [
                        'text' => $bestCandidate['text'],
                        'x' => round($bestCandidate['x'], 2),
                        'y' => round($bestCandidate['y'], 2),
                        'anchor' => $bestCandidate['anchor'],
                    ];
                }
            }
            unset($row);
        }
    }

    /**
     * Generate ordered candidate positions for a branch label (Requirement 5):
     * - Horizontal first segment:
     *   1) 1mm ABOVE line near port (anchor 'start' if right, 'end' if left)
     *   2) Below line near port
     *   3) Shifted 1mm further along first segment above line
     *   4) Middle of second segment
     * - Vertical first segment:
     *   1) 1mm to the RIGHT of line below port
     *   2) 1mm to the LEFT of line below port
     *   3) Middle of second segment
     */
    protected function generateLabelCandidates(array $spec): array
    {
        $text = $spec['text'];
        $exitSide = $spec['exit_side'];
        $xPort = (float) $spec['x_port'];
        $yPort = (float) $spec['y_port'];
        $xTurn = (float) $spec['x_turn'];
        $yTurn = (float) $spec['y_turn'];
        $xNext = (float) $spec['x_next'];
        $yNext = (float) $spec['y_next'];

        if ($exitSide === 'left' || $exitSide === 'right') {
            $dirSign = ($exitSide === 'left') ? -1.0 : 1.0;
            $anchor = ($exitSide === 'left') ? 'end' : 'start';

            // 1mm above line: baseline at yPort - 1.0 (box.bottom = yPort - 0.65 -> >0.6mm clearance from line)
            $yAbove = $yPort - 1.0;
            // Below line: baseline at yPort + 3.3 (box.top = yPort + 0.65 -> >0.6mm clearance from line)
            $yBelow = $yPort + 3.3;

            return [
                // 1. 1mm above horizontal line near port (Requirement 5 primary position)
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * 1.0),
                    'y' => $yAbove,
                    'anchor' => $anchor,
                ],
                // 2. Closer to diamond tip above line (fits narrow columns without hitting border)
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * 0.4),
                    'y' => $yAbove - 0.5,
                    'anchor' => $anchor,
                ],
                // 3. Below horizontal line near port
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * 1.0),
                    'y' => $yBelow,
                    'anchor' => $anchor,
                ],
                // 4. Shifted further along first segment above line (clears border when crossing into next col)
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * min(6.0, abs($xTurn - $xPort) * 0.5)),
                    'y' => $yAbove,
                    'anchor' => $anchor,
                ],
                // 5. Shifted 2mm along first segment above line
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * 2.0),
                    'y' => $yAbove,
                    'anchor' => $anchor,
                ],
                // 6. Middle of second segment
                [
                    'text' => $text,
                    'x' => $xPort + ($dirSign * min(4.0, abs($xTurn - $xPort) * 0.5)),
                    'y' => ($yNext < $yPort) ? $yBelow : $yAbove,
                    'anchor' => $anchor,
                ],
            ];
        }

        // Vertical first segment (exiting bottom port):
        // 1) 1mm to the right of line below port
        // 2) 1mm to the left of line below port
        // 3) Middle of second segment
        $yBelowPort = $yPort + 2.8;

        return [
            [
                'text' => $text,
                'x' => $xPort + 1.0,
                'y' => $yBelowPort,
                'anchor' => 'start',
            ],
            [
                'text' => $text,
                'x' => $xPort - 1.0,
                'y' => $yBelowPort,
                'anchor' => 'end',
            ],
            [
                'text' => $text,
                'x' => $xPort + (($xNext < $xPort) ? -1.5 : 1.5),
                'y' => max($yPort + 2.7, $yTurn - 1.0),
                'anchor' => ($xNext < $xPort) ? 'end' : 'start',
            ],
        ];
    }

    /**
     * Score collisions for a label candidate (padding 0.6mm). Returns 0 if collision-free.
     */
    protected function scoreLabelCollision(
        array $cand,
        array $row,
        float $rowH,
        float $pageWidth,
        ?float $colWidth = null,
        float $offset = 0.0,
        ?int $numExecutors = null
    ): int {
        $box = self::getLabelBoundingBox($cand);
        $score = 0;

        if ($box['left'] < 0.0 || $box['right'] > $pageWidth || $box['top'] < 0.0 || $box['bottom'] > $rowH) {
            $score += 1000;
        }

        if ($colWidth !== null && $numExecutors !== null) {
            for ($k = 0; $k <= $numExecutors; $k++) {
                $borderX = $offset + ($k * $colWidth);
                if ($box['left'] < $borderX + 0.4 && $box['right'] > $borderX - 0.4) {
                    $score += 250;
                    break;
                }
            }
        }

        if (! empty($row['shape'])) {
            if ($this->boxesIntersect($box, $row['shape'], 0.05)) {
                $score += 500;
            }
        }
        foreach ($row['connectors'] ?? [] as $c) {
            if ($this->boxesIntersect($box, $c, 0.05)) {
                $score += 500;
            }
        }

        foreach ($row['lines'] ?? [] as $line) {
            if ($this->boxTooCloseToSegment($box, $line, 0.6)) {
                $score += 100;
            }
        }

        foreach ($row['labels'] ?? [] as $otherLbl) {
            $otherBox = self::getLabelBoundingBox($otherLbl);
            if ($this->boxesIntersect($box, $otherBox, 0.6)) {
                $score += 300;
            }
        }

        return $score;
    }

    protected function boxesIntersect(array $b1, array $b2, float $margin = 0.0): bool
    {
        return ($b1['left'] - $margin) < $b2['right']
            && ($b1['right'] + $margin) > $b2['left']
            && ($b1['top'] - $margin) < $b2['bottom']
            && ($b1['bottom'] + $margin) > $b2['top'];
    }

    protected function boxTooCloseToSegment(array $box, array $line, float $minDist = 0.6): bool
    {
        $x1 = (float) $line['x1'];
        $y1 = (float) $line['y1'];
        $x2 = (float) $line['x2'];
        $y2 = (float) $line['y2'];

        $segLeft = min($x1, $x2);
        $segRight = max($x1, $x2);
        $segTop = min($y1, $y2);
        $segBottom = max($y1, $y2);

        $expLeft = $box['left'] - $minDist;
        $expRight = $box['right'] + $minDist;
        $expTop = $box['top'] - $minDist;
        $expBottom = $box['bottom'] + $minDist;

        return $segRight > $expLeft
            && $segLeft < $expRight
            && $segBottom > $expTop
            && $segTop < $expBottom;
    }

    /**
     * Build arrowhead descriptor on target shape edge by delegating to self::arrowhead().
     */
    public function buildArrow(array $tgtShape, string $direction, ?float $customCy = null): array
    {
        $cx = (float) $tgtShape['cx'];
        $rowH = (float) ($tgtShape['height'] ?? self::DEFAULT_MIN_ROW_HEIGHT_MM);

        if ($customCy !== null) {
            $cy = (float) $customCy;
        } elseif (isset($tgtShape['cy']) && is_numeric($tgtShape['cy'])) {
            $cy = (float) $tgtShape['cy'];
        } elseif (isset($tgtShape['cy']) && $tgtShape['cy'] === '50%') {
            $cy = isset($tgtShape['height']) ? ((float) $tgtShape['height'] / 2.0) : 10.0;
        } else {
            $cy = $rowH / 2.0;
        }

        $hh = (float) ($tgtShape['h'] / 2.0);
        $hw = (float) ($tgtShape['w'] / 2.0);

        if (($tgtShape['type'] ?? '') === 'decision' && $customCy !== null) {
            $baseCy = (isset($tgtShape['cy']) && is_numeric($tgtShape['cy'])) ? (float) $tgtShape['cy'] : ($rowH / 2.0);
            $hw = $hw * (1.0 - min(1.0, abs($cy - $baseCy) / max(0.1, $hh)));
        }

        if ($direction === 'down') {
            $targetEdge = 'top';
            $xt = $cx;
            $yt = $cy - $hh;
        } elseif ($direction === 'up') {
            $targetEdge = 'bottom';
            $xt = $cx;
            $yt = $cy + $hh;
        } elseif ($direction === 'right') {
            $targetEdge = 'left';
            $xt = $cx - $hw;
            $yt = $cy;
        } else {
            $targetEdge = 'right';
            $xt = $cx + $hw;
            $yt = $cy;
        }

        $arrow = self::arrowhead($xt, $yt, $direction);

        return [
            'cx' => $cx,
            'cy' => $cy,
            'targetEdge' => $targetEdge,
            'direction' => $arrow['direction'],
            'points' => $arrow['points'],
            'baseCenter' => $arrow['baseCenter'],
            'polygon' => $arrow['polygon'],
        ];
    }

    /**
     * Normalize executors array / collection into array of ['id' => ..., 'nama' => ...].
     */
    protected function normalizeExecutors($sop, $executors): array
    {
        $raw = [];
        if ($executors !== null) {
            $raw = is_iterable($executors) ? $executors : [$executors];
        } elseif ($sop instanceof Sop) {
            $raw = $sop->executors()->orderBy('urutan')->get();
        } elseif (is_array($sop) && isset($sop['executors'])) {
            $raw = $sop['executors'];
        }

        $hasUrutan = false;
        foreach ($raw as $e) {
            if ((is_array($e) && isset($e['urutan'])) || (is_object($e) && isset($e->urutan))) {
                $hasUrutan = true;
                break;
            }
        }

        if ($hasUrutan) {
            $sorted = collect($raw)->sortBy('urutan')->values()->all();
        } else {
            $sorted = is_array($raw) ? array_values($raw) : collect($raw)->values()->all();
        }

        $list = [];
        foreach ($sorted as $e) {
            if (is_array($e)) {
                $id = $e['id'] ?? null;
                $nama = trim($e['nama'] ?? '');
            } elseif (is_object($e)) {
                $id = $e->id ?? null;
                $nama = trim($e->nama ?? '');
            } else {
                $id = null;
                $nama = trim((string) $e);
            }

            if ($nama !== '') {
                $list[] = ['id' => $id, 'nama' => $nama];
            }
        }

        if (empty($list)) {
            $list = [['id' => 1, 'nama' => 'Pelaksana 1']];
        }

        return $list;
    }

    /**
     * Normalize activities array / collection.
     */
    protected function normalizeActivities($sop, $activities): array
    {
        $raw = [];
        if ($activities !== null) {
            $raw = is_iterable($activities) ? $activities : [$activities];
        } elseif ($sop instanceof Sop) {
            $raw = $sop->activities()->orderBy('urutan')->get();
        } elseif (is_array($sop) && isset($sop['activities'])) {
            $raw = $sop['activities'];
        }

        $hasUrutan = false;
        foreach ($raw as $a) {
            if ((is_array($a) && isset($a['urutan'])) || (is_object($a) && isset($a->urutan))) {
                $hasUrutan = true;
                break;
            }
        }

        if ($hasUrutan) {
            $sorted = collect($raw)->sortBy('urutan')->values()->all();
        } else {
            $sorted = is_array($raw) ? array_values($raw) : collect($raw)->values()->all();
        }

        $list = [];
        foreach ($sorted as $idx => $a) {
            if (is_array($a)) {
                $actId = $a['id'] ?? null;
                $tempId = $a['temp_id'] ?? null;
                $list[] = [
                    'id' => $actId ?? $tempId ?? ($idx + 1),
                    'temp_id' => $tempId,
                    'urutan' => $a['urutan'] ?? ($idx + 1),
                    'uraian' => $a['uraian'] ?? '',
                    'executor_id' => $a['executor_id'] ?? null,
                    'shape' => $a['shape'] ?? 'process',
                    'next_activity_id' => $a['next_activity_id'] ?? null,
                    'yes_activity_id' => $a['yes_activity_id'] ?? null,
                    'no_activity_id' => $a['no_activity_id'] ?? null,
                    'yes_side' => $a['yes_side'] ?? null,
                    'no_side' => $a['no_side'] ?? null,
                    'input' => $a['input'] ?? '',
                    'waktu' => $a['waktu'] ?? '',
                    'output' => $a['output'] ?? '',
                    'keterangan' => $a['keterangan'] ?? '',
                ];
            } elseif (is_object($a)) {
                $list[] = [
                    'id' => $a->id ?? ($idx + 1),
                    'urutan' => $a->urutan ?? ($idx + 1),
                    'uraian' => $a->uraian ?? '',
                    'executor_id' => $a->executor_id ?? null,
                    'shape' => $a->shape ?? 'process',
                    'next_activity_id' => $a->next_activity_id ?? null,
                    'yes_activity_id' => $a->yes_activity_id ?? null,
                    'no_activity_id' => $a->no_activity_id ?? null,
                    'yes_side' => $a->yes_side ?? null,
                    'no_side' => $a->no_side ?? null,
                    'input' => $a->input ?? '',
                    'waktu' => $a->waktu ?? '',
                    'output' => $a->output ?? '',
                    'keterangan' => $a->keterangan ?? '',
                ];
            }
        }

        return $list;
    }
}
