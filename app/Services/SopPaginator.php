<?php

namespace App\Services;

use App\Models\Sop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SopPaginator
{
    /** @var float */
    protected $pageHeightMM;

    /** @var float */
    protected $pageWidthMM;

    /** @var float */
    protected $headerTotalHeightMM;

    /** @var array */
    protected $config;

    /** @var float */
    protected $charPerLineFactor;

    /**
     * Create a new paginator instance.
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('sop_layout');

        $this->pageWidthMM = $this->config['page_width_mm'];
        $this->pageHeightMM = $this->config['effective_page_height_mm'] ?? ($this->config['page_height_mm'] - ($this->config['safety_margin_mm'] ?? 3.0));

        $h = $this->config['header'];
        $this->headerTotalHeightMM = $h['row1_height_mm'] + $h['row2_height_mm'] + $h['row3_height_mm'];

        $this->charPerLineFactor = $this->config['estimation']['horizontal_padding_mm']
                    / ($this->config['typography']['font_size_pt'] * 0.3528 * $this->config['typography']['char_width_factor']);
    }

    /**
     * Build pages structure from SOP data.
     *
     * @param  Sop|array  $sop
     * @param  mixed  $executors
     * @param  mixed  $activities
     */
    /**
     * Get Excel-like column label for connector (0 -> 'A', 25 -> 'Z', 26 -> 'AA', ...).
     */
    public static function getConnectorLabel(int $index): string
    {
        $label = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $label = chr(65 + $mod).$label;
            $index = (int) floor(($index - 1) / 26);
        }

        return $label;
    }

    /**
     * Build pages structure from SOP data with stable connector row iteration.
     *
     * @param  Sop|array  $sop
     * @param  mixed  $executors
     * @param  mixed  $activities
     */
    public function paginate($sop, $executors = null, $activities = null): array
    {
        // Normalize activities
        $actList = $this->normalizeActivities($sop, $activities);
        $numActivities = count($actList);

        // Normalize executors
        $execList = $this->normalizeExecutors($sop, $executors);
        $numExecutors = max(1, count($execList));

        // Compute column widths
        $colWidths = $this->computeColumnWidths($numExecutors, $execList);

        // Estimate row heights for each activity
        $rowHeights = $this->estimateRowHeights($actList, $colWidths);

        // Executor map: id -> col index 0..numExecutors-1
        $executorColMap = [];
        foreach ($execList as $idx => $ex) {
            $exId = (string) ($ex['id'] ?? (is_object($ex) ? ($ex->id ?? '') : '') ?? '');
            if ($exId !== '') {
                $executorColMap[$exId] = $idx;
            }
        }

        // Activity id -> global index map
        $actIdToIdx = [];
        foreach ($actList as $idx => $act) {
            $aid = (string) ($act['id'] ?? (is_object($act) ? ($act->id ?? '') : '') ?? '');
            $tid = (string) ($act['temp_id'] ?? (is_object($act) ? ($act->temp_id ?? '') : '') ?? '');
            if ($aid !== '') {
                $actIdToIdx[$aid] = $idx;
            }
            if ($tid !== '') {
                $actIdToIdx[$tid] = $idx;
            }
        }

        // Target resolver
        $resolveTargetIdx = function ($targetId) use ($actList, $actIdToIdx): ?int {
            if ($targetId === null || $targetId === '') {
                return null;
            }
            $targetIdStr = (string) $targetId;
            if (isset($actIdToIdx[$targetIdStr])) {
                return $actIdToIdx[$targetIdStr];
            }
            if (is_numeric($targetIdStr)) {
                $num = (int) $targetIdStr;
                foreach ($actList as $idx => $act) {
                    $urutan = is_object($act) ? ($act->urutan ?? null) : ($act['urutan'] ?? null);
                    if ($urutan !== null && (int) $urutan === $num) {
                        return $idx;
                    }
                }
                if ($num >= 1 && $num <= count($actList)) {
                    return $num - 1;
                }
            }

            return null;
        };

        // Outgoing branch resolver for activity $idx
        $getBranches = function (int $idx) use ($actList, $resolveTargetIdx): array {
            $act = $actList->get($idx);
            $shape = $act['shape'] ?? (is_object($act) ? ($act->shape ?? 'process') : 'process');
            if ($shape === 'start_end') {
                $shape = ($idx === 0) ? 'start' : 'end';
            }
            if ($shape === 'end') {
                return [];
            }
            if ($shape === 'decision') {
                $branches = [];
                $yesId = $act['yes_activity_id'] ?? (is_object($act) ? ($act->yes_activity_id ?? null) : null);
                $noId = $act['no_activity_id'] ?? (is_object($act) ? ($act->no_activity_id ?? null) : null);

                $yesIdx = $resolveTargetIdx($yesId);
                $noIdx = $resolveTargetIdx($noId);

                if ($yesIdx !== null) {
                    $branches[] = ['label' => 'Ya', 'target_idx' => $yesIdx, 'target_id' => $yesId];
                }
                if ($noIdx !== null) {
                    $branches[] = ['label' => 'Tidak', 'target_idx' => $noIdx, 'target_id' => $noId];
                }

                return $branches;
            }

            // start or process
            $nextId = $act['next_activity_id'] ?? (is_object($act) ? ($act->next_activity_id ?? null) : null);
            $nextIdx = $resolveTargetIdx($nextId);

            if ($nextIdx !== null) {
                return [['label' => null, 'target_idx' => $nextIdx, 'target_id' => $nextId]];
            }
            if ($idx + 1 < count($actList)) {
                $nextAct = $actList->get($idx + 1);
                $nextActId = (string) ($nextAct['id'] ?? (is_object($nextAct) ? ($nextAct->id ?? '') : '') ?? '');

                return [['label' => null, 'target_idx' => $idx + 1, 'target_id' => $nextActId]];
            }

            return [];
        };

        $actCols = [];
        foreach ($actList as $idx => $actItem) {
            $exId = (string) ($actItem['executor_id'] ?? (is_object($actItem) ? ($actItem->executor_id ?? '') : '') ?? '');
            $actCols[$idx] = $executorColMap[$exId] ?? 0;
        }

        // Height constants
        $connectorHeightMM = (float) ($this->config['row']['connector_height_mm'] ?? 12.0);
        $availableContentHeight = $this->pageHeightMM - $this->headerTotalHeightMM;

        // Iteration loop to stabilize connector rows and page boundaries
        $reservedHeights = []; // pageIdx => ['top' => float, 'bottom' => float]
        $reservedSisip = [];   // actIdx => ['before' => bool, 'after' => bool]
        $maxIterations = 6;
        $isStable = false;
        $finalPages = [];
        $finalTopRows = [];
        $finalBottomRows = [];
        $finalInterpageArrows = [];

        for ($iter = 0; $iter < $maxIterations; $iter++) {
            // Greedily build pages with current reserved heights and inserted connector rows
            $pages = [];
            $currentPageRows = [];
            $currentPageHeight = 0;
            $currPageIdx = 0;

            foreach ($actList as $actIdx => $act) {
                $rowHeight = $rowHeights[$actIdx] ?? $this->config['row']['min_height_mm'];
                $sisipBeforeH = ! empty($reservedSisip[$actIdx]['before']) ? $connectorHeightMM : 0.0;
                $sisipAfterH = ! empty($reservedSisip[$actIdx]['after']) ? $connectorHeightMM : 0.0;
                $actEffectiveH = $rowHeight + $sisipBeforeH + $sisipAfterH;

                $pageReserved = ($reservedHeights[$currPageIdx]['top'] ?? 0.0) + ($reservedHeights[$currPageIdx]['bottom'] ?? 0.0);
                $pageLimit = max($actEffectiveH, $availableContentHeight - $pageReserved);

                if ($currentPageHeight + $actEffectiveH > $pageLimit && count($currentPageRows) > 0) {
                    $pages[] = $currentPageRows;
                    $currPageIdx++;
                    $currentPageRows = [$actIdx];
                    $currentPageHeight = $actEffectiveH;
                } else {
                    $currentPageRows[] = $actIdx;
                    $currentPageHeight += $actEffectiveH;
                }
            }
            if (count($currentPageRows) > 0) {
                $pages[] = $currentPageRows;
            }
            if (empty($pages)) {
                $pages[] = [];
            }

            // Map actIdx -> pageIdx
            $actPageMap = [];
            foreach ($pages as $pIdx => $pRows) {
                foreach ($pRows as $aIdx) {
                    $actPageMap[$aIdx] = $pIdx;
                }
            }

            // Detect all interpage arrows
            $interpageArrows = [];
            foreach ($actList as $srcIdx => $act) {
                $srcPage = $actPageMap[$srcIdx] ?? 0;
                $branches = $getBranches($srcIdx);
                foreach ($branches as $b) {
                    $tgtIdx = $b['target_idx'];
                    if ($tgtIdx === null || ! isset($actList[$tgtIdx])) {
                        continue;
                    }
                    $dstPage = $actPageMap[$tgtIdx] ?? 0;
                    if ($srcPage !== $dstPage) {
                        $tgtAct = $actList->get($tgtIdx);
                        $tgtExId = (string) ($tgtAct['executor_id'] ?? (is_object($tgtAct) ? ($tgtAct->executor_id ?? '') : '') ?? '');
                        $tgtCol = $executorColMap[$tgtExId] ?? 0;

                        $srcAct = $act;
                        $srcExId = (string) ($srcAct['executor_id'] ?? (is_object($srcAct) ? ($srcAct->executor_id ?? '') : '') ?? '');
                        $srcCol = $executorColMap[$srcExId] ?? 0;

                        $srcActId = (string) ($srcAct['id'] ?? (is_object($srcAct) ? ($srcAct->id ?? '') : '') ?? '');
                        $tgtActId = (string) ($tgtAct['id'] ?? (is_object($tgtAct) ? ($tgtAct->id ?? '') : '') ?? '');

                        $interpageArrows[] = [
                            'src_act_idx' => $srcIdx,
                            'source_act_idx' => $srcIdx,
                            'src_page' => $srcPage,
                            'tgt_act_idx' => $tgtIdx,
                            'target_act_idx' => $tgtIdx,
                            'dst_page' => $dstPage,
                            'branch_label' => $b['label'],
                            'target_activity_id' => $tgtActId,
                            'source_activity_id' => $srcActId,
                            'target_col' => $tgtCol,
                            'source_col' => $srcCol,
                            'source_page_number' => $srcPage + 2,
                            'target_page_number' => $dstPage + 2,
                        ];
                    }
                }
            }

            // Sort interpage arrows:
            // 1. origin page ascending
            // 2. origin activity index ascending
            // 3. 'Ya' before 'Tidak'
            usort($interpageArrows, function ($a, $b) {
                if ($a['src_page'] !== $b['src_page']) {
                    return $a['src_page'] <=> $b['src_page'];
                }
                if ($a['src_act_idx'] !== $b['src_act_idx']) {
                    return $a['src_act_idx'] <=> $b['src_act_idx'];
                }
                $prio = fn ($lbl) => match ($lbl) {
                    'Ya' => 1,
                    'Tidak' => 2,
                    default => 0,
                };

                return $prio($a['branch_label']) <=> $prio($b['branch_label']);
            });

            // Assign unique labels: A, B, C, ... Z, AA, AB, ...
            foreach ($interpageArrows as $i => &$arr) {
                $arr['label'] = self::getConnectorLabel($i);
            }
            unset($arr);

            // Unified page-edge ('baris-konektor') placement with obstacle-aware column selection:
            // - Forward jumps (dst_page > src_page): OUT at bottom of src_page, IN at top of dst_page.
            // - Backward loops (dst_page < src_page): OUT at top of src_page, IN at bottom of dst_page.
            // Boundary-adjacent connectors (last row on page for bottom, first row for top) are placed
            // first so primary sequential connectors claim target_col before secondary/loop connectors.
            $occupiedTopCols = [];    // pageIdx => [col => true]
            $occupiedBottomCols = []; // pageIdx => [col => true]

            $order = array_keys($interpageArrows);
            usort($order, function (int $a, int $b) use ($interpageArrows, $pages): int {
                $arrA = $interpageArrows[$a];
                $arrB = $interpageArrows[$b];
                $backA = $arrA['dst_page'] < $arrA['src_page'];
                $backB = $arrB['dst_page'] < $arrB['src_page'];
                $srcRowsA = $pages[$arrA['src_page']] ?? [];
                $srcRowsB = $pages[$arrB['src_page']] ?? [];
                $dstRowsA = $pages[$arrA['dst_page']] ?? [];
                $dstRowsB = $pages[$arrB['dst_page']] ?? [];

                $isBoundaryA = $backA
                    ? ((! empty($srcRowsA) && $arrA['src_act_idx'] === $srcRowsA[0]) || (! empty($dstRowsA) && $arrA['tgt_act_idx'] === end($dstRowsA)))
                    : ((! empty($srcRowsA) && $arrA['src_act_idx'] === end($srcRowsA)) || (! empty($dstRowsA) && $arrA['tgt_act_idx'] === $dstRowsA[0]));
                $isBoundaryB = $backB
                    ? ((! empty($srcRowsB) && $arrB['src_act_idx'] === $srcRowsB[0]) || (! empty($dstRowsB) && $arrB['tgt_act_idx'] === end($dstRowsB)))
                    : ((! empty($srcRowsB) && $arrB['src_act_idx'] === end($srcRowsB)) || (! empty($dstRowsB) && $arrB['tgt_act_idx'] === $dstRowsB[0]));

                if ($isBoundaryA !== $isBoundaryB) {
                    return $isBoundaryA ? -1 : 1;
                }

                return $a <=> $b;
            });

            foreach ($order as $idx) {
                $arr = &$interpageArrows[$idx];
                $isBackward = $arr['dst_page'] < $arr['src_page'];
                $outEdge = $isBackward ? 'top' : 'bottom';
                $inEdge = $isBackward ? 'bottom' : 'top';
                $srcPage = $arr['src_page'];
                $dstPage = $arr['dst_page'];
                $srcPageRows = $pages[$srcPage] ?? [];
                $dstPageRows = $pages[$dstPage] ?? [];

                $isBoundaryOut = $isBackward
                    ? (! empty($srcPageRows) && $arr['src_act_idx'] === $srcPageRows[0])
                    : (! empty($srcPageRows) && $arr['src_act_idx'] === end($srcPageRows));

                $srcActObj = $actList->get($arr['src_act_idx']);
                $manualSideRaw = null;
                if (($arr['branch_label'] ?? null) === 'Ya') {
                    $manualSideRaw = is_array($srcActObj) ? ($srcActObj['yes_side'] ?? null) : ($srcActObj->yes_side ?? null);
                } elseif (($arr['branch_label'] ?? null) === 'Tidak') {
                    $manualSideRaw = is_array($srcActObj) ? ($srcActObj['no_side'] ?? null) : ($srcActObj->no_side ?? null);
                }

                $siblingCol = null;
                if (! empty($arr['branch_label'])) {
                    foreach ($getBranches($arr['src_act_idx']) as $sib) {
                        if (($sib['label'] ?? null) !== $arr['branch_label'] && isset($sib['target_idx'])) {
                            $siblingCol = $actCols[$sib['target_idx']] ?? null;
                            break;
                        }
                    }
                }

                $preferredOutCol = $isBoundaryOut ? $arr['target_col'] : $arr['source_col'];
                $preferredInCol = $arr['target_col'];
                $occupiedOut = $outEdge === 'top'
                    ? ($occupiedTopCols[$srcPage] ?? [])
                    : ($occupiedBottomCols[$srcPage] ?? []);
                $occupiedIn = $inEdge === 'top'
                    ? ($occupiedTopCols[$dstPage] ?? [])
                    : ($occupiedBottomCols[$dstPage] ?? []);

                [$jointCol, $jointScore] = $this->pickBestJointEdgeConnectorColumn(
                    $srcPageRows,
                    $arr['src_act_idx'],
                    $outEdge,
                    $preferredOutCol,
                    $dstPageRows,
                    $arr['tgt_act_idx'],
                    $inEdge,
                    $preferredInCol,
                    $numExecutors,
                    $actCols,
                    $occupiedOut,
                    $occupiedIn,
                    $manualSideRaw,
                    $siblingCol,
                    $isBackward
                );

                if ($jointScore < 1000.0) {
                    $pickedOutCol = $jointCol;
                    $pickedInCol = $jointCol;
                } else {
                    $pickedOutCol = $this->pickBestEdgeConnectorColumn(
                        $srcPageRows,
                        $arr['src_act_idx'],
                        $outEdge,
                        $preferredOutCol,
                        $numExecutors,
                        $actCols,
                        $occupiedOut,
                        $manualSideRaw,
                        $isBackward
                    );
                    $pickedInCol = $this->pickBestEdgeConnectorColumn(
                        $dstPageRows,
                        $arr['tgt_act_idx'],
                        $inEdge,
                        $preferredInCol,
                        $numExecutors,
                        $actCols,
                        $occupiedIn,
                        null,
                        $isBackward
                    );
                }

                $arr['out_placement'] = 'baris-konektor';
                $arr['out_edge'] = $outEdge;
                $arr['out_col'] = $pickedOutCol;
                $arr['out_side'] = null;

                $arr['in_placement'] = 'baris-konektor';
                $arr['in_edge'] = $inEdge;
                $arr['in_col'] = $pickedInCol;
                $arr['in_side'] = null;

                if ($outEdge === 'top') {
                    $occupiedTopCols[$srcPage][$pickedOutCol] = true;
                } else {
                    $occupiedBottomCols[$srcPage][$pickedOutCol] = true;
                }

                if ($inEdge === 'top') {
                    $occupiedTopCols[$dstPage][$pickedInCol] = true;
                } else {
                    $occupiedBottomCols[$dstPage][$pickedInCol] = true;
                }
            }
            unset($arr);

            // Pack edge connector rows per page avoiding column collisions
            $topRowsPerPage = [];
            $bottomRowsPerPage = [];
            foreach ($pages as $pIdx => $_) {
                $topRowsPerPage[$pIdx] = [];
                $bottomRowsPerPage[$pIdx] = [];
            }

            $packEdgeConnector = function (array &$edgeRows, int $col, string $arah, array $arr): void {
                foreach ($edgeRows as &$rowItems) {
                    if (! isset($rowItems[$col])) {
                        $rowItems[$col] = ['arah' => $arah, 'arr' => $arr];

                        return;
                    }
                }
                unset($rowItems);
                $edgeRows[] = [$col => ['arah' => $arah, 'arr' => $arr]];
            };

            foreach ($interpageArrows as $arr) {
                if ($arr['in_edge'] === 'top') {
                    $packEdgeConnector($topRowsPerPage[$arr['dst_page']], $arr['in_col'], 'in', $arr);
                } else {
                    $packEdgeConnector($bottomRowsPerPage[$arr['dst_page']], $arr['in_col'], 'in', $arr);
                }

                if ($arr['out_edge'] === 'top') {
                    $packEdgeConnector($topRowsPerPage[$arr['src_page']], $arr['out_col'], 'out', $arr);
                } else {
                    $packEdgeConnector($bottomRowsPerPage[$arr['src_page']], $arr['out_col'], 'out', $arr);
                }
            }

            // Check stability with monotonic non-decreasing reservation to prevent oscillation
            $newReservedHeights = [];
            $newReservedSisip = [];
            $changed = false;

            foreach ($pages as $pIdx => $_) {
                $topH = count($topRowsPerPage[$pIdx]) * $connectorHeightMM;
                $botH = count($bottomRowsPerPage[$pIdx]) * $connectorHeightMM;

                $prevTopH = $reservedHeights[$pIdx]['top'] ?? 0.0;
                $prevBotH = $reservedHeights[$pIdx]['bottom'] ?? 0.0;

                $targetTopH = max($prevTopH, $topH);
                $targetBotH = max($prevBotH, $botH);

                if ($targetTopH !== $prevTopH || $targetBotH !== $prevBotH) {
                    $changed = true;
                }

                $newReservedHeights[$pIdx] = [
                    'top' => $targetTopH,
                    'bottom' => $targetBotH,
                ];
            }

            foreach ($interpageArrows as $arr) {
                if ($arr['out_placement'] === 'baris-konektor-sisip') {
                    $aIdx = $arr['src_act_idx'];
                    if (empty($reservedSisip[$aIdx]['after'])) {
                        $changed = true;
                    }
                    $newReservedSisip[$aIdx]['after'] = true;
                }
                if ($arr['in_placement'] === 'baris-konektor-sisip') {
                    $aIdx = $arr['tgt_act_idx'];
                    if (empty($reservedSisip[$aIdx]['before'])) {
                        $changed = true;
                    }
                    $newReservedSisip[$aIdx]['before'] = true;
                }
            }

            $reservedHeights = $newReservedHeights;
            $reservedSisip = $newReservedSisip;
            $finalPages = $pages;
            $finalTopRows = $topRowsPerPage;
            $finalBottomRows = $bottomRowsPerPage;
            $finalInterpageArrows = $interpageArrows;

            if (! $changed) {
                $isStable = true;
                break;
            }
        }

        // If not stable within maxIterations, log warning
        if (! $isStable) {
            Log::warning('SopPaginator: Paginasi konektor belum stabil dalam 6 iterasi, menggunakan cadangan konservatif.');
        }

        // Assemble rows for each page
        $pageRowsList = [];
        foreach ($finalPages as $pIdx => $pActivityIndices) {
            $rows = [];

            // 1. Top connector rows (page top edge: incoming forward or outgoing backward loop)
            foreach ($finalTopRows[$pIdx] as $topRowCols) {
                $conns = [];
                $dirs = [];
                foreach ($topRowCols as $col => $entry) {
                    $arr = $entry['arr'];
                    $arah = $entry['arah'];
                    $dirs[$arah] = true;
                    $conns[] = [
                        'label' => $arr['label'],
                        'arah' => $arah,
                        'kolomPelaksana' => $col,
                        'col' => $col,
                        'aktivitasTujuanId' => $arr['target_activity_id'],
                        'aktivitasAsalId' => $arr['source_activity_id'],
                        'target_activity_id' => $arr['target_activity_id'],
                        'source_activity_id' => $arr['source_activity_id'],
                        'target_act_idx' => $arr['tgt_act_idx'],
                        'source_act_idx' => $arr['src_act_idx'],
                        'branch_label' => $arr['branch_label'],
                        'is_inline' => false,
                    ];
                }
                $rowDir = count($dirs) === 1 ? (string) array_key_first($dirs) : 'mixed';
                $rows[] = [
                    'type' => 'connector',
                    'connector_direction' => $rowDir,
                    'height_mm' => $connectorHeightMM,
                    'connectors' => $conns,
                ];
            }

            // 2. Activity rows (with inline connectors and fallback inserted connector rows)
            foreach ($pActivityIndices as $actIdx) {
                // Fallback 3e: inserted connector row BEFORE this activity (incoming)
                $sisipInConns = [];
                foreach ($finalInterpageArrows as $arr) {
                    if ($arr['tgt_act_idx'] === $actIdx && $arr['in_placement'] === 'baris-konektor-sisip') {
                        $sisipInConns[] = [
                            'label' => $arr['label'],
                            'arah' => 'in',
                            'kolomPelaksana' => $arr['in_col'],
                            'col' => $arr['in_col'],
                            'aktivitasTujuanId' => $arr['target_activity_id'],
                            'aktivitasAsalId' => $arr['source_activity_id'],
                            'target_activity_id' => $arr['target_activity_id'],
                            'source_activity_id' => $arr['source_activity_id'],
                            'target_act_idx' => $arr['tgt_act_idx'],
                            'source_act_idx' => $arr['src_act_idx'],
                            'branch_label' => $arr['branch_label'],
                            'is_inline' => false,
                        ];
                    }
                }
                if (! empty($sisipInConns)) {
                    $rows[] = [
                        'type' => 'connector',
                        'connector_direction' => 'in',
                        'height_mm' => $connectorHeightMM,
                        'connectors' => $sisipInConns,
                    ];
                }

                // Inline connectors for this activity
                $actInlineConns = [];
                foreach ($finalInterpageArrows as $arr) {
                    if ($arr['src_act_idx'] === $actIdx && $arr['out_placement'] === 'sebaris') {
                        $actInlineConns[] = [
                            'label' => $arr['label'],
                            'arah' => 'out',
                            'col' => $arr['out_col'],
                            'side' => $arr['out_side'],
                            'branch_label' => $arr['branch_label'],
                            'target_act_idx' => $arr['tgt_act_idx'],
                            'source_act_idx' => $arr['src_act_idx'],
                            'target_activity_id' => $arr['target_activity_id'],
                            'source_activity_id' => $arr['source_activity_id'],
                            'is_inline' => true,
                        ];
                    }
                    if ($arr['tgt_act_idx'] === $actIdx && $arr['in_placement'] === 'sebaris') {
                        $actInlineConns[] = [
                            'label' => $arr['label'],
                            'arah' => 'in',
                            'col' => $arr['in_col'],
                            'side' => $arr['in_side'],
                            'branch_label' => $arr['branch_label'],
                            'target_act_idx' => $arr['tgt_act_idx'],
                            'source_act_idx' => $arr['src_act_idx'],
                            'target_activity_id' => $arr['target_activity_id'],
                            'source_activity_id' => $arr['source_activity_id'],
                            'is_inline' => true,
                        ];
                    }
                }

                $rows[] = [
                    'type' => 'activity',
                    'activity' => $actList->get($actIdx),
                    'activity_index' => $actIdx,
                    'height_mm' => $rowHeights[$actIdx] ?? $this->config['row']['min_height_mm'],
                    'number' => $actIdx + 1,
                    'connectors' => $actInlineConns,
                    'inline_connectors' => $actInlineConns,
                ];

                // Fallback 3e: inserted connector row AFTER this activity (outgoing)
                $sisipOutConns = [];
                foreach ($finalInterpageArrows as $arr) {
                    if ($arr['src_act_idx'] === $actIdx && $arr['out_placement'] === 'baris-konektor-sisip') {
                        $sisipOutConns[] = [
                            'label' => $arr['label'],
                            'arah' => 'out',
                            'kolomPelaksana' => $arr['out_col'],
                            'col' => $arr['out_col'],
                            'aktivitasTujuanId' => $arr['target_activity_id'],
                            'aktivitasAsalId' => $arr['source_activity_id'],
                            'target_activity_id' => $arr['target_activity_id'],
                            'source_activity_id' => $arr['source_activity_id'],
                            'target_act_idx' => $arr['tgt_act_idx'],
                            'source_act_idx' => $arr['src_act_idx'],
                            'branch_label' => $arr['branch_label'],
                            'is_inline' => false,
                        ];
                    }
                }
                if (! empty($sisipOutConns)) {
                    $rows[] = [
                        'type' => 'connector',
                        'connector_direction' => 'out',
                        'height_mm' => $connectorHeightMM,
                        'connectors' => $sisipOutConns,
                    ];
                }
            }

            // 3. Bottom connector rows (page bottom edge: outgoing forward or incoming backward loop)
            foreach ($finalBottomRows[$pIdx] as $bottomRowCols) {
                $conns = [];
                $dirs = [];
                foreach ($bottomRowCols as $col => $entry) {
                    $arr = $entry['arr'];
                    $arah = $entry['arah'];
                    $dirs[$arah] = true;
                    $conns[] = [
                        'label' => $arr['label'],
                        'arah' => $arah,
                        'kolomPelaksana' => $col,
                        'col' => $col,
                        'aktivitasTujuanId' => $arr['target_activity_id'],
                        'aktivitasAsalId' => $arr['source_activity_id'],
                        'target_activity_id' => $arr['target_activity_id'],
                        'source_activity_id' => $arr['source_activity_id'],
                        'target_act_idx' => $arr['tgt_act_idx'],
                        'source_act_idx' => $arr['src_act_idx'],
                        'branch_label' => $arr['branch_label'],
                        'is_inline' => false,
                    ];
                }
                $rowDir = count($dirs) === 1 ? (string) array_key_first($dirs) : 'mixed';
                $rows[] = [
                    'type' => 'connector',
                    'connector_direction' => $rowDir,
                    'height_mm' => $connectorHeightMM,
                    'connectors' => $conns,
                ];
            }

            $pageRowsList[$pIdx] = $rows;
        }

        // Build activityPageMap: id -> [page, page_idx, local_index, global_index, height]
        $activityPageMap = [];
        foreach ($pageRowsList as $pIdx => $rows) {
            $pageNum = $pIdx + 2;
            foreach ($rows as $localIdx => $rowItem) {
                if ($rowItem['type'] !== 'activity') {
                    continue;
                }
                $actIdx = $rowItem['activity_index'];
                $act = $rowItem['activity'];
                $actId = (string) ($act['id'] ?? (is_object($act) ? ($act->id ?? '') : '') ?? '');
                $tempId = (string) ($act['temp_id'] ?? (is_object($act) ? ($act->temp_id ?? '') : '') ?? '');

                $info = [
                    'page' => $pageNum,
                    'page_idx' => $pIdx,
                    'local_index' => $localIdx,
                    'global_index' => $actIdx,
                    'height' => $rowItem['height_mm'],
                ];

                if ($actId !== '') {
                    $activityPageMap[$actId] = $info;
                }
                if ($tempId !== '') {
                    $activityPageMap[$tempId] = $info;
                }
            }
        }

        // Build result pages with FlowchartRouter
        $resultPages = [];
        $totalPages = count($pageRowsList);
        foreach ($pageRowsList as $pageIdx => $pRows) {
            $pageNum = $pageIdx + 2;
            $pActivities = collect($pRows)
                ->where('type', 'activity')
                ->pluck('activity')
                ->values();

            $pRowHeights = collect($pRows)
                ->map(fn ($r) => $r['height_mm'])
                ->values()
                ->all();

            $flowchart = FlowchartRouter::route(
                $sop,
                $execList,
                $pActivities,
                $activityPageMap,
                $pageNum,
                $pRowHeights,
                $pRows
            );

            $resultPages[] = [
                'page_number' => $pageNum,
                'total_pages' => $totalPages,
                'is_last' => $pageIdx === $totalPages - 1,
                'flowchart' => $flowchart,
                'rows' => $pRows,
            ];
        }

        return [
            'pages' => $resultPages,
            'total_pages' => $totalPages,
            'cover_page' => 1,
            'first_table_page' => 2,
            'activity_page_map' => $activityPageMap,
            'interpage_arrows' => $finalInterpageArrows,
        ];
    }

    /**
     * Pick a single aligned column across both source and destination page edges so matching
     * connector pairs (e.g. B out & B in) line up vertically across the page break.
     *
     * @return array{0: int, 1: float}
     */
    protected function pickBestJointEdgeConnectorColumn(
        array $srcPageActIndices,
        int $srcActIdx,
        string $outEdge,
        int $preferredOutCol,
        array $dstPageActIndices,
        int $tgtActIdx,
        string $inEdge,
        int $preferredInCol,
        int $numExecutors,
        array $actCols,
        array $occupiedOutCols,
        array $occupiedInCols,
        ?string $manualSide = null,
        ?int $siblingCol = null,
        bool $preferLeft = false
    ): array {
        if ($numExecutors <= 1) {
            $penalty = (! empty($occupiedOutCols[0]) ? 1000.0 : 0.0) + (! empty($occupiedInCols[0]) ? 1000.0 : 0.0);

            return [0, $penalty];
        }

        $srcPos = array_search($srcActIdx, $srcPageActIndices, true);
        $srcIntervening = $srcPos !== false
            ? ($outEdge === 'top' ? array_slice($srcPageActIndices, 0, $srcPos) : array_slice($srcPageActIndices, $srcPos + 1))
            : [];

        $tgtPos = array_search($tgtActIdx, $dstPageActIndices, true);
        $dstIntervening = $tgtPos !== false
            ? ($inEdge === 'top' ? array_slice($dstPageActIndices, 0, $tgtPos) : array_slice($dstPageActIndices, $tgtPos + 1))
            : [];

        $srcCol = $actCols[$srcActIdx] ?? $preferredOutCol;
        $bestCol = max(0, min($numExecutors - 1, $preferredInCol));
        $bestScore = INF;

        for ($col = 0; $col < $numExecutors; $col++) {
            $score = 0.0;

            if (! empty($occupiedOutCols[$col])) {
                $score += 1000.0;
            }
            if (! empty($occupiedInCols[$col])) {
                $score += 1000.0;
            }

            foreach ($srcIntervening as $interIdx) {
                if (($actCols[$interIdx] ?? -1) === $col) {
                    $score += 200.0;
                }
            }
            foreach ($dstIntervening as $interIdx) {
                if (($actCols[$interIdx] ?? -1) === $col) {
                    $score += 200.0;
                }
            }

            $score += (abs($col - $preferredOutCol) + abs($col - $preferredInCol)) * 10.0;

            if ($manualSide === 'kiri' && $col >= $preferredOutCol) {
                $score += 30.0;
            } elseif ($manualSide === 'kanan' && $col <= $preferredOutCol) {
                $score += 30.0;
            } elseif ($siblingCol !== null && $siblingCol !== $srcCol) {
                if ($siblingCol < $srcCol && $col > $srcCol) {
                    $score -= 8.0;
                } elseif ($siblingCol > $srcCol && $col < $srcCol) {
                    $score -= 8.0;
                }
            } elseif ($preferLeft && $col < $preferredOutCol) {
                $score -= 3.0;
            }

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestCol = $col;
            }
        }

        return [$bestCol, $bestScore];
    }

    /**
     * Pick the clearest executor column on a page edge (top/bottom) for an off-page connector,
     * avoiding already-occupied columns on that edge and activity shapes between the anchor and edge.
     */
    protected function pickBestEdgeConnectorColumn(
        array $pageActIndices,
        int $anchorActIdx,
        string $edge,
        int $preferredCol,
        int $numExecutors,
        array $actCols,
        array $occupiedEdgeCols,
        ?string $manualSide = null,
        bool $preferLeft = false
    ): int {
        if ($numExecutors <= 1) {
            return 0;
        }

        $anchorPos = array_search($anchorActIdx, $pageActIndices, true);
        $interveningIndices = [];
        if ($anchorPos !== false) {
            $interveningIndices = $edge === 'top'
                ? array_slice($pageActIndices, 0, $anchorPos)
                : array_slice($pageActIndices, $anchorPos + 1);
        }

        $bestCol = max(0, min($numExecutors - 1, $preferredCol));
        $bestScore = INF;

        for ($col = 0; $col < $numExecutors; $col++) {
            $score = 0.0;

            if (! empty($occupiedEdgeCols[$col])) {
                $score += 1000.0;
            }

            foreach ($interveningIndices as $interIdx) {
                if (($actCols[$interIdx] ?? -1) === $col) {
                    $score += 200.0;
                }
            }

            $score += abs($col - $preferredCol) * 10.0;

            if ($manualSide === 'kiri' && $col >= $preferredCol) {
                $score += 30.0;
            } elseif ($manualSide === 'kanan' && $col <= $preferredCol) {
                $score += 30.0;
            } elseif ($preferLeft && $col < $preferredCol) {
                $score -= 3.0;
            }

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestCol = $col;
            }
        }

        return $bestCol;
    }

    /**
     * Normalize activities from SOP or snapshot.
     */
    protected function normalizeActivities($sop, $activities): Collection
    {
        if ($activities instanceof Collection) {
            return $activities->values();
        }

        if (is_array($activities)) {
            return collect($activities)->values();
        }

        if ($sop instanceof Sop) {
            return $sop->activities()->orderBy('urutan')->get();
        }

        // Fallback: try to get from sop property
        if (is_object($sop) && method_exists($sop, 'activities')) {
            $acts = $sop->activities;
            if ($acts instanceof Collection) {
                return $acts->values();
            }
            if (is_array($acts)) {
                return collect($acts)->values();
            }
        }

        return collect();
    }

    /**
     * Normalize executors from SOP or passed data.
     */
    protected function normalizeExecutors($sop, $executors): Collection
    {
        if ($executors instanceof Collection) {
            return $executors->values();
        }

        if (is_array($executors)) {
            return collect($executors)->values();
        }

        if ($sop instanceof Sop) {
            return $sop->executors()->orderBy('urutan')->get();
        }

        if (is_object($sop) && method_exists($sop, 'executors')) {
            $exs = $sop->executors;
            if ($exs instanceof Collection) {
                return $exs->values();
            }
            if (is_array($exs)) {
                return collect($exs)->values();
            }
        }

        return collect();
    }

    /**
     * Compute column widths based on number of executors.
     */
    protected function computeColumnWidths(int $numExecutors, Collection $execList): array
    {
        // Widths based on config
        $noWidth = $this->config['columns']['no_mm'];
        $aktivitasWidth = $this->config['columns']['aktivitas_mm'];
        $mutuBakuWidth = $this->config['columns']['mutu_baku_mm'];
        $executorMinWidth = $this->config['columns']['executor_min_mm'];

        // Sisa lebar untuk pelaksana
        $sisa = $this->pageWidthMM
            - $noWidth
            - $aktivitasWidth
            - 4 * $mutuBakuWidth; // 4 kolom Mutu Baku

        $executorColWidth = $numExecutors > 0
            ? max($executorMinWidth, $sisa / $numExecutors)
            : $sisa;

        return [
            'no_mm' => $noWidth,
            'aktivitas_mm' => $aktivitasWidth,
            'mutu_baku_mm' => $mutuBakuWidth,
            'executor_col_mm' => $executorColWidth,
            'num_executors' => $numExecutors,
        ];
    }

    /**
     * Estimate row height for each activity based on text content.
     *
     * For each text column (Aktivitas, Input, Waktu, Output, Keterangan):
     *   rows = ceil(characters / chars_per_line)
     *   chars_per_line = floor((colWidth - 3) / (fontPt * 0.3528 * factor))
     *   rowHeight = max(minHeight, maxRows * lineHeight + 2 * paddingVertikal)
     *
     * @return array [activityIdx => heightMM]
     */
    protected function estimateRowHeights(Collection $actList, array $colWidths): array
    {
        $fontPt = $this->config['typography']['font_size_pt'];
        $lineHeightMM = $this->config['typography']['line_height_mm'];
        $paddingVert = $this->config['typography']['vertical_padding_mm'];
        $minRowHeight = (float) $this->config['row']['min_height_mm'];
        $decisionMinRowHeight = (float) ($this->config['row']['decision_min_height_mm'] ?? 22.0);
        $maxRowHeight = (float) $this->config['row']['max_height_mm'];
        $charFactor = $this->config['typography']['char_width_factor'];

        $heights = [];

        foreach ($actList as $actIdx => $act) {
            $maxTextRows = 1;
            $shape = is_array($act) ? ($act['shape'] ?? 'process') : ($act->shape ?? 'process');
            $effectiveMinHeight = ($shape === 'decision') ? $decisionMinRowHeight : $minRowHeight;

            // Kolom Aktivitas (uraian)
            $uraian = is_array($act) ? ($act['uraian'] ?? '') : ($act->uraian ?? '');
            if ($uraian) {
                $maxTextRows = max($maxTextRows, $this->countTextLines((string) $uraian, (float) $colWidths['aktivitas_mm'], $fontPt, $charFactor));
            }

            // Kolom Mutu Baku
            foreach (['input', 'waktu', 'output', 'keterangan'] as $field) {
                $val = is_array($act) ? ($act[$field] ?? '') : ($act->{$field} ?? '');
                if ($val) {
                    $maxTextRows = max($maxTextRows, $this->countTextLines((string) $val, (float) $colWidths['mutu_baku_mm'], $fontPt, $charFactor));
                }
            }

            // Tinggi baris deterministik
            $computedHeight = max($effectiveMinHeight, ($maxTextRows * $lineHeightMM) + (2 * $paddingVert));
            $computedHeight = ceil($computedHeight * 2) / 2.0; // round up to nearest 0.5mm
            $computedHeight = min($computedHeight, $maxRowHeight);

            $heights[$actIdx] = $computedHeight;
        }

        return $heights;
    }

    /**
     * Count rendered lines for a given text snippet taking into account line wrapping and newlines.
     */
    protected function countTextLines(string $text, float $colWidthMM, float $fontPt, float $charFactor): int
    {
        $text = trim($text);
        if ($text === '') {
            return 1;
        }

        $charsPerLine = max(1, (int) floor(($colWidthMM - 3.0) / ($fontPt * 0.3528 * $charFactor)));
        $paragraphs = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $total = 0;

        foreach ($paragraphs as $para) {
            $trimmed = trim($para);
            if ($trimmed === '') {
                $total += 1;

                continue;
            }

            $words = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $linesInPara = 1;
            $currentLineLen = 0;

            foreach ($words as $word) {
                // Pecah token bertanda "/" yang lebih panjang dari 1 baris agar sesuai perilaku wrap browser
                if (str_contains($word, '/') && mb_strlen($word) > $charsPerLine) {
                    $segments = explode('/', $word);
                    $lastIdx = count($segments) - 1;
                    $chunks = [];
                    foreach ($segments as $idx => $seg) {
                        $chunks[] = $idx < $lastIdx ? $seg.'/' : $seg;
                    }
                    $chunks = array_values(array_filter($chunks, fn (string $c) => $c !== ''));

                    foreach ($chunks as $chunkIdx => $chunk) {
                        $chunkLen = mb_strlen($chunk);
                        $spaceCost = ($chunkIdx === 0 && $currentLineLen > 0) ? 1 : 0;

                        if ($currentLineLen === 0 || ($currentLineLen + $spaceCost + $chunkLen <= $charsPerLine)) {
                            $currentLineLen += $spaceCost + $chunkLen;
                        } else {
                            $linesInPara++;
                            $currentLineLen = $chunkLen;
                        }

                        if ($currentLineLen > $charsPerLine) {
                            $extraLines = (int) floor(($currentLineLen - 1) / $charsPerLine);
                            $linesInPara += $extraLines;
                            $currentLineLen = (($currentLineLen - 1) % $charsPerLine) + 1;
                        }
                    }

                    continue;
                }

                $wordLen = mb_strlen($word);

                if ($currentLineLen === 0) {
                    if ($wordLen <= $charsPerLine) {
                        $currentLineLen = $wordLen;
                    } else {
                        $extraLines = (int) floor(($wordLen - 1) / $charsPerLine);
                        $linesInPara += $extraLines;
                        $currentLineLen = (($wordLen - 1) % $charsPerLine) + 1;
                    }
                } elseif ($currentLineLen + 1 + $wordLen <= $charsPerLine) {
                    $currentLineLen += 1 + $wordLen;
                } else {
                    $linesInPara++;
                    if ($wordLen <= $charsPerLine) {
                        $currentLineLen = $wordLen;
                    } else {
                        $extraLines = (int) floor(($wordLen - 1) / $charsPerLine);
                        $linesInPara += $extraLines;
                        $currentLineLen = (($wordLen - 1) % $charsPerLine) + 1;
                    }
                }
            }

            $total += $linesInPara;
        }

        return max(1, $total);
    }

    /**
     * Build pages greedily: fill rows until remaining height is insufficient, then new page.
     * Rows are never split.
     *
     * @return array [pageIdx => [rowIdx => heightMM, ...], ...]
     */
    protected function buildPagesGreedy(Collection $actList, array $rowHeights, array $colWidths, int $numExecutors): array
    {
        $availableHeight = $this->pageHeightMM - $this->headerTotalHeightMM;
        $pages = [];
        $currentPageRows = [];
        $currentPageHeight = 0;

        foreach ($actList as $actIdx => $act) {
            $rowHeight = $rowHeights[$actIdx] ?? $this->config['row']['min_height_mm'];

            // Cek apakah baris ini muat di halaman saat ini
            if ($currentPageHeight + $rowHeight > $availableHeight) {
                // Halaman penuh (atau baris pertama di halaman baru)
                if (count($currentPageRows) > 0) {
                    $pages[] = $currentPageRows;
                }
                $currentPageRows = [$actIdx];
                $currentPageHeight = $rowHeight;
            } else {
                // Tambah ke halaman saat ini
                $currentPageRows[] = $actIdx;
                $currentPageHeight += $rowHeight;
            }
        }

        // Halaman terakhir
        if (count($currentPageRows) > 0) {
            $pages[] = $currentPageRows;
        }

        if (empty($pages)) {
            $pages[] = [];
        }

        return $pages;
    }

    /**
     * Get total pages including cover.
     */
    public function getTotalPages($sop, $executors = null, $activities = null): int
    {
        $result = $this->paginate($sop, $executors, $activities);

        return $result['total_pages'] + 1; // +1 untuk cover
    }

    /**
     * Memoized paginate per (sop id, updated_at).
     *
     * @param  Sop  $sop
     * @param  mixed  $executors
     * @param  mixed  $activities
     */
    /** @var array<string, array> */
    protected static array $requestMemo = [];

    /**
     * Memoized paginate per (sop id, updated_at) within current request.
     */
    public function paginateMemoized($sop, $executors = null, $activities = null): array
    {
        $dataHash = md5(json_encode([$executors, $activities]));
        $key = 'sop_'.($sop?->id ?? 'temp').'_'.($sop?->updated_at?->format('U') ?? 'now').'_'.$dataHash;

        if (! isset(static::$requestMemo[$key])) {
            static::$requestMemo[$key] = $this->paginate($sop, $executors, $activities);
        }

        return static::$requestMemo[$key];
    }
}
