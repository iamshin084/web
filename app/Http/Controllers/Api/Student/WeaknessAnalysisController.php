<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WeaknessAnalysisController extends Controller
{
    public function index(): JsonResponse
    {
        $weaknesses = [
            ['subject' => 'Mathematics', 'topic' => 'Calculus - Derivatives', 'score' => 65],
            ['subject' => 'Science', 'topic' => 'Physics - Mechanics', 'score' => 68],
            ['subject' => 'CS 102', 'topic' => 'Tree Data Structures', 'score' => 70],
        ];

        $studyPlan = 'Focus on practicing derivative problems for 30 minutes daily. Review tree traversal algorithms and complete at least 5 coding exercises on binary trees this week.';

        $recommendations = [
            'Watch video tutorials on derivative rules',
            'Practice LeetCode tree problems (easy to medium)',
            'Join study group for Physics on weekends',
            'Complete additional coding challenges on HackerRank',
            'Review class notes and create summary sheets',
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'weaknesses' => $weaknesses,
                'study_plan' => $studyPlan,
                'recommendations' => $recommendations,
            ],
        ]);
    }
}
