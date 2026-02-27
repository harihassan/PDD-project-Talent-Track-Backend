<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$pdo) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . ($db_error ?? 'Check config.php')]);
        exit;
    }

    try {
        // Query to get user name, profile picture, and total tests/reps
        $query = "
            SELECT 
                u.id, 
                u.name, 
                u.phone_number,
                u.profile_picture, 
                u.sports_field,
                COUNT(a.id) as total_tests,
                IFNULL(SUM(a.pushup_count + a.squat_count + a.jump_count + a.situp_count), 0) as total_reps,
                IFNULL(AVG(a.accuracy_percentage), 0) as raw_accuracy,
                ROUND(IFNULL(AVG(a.accuracy_percentage), 0)) as avg_accuracy
            FROM users u
            LEFT JOIN analysis_results a ON u.id = a.user_id
            GROUP BY u.id, u.name, u.phone_number, u.profile_picture, u.sports_field
            ORDER BY raw_accuracy DESC, total_reps DESC, total_tests DESC
        ";

        $stmt = $pdo->query($query);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate level for each user based on total_tests
        foreach ($athletes as &$athlete) {
            $totalTests = (int)$athlete['total_tests'];
            $level = 1;
            $remainingTests = $totalTests;
            $requiredForNext = 5; // Level 1 requires 5
            
            while ($remainingTests >= $requiredForNext) {
                $remainingTests -= $requiredForNext;
                $level++;
                $requiredForNext = $level + 5; // Level N requires N + 5
            }
            $athlete['level'] = $level;
            
            // Calculate a consolidated Performance Percentage
            // Accuracy (Skill) contributes 60%, Level (Experience) contributes 40% (4% per level up to 10)
            $skillWeight = (int)$athlete['avg_accuracy'] * 0.6;
            $expWeight = min($level, 10) * 4;
            $athlete['overall_pct'] = round($skillWeight + $expWeight);
        }

        // Sort athletes by overall_pct DESC
        usort($athletes, function($a, $b) {
            if ($b['overall_pct'] == $a['overall_pct']) {
                return $b['total_reps'] <=> $a['total_reps'];
            }
            return $b['overall_pct'] <=> $a['overall_pct'];
        });

        echo json_encode([
            'status' => 'success',
            'data' => $athletes
        ]);

    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
