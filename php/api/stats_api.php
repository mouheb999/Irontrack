<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get workout statistics
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stats = [];
    
    // Get date range parameters
    $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    $range = $_GET['range'] ?? 'week';
    
    // Validate dates
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
        $start_date = date('Y-m-d', strtotime('-7 days'));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
        $end_date = date('Y-m-d');
    }
    
    // 1. Total workouts completed within date range
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM workouts WHERE user_id = ? AND workout_date BETWEEN ? AND ?');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $stats['total_workouts'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // 2. Total workout time (estimated 45 minutes per workout)
    $stats['total_time'] = $stats['total_workouts'] * 45; // in minutes
    
    // 3. Total calories burned (estimated 300 calories per workout)
    $stats['total_calories'] = $stats['total_workouts'] * 300;
    
    // Add date range info to response
    $stats['date_range'] = [
        'start_date' => $start_date,
        'end_date' => $end_date,
        'range' => $range
    ];
    
    // 4. Personal records (max weight for each exercise) within date range
    $stmt = $pdo->prepare('
        SELECT e.name, MAX(we.weight) as max_weight
        FROM workout_exercises we
        JOIN exercises e ON we.exercise_id = e.id
        JOIN workouts w ON we.workout_id = w.id
        WHERE w.user_id = ? AND we.weight > 0 AND w.workout_date BETWEEN ? AND ?
        GROUP BY e.name
        ORDER BY max_weight DESC
        LIMIT 5
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $stats['personal_records'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. Workout volume by day of week within date range
    $stmt = $pdo->prepare('
        SELECT 
            DAYOFWEEK(w.workout_date) as day_of_week,
            SUM(we.sets * we.reps * IFNULL(we.weight, 0)) as volume
        FROM workouts w
        JOIN workout_exercises we ON w.id = we.workout_id
        WHERE w.user_id = ? AND w.workout_date BETWEEN ? AND ?
        GROUP BY DAYOFWEEK(w.workout_date)
        ORDER BY day_of_week
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $volumeByDay = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to array with 7 days (1=Sunday, 7=Saturday in MySQL)
    $dayVolumes = [0, 0, 0, 0, 0, 0, 0];
    foreach ($volumeByDay as $day) {
        $dayVolumes[$day['day_of_week'] - 1] = (int)$day['volume'];
    }
    $stats['volume_by_day'] = $dayVolumes;
    
    // 6. Strength progress over time based on date range
    $group_by = '';
    $date_format = '';
    
    // Adjust grouping based on range
    switch($range) {
        case 'day':
            $group_by = 'DATE_FORMAT(w.workout_date, "%Y-%m-%d-%H")';
            $date_format = '%H:00'; // Hours
            break;
        case 'week':
            $group_by = 'DATE_FORMAT(w.workout_date, "%Y-%m-%d")';
            $date_format = '%d/%m'; // Day/Month
            break;
        case 'month':
            $group_by = 'DATE_FORMAT(w.workout_date, "%Y-%m-%d")';
            $date_format = '%d'; // Day of month
            break;
        case 'year':
            $group_by = 'DATE_FORMAT(w.workout_date, "%Y-%m")';
            $date_format = '%b'; // Month name abbreviated
            break;
        default:
            $group_by = 'DATE_FORMAT(w.workout_date, "%Y-%m-%d")';
            $date_format = '%d/%m';
    }
    
    $stmt = $pdo->prepare(
        "SELECT 
            DATE_FORMAT(w.workout_date, '$date_format') as label,
            MAX(we.weight) as max_weight,
            w.workout_date as full_date
        FROM workouts w
        JOIN workout_exercises we ON w.id = we.workout_id
        WHERE 
            w.user_id = ? AND 
            w.workout_date BETWEEN ? AND ?
        GROUP BY $group_by
        ORDER BY w.workout_date"
    );
    $stmt->execute([$user_id, $start_date, $end_date]);
    $strengthData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format for chart
    $labels = [];
    $weights = [];
    foreach ($strengthData as $data) {
        $labels[] = $data['label'];
        $weights[] = (float)$data['max_weight'];
    }
    
    $stats['strength_progress'] = [
        'labels' => $labels,
        'data' => $weights
    ];
    
    // 7. Exercise distribution by muscle group within date range
    $stmt = $pdo->prepare('
        SELECT 
            e.muscle_group,
            COUNT(*) as count
        FROM workout_exercises we
        JOIN exercises e ON we.exercise_id = e.id
        JOIN workouts w ON we.workout_id = w.id
        WHERE w.user_id = ? AND w.workout_date BETWEEN ? AND ?
        GROUP BY e.muscle_group
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $stats['muscle_groups'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['stats' => $stats]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
