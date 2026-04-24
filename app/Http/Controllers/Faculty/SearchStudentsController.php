<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchStudentsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        try {
            if (!isset($_SESSION['faculty_id'])) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            $query = trim((string) $request->query('q', ''));
            $scheduleId = (int) $request->query('schedule_id', 0);

            if (mb_strlen($query) < 2) {
                return response()->json(['success' => false, 'students' => []]);
            }

            // Get enrolled student IDs for this schedule.
            $enrolledIds = [];
            if ($scheduleId > 0) {
                $enrolledQuery = $conn->prepare(
                    "SELECT student_id
                     FROM class_enrollments
                     WHERE schedule_id = ? AND status = 'active'"
                );
                $enrolledQuery->bind_param('i', $scheduleId);
                $enrolledQuery->execute();
                $enrolledRes = $enrolledQuery->get_result();

                while ($row = $enrolledRes->fetch_assoc()) {
                    $enrolledIds[] = (int) $row['student_id'];
                }

                $enrolledQuery->close();
            }

            // Search for students.
            $searchTerm = '%' . $query . '%';
            $stmt = $conn->prepare(
                "SELECT
                    s.id,
                    s.student_id,
                    s.first_name,
                    s.last_name,
                    s.middle_name,
                    s.email,
                    s.track_type,
                    s.grade_level,
                    s.section_id,
                    sec.section_name
                 FROM students s
                 LEFT JOIN sections sec ON s.section_id = sec.id
                 WHERE
                    (s.student_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ?)
                    AND s.enrollment_status = 'Enrolled'
                 ORDER BY s.last_name, s.first_name
                 LIMIT 20"
            );
            $stmt->bind_param('ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();

            $students = [];
            while ($row = $result->fetch_assoc()) {
                $studentId = (int) ($row['id'] ?? 0);
                $isEnrolled = in_array($studentId, $enrolledIds, true);
                $hasSection = (int) ($row['section_id'] ?? 0) > 0;

                $students[] = [
                    'id' => $studentId,
                    'student_number' => (string) ($row['student_id'] ?? ''),
                    'first_name' => (string) ($row['first_name'] ?? ''),
                    'last_name' => (string) ($row['last_name'] ?? ''),
                    'middle_name' => (string) ($row['middle_name'] ?? ''),
                    'email' => (string) ($row['email'] ?? ''),
                    'track_type' => (string) ($row['track_type'] ?? ''),
                    'grade_level' => (string) ($row['grade_level'] ?? ''),
                    'section_name' => $row['section_name'] ?? 'Not Assigned',
                    'section_id' => (int) ($row['section_id'] ?? 0),
                    'has_section' => $hasSection,
                    'is_enrolled' => $isEnrolled,
                    'can_enroll' => $hasSection && !$isEnrolled,
                ];
            }

            $stmt->close();

            return response()->json(['success' => true, 'students' => $students]);
        } finally {
            $conn->close();
        }
    }
}

