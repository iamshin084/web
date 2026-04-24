<?php
require_once '../../config/database.php';

function getBearerToken() {
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        return str_replace('Bearer ', '', $headers['Authorization']);
    }
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
    }
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return null;
}

$token = getBearerToken();

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Mock data for weakness analysis
$weaknesses = [
    ['subject' => 'Mathematics', 'topic' => 'Calculus - Derivatives', 'score' => 65],
    ['subject' => 'Science', 'topic' => 'Physics - Mechanics', 'score' => 68],
    ['subject' => 'CS 102', 'topic' => 'Tree Data Structures', 'score' => 70]
];

$study_plan = "Focus on practicing derivative problems for 30 minutes daily. Review tree traversal algorithms and complete at least 5 coding exercises on binary trees this week.";

$recommendations = [
    "Watch video tutorials on derivative rules",
    "Practice LeetCode tree problems (easy to medium)",
    "Join study group for Physics on weekends",
    "Complete additional coding challenges on HackerRank",
    "Review class notes and create summary sheets"
];

echo json_encode([
    'success' => true,
    'data' => [
        'weaknesses'      => $weaknesses,
        'study_plan'      => $study_plan,
        'recommendations' => $recommendations
    ]
]);
?>