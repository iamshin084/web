<?php

use Illuminate\Http\Request;

/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  LEARNOVA++ Proficiency Analyzer — Runtime (Upgraded)
 *
 *  Aligned with the Philippine DepEd 4-tier proficiency framework and
 *  EDCOM 2 / Predictive Systems Inc. national benchmark data (2026).
 *
 *  Key change from previous version:
 *   • Replaced 3-tier (Proficient / Developing / Needs Remedial) with the
 *     official DepEd 4-tier scale used in Philippine national assessments.
 *   • Added per-student learning-gap calculation (years behind MPL).
 *   • Added national benchmark reference data for class comparison.
 *   • Upgraded AI recommendation engine with tier-aware, PH-context messaging.
 *   • New return keys: tier_distribution, class_ph_tier, national_benchmarks,
 *     critical_students.
 * ─────────────────────────────────────────────────────────────────────────────
 */

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Philippine DepEd 4-Tier Proficiency Classification
//
//  Thresholds based on DepEd Order No. 8 s. 2015 and the EDCOM 2 / NAT
//  Minimum Proficiency Level (MPL) framework:
//
//   Beginning            0 – 54 %  → Far below MPL, critical intervention
//   Developing          55 – 74 %  → Below MPL, needs targeted support
//   Approaching Proficiency  75 – 84 %  → Near MPL, monitor and scaffold
//   Proficient          85 – 100 % → At / above MPL, mastery demonstrated
// ─────────────────────────────────────────────────────────────────────────────
function learnova_ph_proficiency_tier(float $score): array
{
    if ($score >= 85) {
        return [
            'tier'        => 'Proficient',
            'short'       => 'Proficient',
            'bs_color'    => 'success',
            'hex'         => '#28a745',
            'description' => 'Demonstrates mastery of competencies',
            'urgency'     => 'none',
            'icon'        => 'bi-trophy-fill',
            'css_key'     => 'proficient',
        ];
    } elseif ($score >= 75) {
        return [
            'tier'        => 'Approaching Proficiency',
            'short'       => 'Approaching',
            'bs_color'    => 'info',
            'hex'         => '#17a2b8',
            'description' => 'Near minimum proficiency level',
            'urgency'     => 'low',
            'icon'        => 'bi-arrow-up-circle-fill',
            'css_key'     => 'approaching',
        ];
    } elseif ($score >= 55) {
        return [
            'tier'        => 'Developing',
            'short'       => 'Developing',
            'bs_color'    => 'warning',
            'hex'         => '#ffc107',
            'description' => 'Below minimum proficiency — needs support',
            'urgency'     => 'medium',
            'icon'        => 'bi-exclamation-circle-fill',
            'css_key'     => 'developing',
        ];
    } else {
        return [
            'tier'        => 'Beginning',
            'short'       => 'Beginning',
            'bs_color'    => 'danger',
            'hex'         => '#dc3545',
            'description' => 'Far below minimum proficiency — critical intervention needed',
            'urgency'     => 'critical',
            'icon'        => 'bi-x-circle-fill',
            'css_key'     => 'beginning',
        ];
    }
}

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Philippine National Benchmark Reference Data
//  Source: EDCOM 2 / Predictive Systems Inc. (PSI), January 2026
// ─────────────────────────────────────────────────────────────────────────────
function learnova_ph_national_benchmarks(): array
{
    return [
        'grade_12_proficient_pct'  => 0.47,   // % of Grade 12 reaching proficiency
        'grade_11_proficient_pct'  => 2.1,    // estimated
        'grade_3_proficient_pct'   => 30.52,  // start of the decline curve
        'learning_gap_years'       => 5.5,    // avg years behind by age 15
        'gida_grade_12_pct'        => 0.13,   // GIDA / Last Mile Schools
        'mpl_threshold'            => 75.0,   // Minimum Proficiency Level %
        'source'                   => 'EDCOM 2 / Predictive Systems, Inc. 2026',
        'context_note'             => 'Only 0.47% of Grade 12 Filipino public SHS students reach proficiency in national assessments. Early identification and intervention is critical.',
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
//  MAIN RUNTIME
// ─────────────────────────────────────────────────────────────────────────────
function learnova_proficiency_run(Request $request, mysqli $conn): array
{
    $faculty_id = $_SESSION['faculty_id'] ?? null;
    if (!$faculty_id) {
        return ['redirect' => route('login')];
    }
    $faculty_id = (int) $faculty_id;

    require_once app_path('Support/faculty_schedule_helpers.php');

    // ── Resolve faculty DB record ────────────────────────────────────────────
    $fq = $conn->prepare("SELECT id, name FROM users WHERE user_id = ? AND account_type = 2");
    $fq->bind_param("i", $faculty_id);
    $fq->execute();
    $faculty_data = $fq->get_result()->fetch_assoc();
    $fq->close();

    if (!$faculty_data) {
        return ['redirect' => route('login')];
    }

    $faculty_db_id = (int) $faculty_data['id'];

    learnova_sync_schedule_assignments($conn, $faculty_id, $faculty_db_id, learnova_active_ay_id($conn));

    // ── Resolve selected class ────────────────────────────────────────────────
    $schedule_id = (int) ($request->get('schedule_id', 0));

    if ($schedule_id == 0) {
        $fst = $conn->prepare("SELECT id FROM schedules WHERE faculty_id = ? ORDER BY id LIMIT 1");
        $fst->bind_param("i", $faculty_db_id);
        $fst->execute();
        $first = $fst->get_result()->fetch_assoc();
        $fst->close();
        if ($first) {
            $schedule_id = (int) $first['id'];
        }
    }

    // ── Classes dropdown ──────────────────────────────────────────────────────
    $classes_query = $conn->prepare(
        "SELECT s.id, s.course_code, s.course_name, s.section
         FROM schedules s WHERE s.faculty_id = ? ORDER BY s.course_code"
    );
    $classes_query->bind_param("i", $faculty_db_id);
    $classes_query->execute();
    $classes_list = $classes_query->get_result()->fetch_all(MYSQLI_ASSOC);
    $classes_query->close();

    // ── Initialise output variables ───────────────────────────────────────────
    $class_info          = null;
    $students            = [];
    $student_proficiency = [];
    $skill_gaps          = [];
    $class_lots_avg      = 0.0;
    $class_hots_avg      = 0.0;
    $class_overall_avg   = 0.0;
    $student_count       = 0;
    $recommendations     = [];
    $critical_students   = 0;
    $class_ph_tier       = null;
    $national_benchmarks = learnova_ph_national_benchmarks();

    // 4-tier distribution counters
    $tier_distribution = [
        'Beginning'               => 0,
        'Developing'              => 0,
        'Approaching Proficiency' => 0,
        'Proficient'              => 0,
    ];

    // ── Main data fetch ───────────────────────────────────────────────────────
    if ($schedule_id > 0) {

        // Class info
        $cq = $conn->prepare(
            "SELECT s.*, u.name AS faculty_name
             FROM schedules s
             JOIN users u ON s.faculty_id = u.id
             WHERE s.id = ? AND s.faculty_id = ?"
        );
        $cq->bind_param("ii", $schedule_id, $faculty_db_id);
        $cq->execute();
        $class_info = $cq->get_result()->fetch_assoc();
        $cq->close();

        if ($class_info) {

            // ── Enrolled students ─────────────────────────────────────────────
            $sq = $conn->prepare(
                "SELECT DISTINCT
                     st.id,
                     TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name,''), st.last_name)) AS name,
                     st.email, st.last_name, st.first_name
                 FROM class_enrollments e
                 JOIN students st ON e.student_id = st.id
                 WHERE e.schedule_id = ? AND e.status = 'active'
                 ORDER BY st.last_name, st.first_name"
            );
            $sq->bind_param("i", $schedule_id);
            $sq->execute();
            $students = $sq->get_result()->fetch_all(MYSQLI_ASSOC);
            $sq->close();

            $subject_name = $class_info['course_name'];

            // ── Per-student proficiency + tier classification ──────────────────
            foreach ($students as $student) {

                $lq = $conn->prepare(
                    "SELECT proficiency_score, total_attempts, correct_attempts
                     FROM student_proficiency
                     WHERE student_id = ? AND subject = ? AND cognitive_level = 'LOTS'"
                );
                $lq->bind_param("is", $student['id'], $subject_name);
                $lq->execute();
                $lots_data = $lq->get_result()->fetch_assoc();
                $lq->close();

                $hq = $conn->prepare(
                    "SELECT proficiency_score, total_attempts, correct_attempts
                     FROM student_proficiency
                     WHERE student_id = ? AND subject = ? AND cognitive_level = 'HOTS'"
                );
                $hq->bind_param("is", $student['id'], $subject_name);
                $hq->execute();
                $hots_data = $hq->get_result()->fetch_assoc();
                $hq->close();

                $lots    = $lots_data ?: ['proficiency_score' => 0, 'total_attempts' => 0, 'correct_attempts' => 0];
                $hots    = $hots_data ?: ['proficiency_score' => 0, 'total_attempts' => 0, 'correct_attempts' => 0];
                $overall = ((float)$lots['proficiency_score'] + (float)$hots['proficiency_score']) / 2;

                // ── Philippine 4-tier classification ──────────────────────────
                $ph_tier   = learnova_ph_proficiency_tier($overall);
                $lots_tier = learnova_ph_proficiency_tier((float) $lots['proficiency_score']);
                $hots_tier = learnova_ph_proficiency_tier((float) $hots['proficiency_score']);

                // Learning gap: points below the 75% Minimum Proficiency Level
                $learning_gap = max(0.0, $national_benchmarks['mpl_threshold'] - $overall);

                // Approx. learning gap in years using EDCOM 2 ratio:
                // 5.5 years gap corresponds to ~75% below MPL at age 15.
                $gap_years = $overall > 0
                    ? round(($learning_gap / $national_benchmarks['mpl_threshold']) * $national_benchmarks['learning_gap_years'], 1)
                    : $national_benchmarks['learning_gap_years'];

                // Update counters
                $tier_distribution[$ph_tier['tier']]++;
                if ($ph_tier['urgency'] === 'critical') {
                    $critical_students++;
                }

                $student_proficiency[$student['id']] = [
                    'name'         => $student['name'],
                    'email'        => $student['email'],
                    'lots'         => $lots,
                    'hots'         => $hots,
                    'overall'      => $overall,
                    'ph_tier'      => $ph_tier,
                    'lots_tier'    => $lots_tier,
                    'hots_tier'    => $hots_tier,
                    'learning_gap' => round($learning_gap, 1),
                    'gap_years'    => $gap_years,
                ];
            }

            // ── Class averages ────────────────────────────────────────────────
            $student_count = count($students);
            if ($student_count > 0) {
                $tl = $th = $to = 0.0;
                foreach ($student_proficiency as $sp) {
                    $tl += (float) $sp['lots']['proficiency_score'];
                    $th += (float) $sp['hots']['proficiency_score'];
                    $to += (float) $sp['overall'];
                }
                $class_lots_avg    = $tl / $student_count;
                $class_hots_avg    = $th / $student_count;
                $class_overall_avg = $to / $student_count;
            }

            $class_ph_tier = learnova_ph_proficiency_tier($class_overall_avg);

            // % of this class that is Proficient (for vs. national comparison)
            $class_proficient_pct = $student_count > 0
                ? round($tier_distribution['Proficient'] / $student_count * 100, 1)
                : 0.0;

            // ── Skill gaps from recent quiz attempts ──────────────────────────
            $gq = $conn->prepare(
                "SELECT qa.quiz_id, q.questions, qa.answers, qa.student_id,
                        TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name,''), st.last_name)) AS student_name
                 FROM quiz_attempts qa
                 JOIN quizzes q  ON qa.quiz_id   = q.id
                 JOIN students st ON qa.student_id = st.id
                 WHERE q.schedule_id = ? AND qa.submitted_at IS NOT NULL
                 ORDER BY qa.submitted_at DESC
                 LIMIT 50"
            );
            if ($gq) {
                $gq->bind_param("i", $schedule_id);
                $gq->execute();
                $attempts = $gq->get_result()->fetch_all(MYSQLI_ASSOC);
                $gq->close();

                $question_difficulty = [];
                foreach ($attempts as $attempt) {
                    $questions = json_decode($attempt['questions'], true);
                    $answers   = json_decode($attempt['answers'], true);
                    if ($questions && $answers) {
                        foreach ($questions as $idx => $question) {
                            $student_answer = $answers[$idx] ?? '';
                            if ($student_answer != ($question['correct_answer'] ?? '')) {
                                $key = md5($question['text'] ?? '');
                                if (!isset($question_difficulty[$key])) {
                                    $question_difficulty[$key] = [
                                        'text'            => $question['text'] ?? '',
                                        'type'            => $question['type'] ?? 'multiple_choice',
                                        'cognitive_level' => $question['cognitive_level'] ?? 'LOTS',
                                        'wrong_count'     => 0,
                                        'students'        => [],
                                    ];
                                }
                                $question_difficulty[$key]['wrong_count']++;
                                $question_difficulty[$key]['students'][] = $attempt['student_name'];
                            }
                        }
                    }
                }
                usort($question_difficulty, fn($a, $b) => $b['wrong_count'] - $a['wrong_count']);
                $skill_gaps = $question_difficulty;
            }

            // ── Philippine-context AI Recommendations ─────────────────────────

            // 1. Critical tier alert — Beginning students
            if ($critical_students > 0) {
                $recommendations[] = [
                    'type'     => 'critical',
                    'priority' => 'critical',
                    'icon'     => 'bi-exclamation-octagon-fill',
                    'message'  => $critical_students . ' student(s) are at the BEGINNING tier — far below the national Minimum Proficiency Level (MPL) of 75%.',
                    'action'   => 'Immediate intensive intervention is required. Generate personalised remedial assessments for these students. Context: Nationally, only ' . $national_benchmarks['grade_12_proficient_pct'] . '% of Grade 12 Filipino students reach proficiency — early action here is critical to reversing that trajectory.',
                ];
            }

            // 2. Class-level LOTS recommendation
            if ($class_lots_avg < 55) {
                $recommendations[] = [
                    'type'     => 'class',
                    'priority' => 'critical',
                    'icon'     => 'bi-journal-x',
                    'message'  => 'Class average falls in the BEGINNING tier for foundational skills (LOTS) — ' . round($class_lots_avg, 1) . '%.',
                    'action'   => 'This mirrors the national pattern: reading and recall gaps in lower grades cascade into near-zero proficiency by Grade 12. Prioritise intensive review of Remembering, Understanding, and Applying competencies immediately.',
                ];
            } elseif ($class_lots_avg < 75) {
                $recommendations[] = [
                    'type'     => 'class',
                    'priority' => 'high',
                    'icon'     => 'bi-book-half',
                    'message'  => 'Class LOTS average is in the DEVELOPING tier (' . round($class_lots_avg, 1) . '%) — below the 75% MPL.',
                    'action'   => 'Generate remedial lessons focused on recall, comprehension, and basic application. Students in this range are at risk of further regression in HOTS without foundational reinforcement.',
                ];
            }

            // 3. Class-level HOTS recommendation
            if ($class_hots_avg < 55) {
                $recommendations[] = [
                    'type'     => 'class',
                    'priority' => 'critical',
                    'icon'     => 'bi-lightbulb-off',
                    'message'  => 'Class HOTS average is at BEGINNING level (' . round($class_hots_avg, 1) . '%) — critical gap in higher-order thinking.',
                    'action'   => 'HOTS deficits are the primary driver of the Philippine SHS proficiency collapse from Grade 3 to Grade 12. Begin with scaffolded analysis tasks, then progress to evaluation and creation exercises.',
                ];
            } elseif ($class_hots_avg < 75) {
                $recommendations[] = [
                    'type'     => 'class',
                    'priority' => 'high',
                    'icon'     => 'bi-stars',
                    'message'  => 'Class is in the DEVELOPING tier for HOTS (' . round($class_hots_avg, 1) . '%) — students need support moving from recall to analysis.',
                    'action'   => 'Introduce Socratic questioning, case studies, and project-based tasks targeting Bloom\'s Analyze, Evaluate, and Create levels.',
                ];
            }

            // 4. Individual student intervention list (Beginning + Developing)
            $low_performers = [];
            foreach ($student_proficiency as $sid => $data) {
                if (in_array($data['ph_tier']['urgency'], ['critical', 'medium'])) {
                    $rec_text = ((float)$data['lots']['proficiency_score'] <= (float)$data['hots']['proficiency_score'])
                        ? 'Prioritise building foundational LOTS competencies first'
                        : 'Strengthen HOTS — basic recall is present but application is weak';

                    if ($data['ph_tier']['tier'] === 'Beginning') {
                        $rec_text .= '. CRITICAL: Estimated ' . $data['gap_years'] . '-year learning gap — immediate intervention needed.';
                    }

                    $low_performers[] = [
                        'name'           => $data['name'],
                        'lots'           => $data['lots']['proficiency_score'],
                        'hots'           => $data['hots']['proficiency_score'],
                        'tier'           => $data['ph_tier']['tier'],
                        'learning_gap'   => $data['learning_gap'],
                        'gap_years'      => $data['gap_years'],
                        'recommendation' => $rec_text,
                    ];
                }
            }
            if (!empty($low_performers)) {
                $recommendations[] = [
                    'type'     => 'individual',
                    'priority' => 'high',
                    'icon'     => 'bi-person-x-fill',
                    'message'  => count($low_performers) . ' student(s) are in the Developing or Beginning tier and need targeted intervention.',
                    'action'   => 'Generate personalised remedial assessments below. Students in the Beginning tier have an estimated ' . ($low_performers[0]['gap_years'] ?? '5+') . '-year learning gap from the Minimum Proficiency Level.',
                    'students' => $low_performers,
                ];
            }

            // 5. Skill gaps
            if (!empty($skill_gaps)) {
                $recommendations[] = [
                    'type'    => 'skill_gaps',
                    'priority' => 'medium',
                    'icon'    => 'bi-puzzle-fill',
                    'message' => 'Identified specific skill gaps from quiz data — these are the exact topics driving the proficiency decline.',
                    'action'  => 'Create targeted micro-lessons for these topics. HOTS skill gaps are especially critical as they are the primary determinant of national proficiency standing.',
                    'gaps'    => array_slice($skill_gaps, 0, 5),
                ];
            }

            // 6. Positive reinforcement — class outperforming national average
            if ($class_proficient_pct > $national_benchmarks['grade_12_proficient_pct']) {
                $recommendations[] = [
                    'type'     => 'positive',
                    'priority' => 'info',
                    'icon'     => 'bi-award-fill',
                    'message'  => 'This class has ' . $class_proficient_pct . '% Proficient students — above the ' . $national_benchmarks['grade_12_proficient_pct'] . '% national average.',
                    'action'   => 'Continue current instructional strategies. Consider deploying Proficient students as peer mentors. Challenge them with enrichment tasks at the Creating and Evaluating levels.',
                ];
            }

        } // end if ($class_info)
    } // end if ($schedule_id > 0)

    // ── Flash messages ────────────────────────────────────────────────────────
    $success_msg = session()->pull('success_message', '');
    $error_msg   = session()->pull('error_message', '');

    // ── Handle POST actions (generate remedial / post-assessment) ─────────────
    if ($request->isMethod('POST')) {
        $student_id      = (int) $request->input('student_id');
        $cognitive_focus = $request->input('cognitive_focus', 'LOTS');
        $action          = $request->input('generate_remedial')
            ? 'generate_remedial'
            : ($request->input('generate_post_assessment') ? 'generate_post_assessment' : '');

        if ($action && $student_id > 0 && $schedule_id > 0) {
            $difficulty_filter = $action === 'generate_post_assessment'
                ? "AND difficulty IN ('medium', 'hard')"
                : '';
            $limit = $action === 'generate_post_assessment' ? 15 : 10;

            $qbank = $conn->prepare(
                "SELECT * FROM test_bank
                 WHERE faculty_id = ? AND cognitive_level = ? $difficulty_filter
                 ORDER BY RAND() LIMIT $limit"
            );
            if ($qbank) {
                $qbank->bind_param("is", $faculty_db_id, $cognitive_focus);
                $qbank->execute();
                $remedial_questions = $qbank->get_result()->fetch_all(MYSQLI_ASSOC);
                $qbank->close();

                if (!empty($remedial_questions)) {
                    $type_val       = $action === 'generate_post_assessment' ? 'post_assessment' : 'remedial';
                    $label          = $type_val === 'post_assessment' ? 'Post-Assessment' : 'Remedial Assessment';
                    $title          = $label . ' - ' . ($class_info['course_name'] ?? '') . ' (' . ucfirst($cognitive_focus) . ')';
                    $questions_json = json_encode($remedial_questions);
                    $due_date       = date('Y-m-d H:i:s', strtotime($action === 'generate_post_assessment' ? '+14 days' : '+7 days'));

                    $ins = $conn->prepare(
                        "INSERT INTO remedial_assessments
                             (student_id, schedule_id, title, assessment_type, cognitive_focus, questions, due_date)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    if ($ins) {
                        $ins->bind_param("iisssss", $student_id, $schedule_id, $title, $type_val, $cognitive_focus, $questions_json, $due_date);
                        if ($ins->execute()) {
                            session()->flash('success_message', ucfirst(str_replace('_', ' ', $type_val)) . ' generated for student!');
                        } else {
                            session()->flash('error_message', 'Error: ' . $conn->error);
                        }
                        $ins->close();
                    }
                } else {
                    session()->flash('error_message', 'No questions found in test bank for ' . $cognitive_focus . '. Please add some questions first.');
                }
            }
            return ['redirect' => route('faculty.proficiency-analyzer', ['schedule_id' => $schedule_id])];
        }
    }

    // ── Student weakness groups (for Group Remediation panel) ────────────────
    //
    //  Cluster students by: DepEd tier + cognitive focus (LOTS / HOTS / BOTH)
    //
    //  Focus rule:
    //   • LOTS  — lots_score is the lower of the two AND lots_score < 75
    //   • HOTS  — hots_score is the lower of the two AND hots_score < 75
    //   • BOTH  — both scores < 75  (or both are equally low)
    //   • (Proficient students in BOTH are skipped — no remediation needed)
    //
    //  Group key  : "{tier}|{focus}"   e.g. "Beginning|LOTS"
    //  Group label: "Beginning — LOTS focus"
    // ─────────────────────────────────────────────────────────────────────────
    $student_groups = [];

    foreach ($student_proficiency as $sid => $data) {
        $tier  = $data['ph_tier']['tier'];
        $lots  = (float) $data['lots']['proficiency_score'];
        $hots  = (float) $data['hots']['proficiency_score'];

        // Skip fully proficient students (no remediation needed)
        if ($tier === 'Proficient') {
            continue;
        }

        // Determine focus
        if ($lots < 75 && $hots < 75) {
            // Both below MPL — compare to decide dominant weakness
            if (abs($lots - $hots) <= 5) {
                $focus = 'BOTH';                  // roughly equal
            } elseif ($lots < $hots) {
                $focus = 'LOTS';
            } else {
                $focus = 'HOTS';
            }
        } elseif ($lots < 75) {
            $focus = 'LOTS';
        } elseif ($hots < 75) {
            $focus = 'HOTS';
        } else {
            continue; // both at/above MPL — proficient enough, skip
        }

        $group_key = "{$tier}|{$focus}";

        if (!isset($student_groups[$group_key])) {
            // Tier CSS key for styling
            $tier_css = match ($tier) {
                'Beginning'               => 'beginning',
                'Developing'              => 'developing',
                'Approaching Proficiency' => 'approaching',
                default                   => 'proficient',
            };
            $focus_label = match ($focus) {
                'LOTS' => 'LOTS focus (recall & comprehension)',
                'HOTS' => 'HOTS focus (application & analysis)',
                default => 'LOTS + HOTS (both areas)',
            };
            $student_groups[$group_key] = [
                'group_key'     => $group_key,
                'tier'          => $tier,
                'tier_css'      => $tier_css,
                'focus'         => $focus,
                'focus_label'   => $focus_label,
                'group_label'   => "{$tier} — {$focus_label}",
                'students'      => [],
                'avg_lots'      => 0.0,
                'avg_hots'      => 0.0,
            ];
        }

        $student_groups[$group_key]['students'][] = [
            'id'       => $sid,
            'name'     => $data['name'],
            'lots'     => $lots,
            'hots'     => $hots,
            'overall'  => $data['overall'],
            'tier'     => $tier,
            'tier_css' => $student_groups[$group_key]['tier_css'],
            'gap'      => $data['learning_gap'],
        ];
    }

    // Compute group averages
    foreach ($student_groups as &$grp) {
        $n = count($grp['students']);
        if ($n > 0) {
            $sl = $sh = 0.0;
            foreach ($grp['students'] as $s) {
                $sl += $s['lots'];
                $sh += $s['hots'];
            }
            $grp['avg_lots'] = round($sl / $n, 1);
            $grp['avg_hots'] = round($sh / $n, 1);
        }
    }
    unset($grp);

    // Sort: Beginning first, then Developing, then Approaching
    $tier_order = ['Beginning' => 0, 'Developing' => 1, 'Approaching Proficiency' => 2];
    uasort($student_groups, function ($a, $b) use ($tier_order) {
        $ta = $tier_order[$a['tier']] ?? 9;
        $tb = $tier_order[$b['tier']] ?? 9;
        return $ta <=> $tb;
    });

    return compact(
        'classes_list',
        'schedule_id',
        'class_info',
        'student_proficiency',
        'skill_gaps',
        'class_lots_avg',
        'class_hots_avg',
        'class_overall_avg',
        'student_count',
        'recommendations',
        'success_msg',
        'error_msg',
        // ── v2 keys — PH Proficiency Framework ──
        'tier_distribution',
        'class_ph_tier',
        'national_benchmarks',
        'critical_students',
        // ── v3 key — Group Remediation ──
        'student_groups'
    );
}