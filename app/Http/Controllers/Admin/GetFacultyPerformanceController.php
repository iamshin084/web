<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetFacultyPerformanceController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (! isset($_SESSION['admin_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        [$conn] = LegacyDashboardBootstrap::boot();

        $faculty_id     = $request->integer('faculty_id', 0);
        $academic_year  = $request->integer('academic_year', 0);
        $grading_period = $request->input('grading_period', null);

        if (! $faculty_id) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Invalid faculty ID']);
        }

        // Check required tables
        $tables_check    = [];
        $required_tables = ['users', 'faculty_evaluations', 'evaluation_criteria', 'evaluation_details', 'subjects', 'programs'];
        foreach ($required_tables as $table) {
            $chk = $conn->query("SHOW TABLES LIKE '{$table}'");
            $tables_check[$table] = ($chk && $chk->num_rows > 0);
        }

        if (! $tables_check['users']) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Database tables not properly set up']);
        }

        // ── Faculty basic info ────────────────────────────────────────────────
        $faculty_query = $conn->prepare("
            SELECT u.id AS user_id, u.name, u.email,
                   p.program_name,
                   s.subject_name,
                   s.track_type,
                   s.grade_level
            FROM   users u
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN subjects s ON u.subject_id = s.id
            WHERE  u.id = ? AND u.account_type = 2
        ");
        $faculty_query->bind_param('i', $faculty_id);
        $faculty_query->execute();
        $faculty = $faculty_query->get_result()->fetch_assoc();

        if (! $faculty) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Faculty not found']);
        }

        $faculty['program_name'] = $faculty['program_name'] ?? 'Not Assigned';
        $faculty['subject_name'] = $faculty['subject_name'] ?? 'Not Assigned';
        $faculty['track_type']   = $faculty['track_type']   ?? 'N/A';
        $faculty['grade_level']  = $faculty['grade_level']  ?? 'N/A';

        // ── Evaluation statistics ─────────────────────────────────────────────
        $stats = [
            'total_evaluations' => 0,
            'avg_rating'        => 0,
            'max_rating'        => 0,
            'min_rating'        => 0,
            'std_deviation'     => 0,
        ];

        if ($tables_check['faculty_evaluations']) {
            $stats_sql    = "SELECT COUNT(*) AS total_evaluations,
                                    AVG(overall_rating)    AS avg_rating,
                                    MAX(overall_rating)    AS max_rating,
                                    MIN(overall_rating)    AS min_rating,
                                    IFNULL(STDDEV(overall_rating), 0) AS std_deviation
                             FROM   faculty_evaluations
                             WHERE  faculty_id = ? AND status = 'submitted'";
            $params       = [$faculty_id];
            $types        = 'i';

            if ($academic_year > 0) {
                $stats_sql .= ' AND academic_year_id = ?';
                $params[]   = $academic_year;
                $types     .= 'i';
            }
            if ($grading_period && $grading_period !== '' && $grading_period !== 'all') {
                $stats_sql .= ' AND grading_period = ?';
                $params[]   = $grading_period;
                $types     .= 's';
            }

            $stats_stmt = $conn->prepare($stats_sql);
            if ($stats_stmt) {
                $stats_stmt->bind_param($types, ...$params);
                $stats_stmt->execute();
                $stats_result = $stats_stmt->get_result();
                if ($stats_result) {
                    $stats_data = $stats_result->fetch_assoc();
                    if ($stats_data) {
                        $stats = $stats_data;
                    }
                }
            }
        }

        // ── Criteria breakdown ────────────────────────────────────────────────
        $criteria_breakdown = [];
        if ($tables_check['evaluation_criteria'] && $tables_check['evaluation_details'] && $tables_check['faculty_evaluations']) {
            $criteria_sql  = "SELECT ec.criteria_name,
                                     ec.description AS category,
                                     AVG(ed.rating) AS avg_rating,
                                     COUNT(DISTINCT ed.evaluation_id) AS evaluation_count,
                                     MIN(ed.rating) AS min_rating,
                                     MAX(ed.rating) AS max_rating
                              FROM   evaluation_criteria ec
                              INNER JOIN evaluation_details ed ON ec.id = ed.criteria_id
                              INNER JOIN faculty_evaluations fe ON ed.evaluation_id = fe.evaluation_id
                              WHERE  fe.faculty_id = ? AND fe.status = 'submitted'";
            $params        = [$faculty_id];
            $types         = 'i';

            if ($academic_year > 0) {
                $criteria_sql .= ' AND fe.academic_year_id = ?';
                $params[]      = $academic_year;
                $types        .= 'i';
            }
            if ($grading_period && $grading_period !== '' && $grading_period !== 'all') {
                $criteria_sql .= ' AND fe.grading_period = ?';
                $params[]      = $grading_period;
                $types        .= 's';
            }
            $criteria_sql .= ' GROUP BY ec.id ORDER BY avg_rating DESC';

            $criteria_stmt = $conn->prepare($criteria_sql);
            if ($criteria_stmt) {
                $criteria_stmt->bind_param($types, ...$params);
                $criteria_stmt->execute();
                $criteria_result = $criteria_stmt->get_result();
                if ($criteria_result) {
                    $criteria_breakdown = $criteria_result->fetch_all(MYSQLI_ASSOC);
                }
            }
        }

        // ── Recent evaluations (anonymous) ────────────────────────────────────
        $recent_evaluations = [];
        if ($tables_check['faculty_evaluations']) {
            $recent_sql  = "SELECT fe.evaluation_id, fe.evaluation_date, fe.overall_rating, fe.comments,
                                   ay.academic_year AS academic_year, fe.grading_period
                            FROM   faculty_evaluations fe
                            LEFT JOIN academic_years ay ON fe.academic_year_id = ay.id
                            WHERE  fe.faculty_id = ? AND fe.status = 'submitted'";
            $params      = [$faculty_id];
            $types       = 'i';

            if ($academic_year > 0) {
                $recent_sql .= ' AND fe.academic_year_id = ?';
                $params[]    = $academic_year;
                $types      .= 'i';
            }
            if ($grading_period && $grading_period !== '' && $grading_period !== 'all') {
                $recent_sql .= ' AND fe.grading_period = ?';
                $params[]    = $grading_period;
                $types      .= 's';
            }
            $recent_sql .= ' ORDER BY RAND() LIMIT 10';

            $recent_stmt = $conn->prepare($recent_sql);
            if ($recent_stmt) {
                $recent_stmt->bind_param($types, ...$params);
                $recent_stmt->execute();
                $recent_result = $recent_stmt->get_result();
                if ($recent_result) {
                    $recent_evaluations = $recent_result->fetch_all(MYSQLI_ASSOC);
                }
            }
        }

        $conn->close();

        // ── Performance grade ─────────────────────────────────────────────────
        $avg_rating     = (float) ($stats['avg_rating'] ?? 0);
        $weighted_score = $avg_rating;

        if (! empty($criteria_breakdown)) {
            $sum   = 0.0;
            $count = 0;
            foreach ($criteria_breakdown as $criterion) {
                if ((float) $criterion['avg_rating'] > 0) {
                    $sum += (float) $criterion['avg_rating'];
                    $count++;
                }
            }
            if ($count > 0) {
                $weighted_score = $sum / $count;
            }
        }

        if ($weighted_score >= 4.5) {
            $grade = 'A+'; $grade_color = '#28a745'; $grade_label = 'Excellent';
        } elseif ($weighted_score >= 4.0) {
            $grade = 'A';  $grade_color = '#5cb85c'; $grade_label = 'Very Good';
        } elseif ($weighted_score >= 3.5) {
            $grade = 'B+'; $grade_color = '#ffc107'; $grade_label = 'Good';
        } elseif ($weighted_score >= 3.0) {
            $grade = 'B';  $grade_color = '#fd7e14'; $grade_label = 'Satisfactory';
        } elseif ($weighted_score >= 2.5) {
            $grade = 'C';  $grade_color = '#dc3545'; $grade_label = 'Needs Improvement';
        } else {
            $grade = 'D';  $grade_color = '#6c757d'; $grade_label = 'Poor';
        }

        // ── Build HTML (faithfully replicated from legacy ob_start block) ─────
        $html = $this->buildDetailsHtml(
            $faculty,
            $stats,
            $criteria_breakdown,
            $recent_evaluations,
            $avg_rating,
            $weighted_score,
            $grade,
            $grade_color,
            $grade_label
        );

        return response()->json([
            'success'        => true,
            'html'           => $html,
            'faculty'        => $faculty,
            'stats'          => $stats,
            'grade'          => $grade,
            'grade_label'    => $grade_label,
            'grade_color'    => $grade_color,
            'weighted_score' => $weighted_score,
        ]);
    }

    // ── Private HTML builder ──────────────────────────────────────────────────

    private function buildDetailsHtml(
        array $faculty,
        array $stats,
        array $criteria_breakdown,
        array $recent_evaluations,
        float $avg_rating,
        float $weighted_score,
        string $grade,
        string $grade_color,
        string $grade_label
    ): string {
        ob_start();
        $e = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $n = fn($v, int $d = 2): string => number_format((float) $v, $d);
        ?>
<div>
    <div class="detail-section">
        <h6 class="text-primary mb-3"><i class="bi bi-person-badge me-2"></i>Faculty Profile</h6>
        <div class="row">
            <div class="col-md-6">
                <p><strong>Name:</strong> <?= $e($faculty['name']) ?></p>
                <p><strong>Email:</strong> <?= $e($faculty['email']) ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Program:</strong> <?= $e($faculty['program_name']) ?></p>
                <p><strong>Subject:</strong> <?= $e($faculty['subject_name']) ?></p>
                <p><strong>Track / Grade:</strong> <?= $e($faculty['track_type']) ?> &mdash; Grade <?= $e($faculty['grade_level']) ?></p>
            </div>
        </div>
    </div>

    <div class="detail-section">
        <h6 class="text-primary mb-3"><i class="bi bi-graph-up me-2"></i>Performance Summary</h6>
        <div class="row">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h3 class="mb-0"><?= $n($stats['total_evaluations'] ?? 0, 0) ?></h3>
                    <small class="text-muted">Total Evaluations</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h3 class="mb-0"><?= $n($avg_rating) ?></h3>
                    <small class="text-muted">Average Rating</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h3 class="mb-0"><?= $n($weighted_score) ?></h3>
                    <small class="text-muted">Weighted Score</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h3 class="mb-0" style="color:<?= $e($grade_color) ?>"><?= $e($grade) ?></h3>
                    <small class="text-muted">Performance Grade</small>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <div class="progress" style="height:25px;">
                <div class="progress-bar" role="progressbar"
                     style="width:<?= ($weighted_score / 5) * 100 ?>%;background-color:<?= $e($grade_color) ?>;">
                    <?= $e($grade_label) ?> (<?= $n($weighted_score) ?>/5.00)
                </div>
            </div>
        </div>
    </div>

    <?php if (! empty($criteria_breakdown)): ?>
    <div class="detail-section">
        <h6 class="text-primary mb-3"><i class="bi bi-list-check me-2"></i>Criteria Breakdown</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Criteria</th>
                        <th>Category</th>
                        <th>Average Rating</th>
                        <th>Evaluations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($criteria_breakdown as $criterion): ?>
                    <tr>
                        <td><?= $e($criterion['criteria_name']) ?></td>
                        <td><span class="badge bg-secondary"><?= $e($criterion['category'] ?? 'General') ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <strong><?= $n((float) $criterion['avg_rating']) ?></strong>
                                <div class="progress flex-grow-1" style="height:5px;">
                                    <div class="progress-bar" role="progressbar"
                                         style="width:<?= ((float) $criterion['avg_rating'] / 5) * 100 ?>%;background-color:var(--primary);">
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td><?= (int) $criterion['evaluation_count'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (! empty($recent_evaluations)): ?>
    <div class="detail-section">
        <h6 class="text-primary mb-3">
            <i class="bi bi-clock-history me-2"></i>Recent Evaluations
            <small class="text-muted">(Anonymous Feedback)</small>
        </h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Academic Year</th>
                        <th>Grading Period</th>
                        <th>Rating</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_evaluations as $eval):
                        $rating    = (float) $eval['overall_rating'];
                        $ratingBg  = $rating >= 4.5 ? '#28a745'
                                   : ($rating >= 4.0 ? '#5cb85c'
                                   : ($rating >= 3.0 ? '#ffc107'
                                   : ($rating >= 2.0 ? '#fd7e14'
                                   : '#dc3545')));
                    ?>
                    <tr>
                        <td><?= date('M d, Y', strtotime($eval['evaluation_date'])) ?></td>
                        <td><?= $e($eval['academic_year'] ?? 'N/A') ?></td>
                        <td><?= $e($eval['grading_period'] ?? 'N/A') ?></td>
                        <td>
                            <span class="badge" style="background-color:<?= $e($ratingBg) ?>;">
                                <?= $n($rating) ?>
                            </span>
                        </td>
                        <td><?= $e($eval['comments'] ?? 'No comments') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <small class="text-muted">
            <i class="bi bi-shield-lock me-1"></i>
            Student identities are protected &mdash; evaluations are anonymous.
        </small>
    </div>
    <?php endif; ?>

    <?php if (empty($recent_evaluations) && empty($criteria_breakdown) && ($stats['total_evaluations'] ?? 0) == 0): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>
        No evaluation data available for this faculty member for the selected filters.
    </div>
    <?php endif; ?>
</div>
        <?php
        return ob_get_clean();
    }
}
