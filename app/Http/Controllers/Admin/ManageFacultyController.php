<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ManageFacultyController extends Controller
{
    public function index(Request $request): View|RedirectResponse|Response
    {
        [$conn, $laravelUser] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request, $laravelUser) {
            return require app_path('Support/manage_faculty_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse || $result instanceof Response) {
            return $result;
        }

        return view('admin.manage-faculty', $result);
    }

    public function shsOptions(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/shs_schema.php');
        ensure_shs_schema($conn);

        $action = (string) $request->query('action', '');

        try {
            switch ($action) {
                case 'programs':
                    $schoolId = (int) $request->query('school_id', 0);
                    if ($schoolId <= 0) {
                        return response()->json(['success' => true, 'programs' => []]);
                    }
                    $q = $conn->prepare('SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name');
                    $q->bind_param('i', $schoolId);
                    $q->execute();
                    $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
                    $out = [];
                    foreach ($rows as $r) {
                        if (self::isShsProgram((string) $r['program_name'])) {
                            $type = stripos((string) $r['program_name'], 'techpro') !== false ? 'TechPro' : 'Academic Track';
                            $out[] = ['id' => (int) $r['id'], 'program_name' => $r['program_name'], 'program_type' => $type];
                        }
                    }
                    // Fallback: if naming does not match the SHS keywords, still expose school programs
                    // so Grade 11/12 assignment flow remains usable.
                    if (empty($out) && !empty($rows)) {
                        foreach ($rows as $r) {
                            $type = stripos((string) $r['program_name'], 'techpro') !== false ? 'TechPro' : 'Academic Track';
                            $out[] = ['id' => (int) $r['id'], 'program_name' => $r['program_name'], 'program_type' => $type];
                        }
                    }
                    return response()->json(['success' => true, 'programs' => $out]);

                case 'clusters':
                    // Filter by program_id IN (merged SHS track rows), not (school_id + single program_id).
                    // UI may pick a "canonical" school bucket (e.g. All grade) while strands live under
                    // another bucket (e.g. school_id=3, program_id=9) — old query returned no rows.
                    $programId = (int) $request->query('program_id', 0);
                    $grade = (string) $request->query('grade_level', '');
                    if (! in_array($grade, ['11', '12', 'both'], true)) {
                        return response()->json(['success' => true, 'clusters' => []]);
                    }
                    $programIds = self::resolveClusterProgramIds($request, $programId);
                    if ($programIds === []) {
                        return response()->json(['success' => true, 'clusters' => []]);
                    }
                    $placeholders = implode(',', array_fill(0, count($programIds), '?'));
                    $types = str_repeat('i', count($programIds));
                    if ($grade === 'both') {
                        $sql = "SELECT id, cluster_name, cluster_code, grade_level FROM shs_clusters
                                WHERE program_id IN ({$placeholders}) AND status = 'active'
                                AND grade_level IN ('both','11','12')
                                ORDER BY sort_order, cluster_name";
                        $st = $conn->prepare($sql);
                        if ($st) {
                            $st->bind_param($types, ...$programIds);
                        }
                    } else {
                        $sql = "SELECT id, cluster_name, cluster_code, grade_level FROM shs_clusters
                                WHERE program_id IN ({$placeholders}) AND status = 'active'
                                AND (grade_level = 'both' OR grade_level = ?)
                                ORDER BY sort_order, cluster_name";
                        $st = $conn->prepare($sql);
                        if ($st) {
                            $st->bind_param($types . 's', ...array_merge($programIds, [$grade]));
                        }
                    }
                    $clusters = [];
                    if ($st) {
                        $st->execute();
                        $clusters = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                        $st->close();
                    }

                    return response()->json(['success' => true, 'clusters' => $clusters]);

                case 'sections':
                    $clusterId = (int) $request->query('cluster_id', 0);
                    if ($clusterId <= 0) {
                        return response()->json(['success' => true, 'sections' => []]);
                    }
                    $st = $conn->prepare("SELECT id, section_name, grade_level, track_type FROM sections WHERE cluster_id = ? AND status = 'Active' ORDER BY section_name");
                    $st->bind_param('i', $clusterId);
                    $st->execute();
                    $sections = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                    foreach ($sections as &$row) {
                        if (isset($row['id'])) {
                            $row['id'] = (int) $row['id'];
                        }
                    }
                    unset($row);
                    return response()->json(['success' => true, 'sections' => $sections]);

                case 'sections_by_context':
                    $programId = (int) $request->query('program_id', 0);
                    $grade = (string) $request->query('grade_level', '');
                    if (! in_array($grade, ['11', '12', 'both'], true)) {
                        return response()->json(['success' => true, 'sections' => []]);
                    }
                    $programIds = self::resolveClusterProgramIds($request, $programId);
                    if ($programIds === []) {
                        return response()->json(['success' => true, 'sections' => []]);
                    }
                    $placeholders = implode(',', array_fill(0, count($programIds), '?'));
                    $types = str_repeat('i', count($programIds));
                    if ($grade === 'both') {
                        $sql = "SELECT sec.id, sec.section_name, sec.grade_level, sec.track_type, sec.cluster_id
                                FROM sections sec
                                JOIN shs_clusters clu ON sec.cluster_id = clu.id
                                WHERE clu.program_id IN ({$placeholders}) AND sec.status = 'Active'
                                  AND sec.grade_level IN ('11','12','both')
                                  AND clu.grade_level IN ('11','12','both')
                                ORDER BY sec.section_name";
                        $st = $conn->prepare($sql);
                        if ($st) {
                            $st->bind_param($types, ...$programIds);
                        }
                    } else {
                        $sql = "SELECT sec.id, sec.section_name, sec.grade_level, sec.track_type, sec.cluster_id
                                FROM sections sec
                                JOIN shs_clusters clu ON sec.cluster_id = clu.id
                                WHERE clu.program_id IN ({$placeholders}) AND sec.status = 'Active'
                                  AND (sec.grade_level = ? OR sec.grade_level = 'both')
                                  AND (clu.grade_level = ? OR clu.grade_level = 'both')
                                ORDER BY sec.section_name";
                        $st = $conn->prepare($sql);
                        if ($st) {
                            $st->bind_param($types . 'ss', ...array_merge($programIds, [$grade, $grade]));
                        }
                    }
                    $sections = [];
                    if ($st) {
                        $st->execute();
                        $sections = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                        $st->close();
                    }
                    foreach ($sections as &$row) {
                        if (isset($row['id'])) {
                            $row['id'] = (int) $row['id'];
                        }
                        if (isset($row['cluster_id'])) {
                            $row['cluster_id'] = (int) $row['cluster_id'];
                        }
                    }
                    unset($row);

                    return response()->json(['success' => true, 'sections' => $sections]);

                case 'subjects':
                    $programId = (int) $request->query('program_id', 0);
                    $grade = (string) $request->query('grade_level', '');
                    if ($programId <= 0 || !in_array($grade, ['11', '12', 'both'], true)) {
                        return response()->json(['success' => true, 'subjects' => []]);
                    }
                    $pidCheck = $conn->query("SHOW COLUMNS FROM subjects LIKE 'program_id'");
                    if (!$pidCheck || $pidCheck->num_rows === 0) {
                        return response()->json(['success' => true, 'subjects' => []]);
                    }
                    $programIds = self::resolveSubjectProgramIds($conn, $request, $programId);
                    $placeholders = implode(',', array_fill(0, count($programIds), '?'));
                    if ($grade === 'both') {
                        $types = str_repeat('i', count($programIds));
                        $sql = "SELECT id, subject_code, subject_name, semester FROM subjects
                                WHERE program_id IN ({$placeholders})
                                AND grade_level IN ('11','12','both')
                                AND (status IS NULL OR status = 'active')
                                ORDER BY subject_code, semester";
                        $bind = $programIds;
                    } else {
                        $types = str_repeat('i', count($programIds)) . 's';
                        $sql = "SELECT id, subject_code, subject_name, semester FROM subjects
                                WHERE program_id IN ({$placeholders})
                                AND (grade_level = ? OR grade_level = 'both')
                                AND (status IS NULL OR status = 'active')
                                ORDER BY subject_code, semester";
                        $bind = array_merge($programIds, [$grade]);
                    }
                    $st = $conn->prepare($sql);
                    if ($st) {
                        $st->bind_param($types, ...$bind);
                        $st->execute();
                        $subjects = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                        $st->close();
                    } else {
                        $subjects = [];
                    }
                    $seenCodes = [];
                    $deduped = [];
                    foreach ($subjects as $row) {
                        $code = (string) ($row['subject_code'] ?? '');
                        if ($code === '' || isset($seenCodes[$code])) {
                            continue;
                        }
                        $seenCodes[$code] = true;
                        if (isset($row['id'])) {
                            $row['id'] = (int) $row['id'];
                        }
                        $deduped[] = $row;
                    }
                    return response()->json(['success' => true, 'subjects' => $deduped]);

                default:
                    return response()->json(['success' => false, 'message' => 'Unknown action'], 400);
            }
        } finally {
            $conn->close();
        }
    }

    private static function isShsProgram(string $name): bool
    {
        $n = strtolower($name);
        return strpos($n, 'academic') !== false || strpos($n, 'techpro') !== false || $name === 'Academic Track' || $name === 'TechPro';
    }

    /**
     * Program ids for shs_clusters (same merged list as subjects dropdown).
     *
     * @return int[]
     */
    private static function resolveClusterProgramIds(Request $request, int $programId): array
    {
        $raw = trim((string) $request->query('program_ids', ''));
        $ids = [];
        if ($programId > 0) {
            $ids[] = $programId;
        }
        if ($raw !== '') {
            foreach (explode(',', $raw) as $part) {
                $i = (int) trim((string) $part);
                if ($i > 0) {
                    $ids[] = $i;
                }
            }
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * Merge curriculum rows across duplicate SHS program_ids (same track, same school bucket).
     *
     * @return int[]
     */
    private static function resolveSubjectProgramIds(\mysqli $conn, Request $request, int $programId): array
    {
        $raw = trim((string) $request->query('program_ids', ''));
        if ($raw !== '') {
            $ids = array_values(array_unique(array_filter(array_map(static fn ($v) => (int) trim((string) $v), explode(',', $raw)), static fn (int $id): bool => $id > 0)));

            return $ids !== [] ? $ids : [$programId];
        }

        $schoolId = (int) $request->query('school_id', 0);
        if ($schoolId <= 0) {
            return [$programId];
        }

        $pnStmt = $conn->prepare('SELECT program_name FROM programs WHERE id = ? LIMIT 1');
        if (! $pnStmt) {
            return [$programId];
        }
        $pnStmt->bind_param('i', $programId);
        $pnStmt->execute();
        $prow = $pnStmt->get_result()->fetch_assoc();
        $pnStmt->close();
        $pname = strtolower((string) ($prow['program_name'] ?? ''));
        $isTech = $pname !== '' && (strpos($pname, 'techpro') !== false || $pname === 'techpro');
        if ($isTech) {
            $q = $conn->prepare(
                "SELECT id FROM programs WHERE school_id = ? AND (program_name LIKE '%TechPro%' OR program_name = 'TechPro')"
            );
        } else {
            $q = $conn->prepare(
                "SELECT id FROM programs WHERE school_id = ? AND (program_name LIKE '%Academic%' OR program_name = 'Academic Track')"
            );
        }
        if (! $q) {
            return [$programId];
        }
        $q->bind_param('i', $schoolId);
        $q->execute();
        $res = $q->get_result();
        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int) ($row['id'] ?? 0);
        }
        $q->close();
        $ids = array_values(array_filter(array_unique($ids), static fn (int $id): bool => $id > 0));

        return $ids !== [] ? $ids : [$programId];
    }
}

