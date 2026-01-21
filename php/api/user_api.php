<?php
// Ensure all errors are caught and returned as JSON
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't output errors directly

// Function to return errors as JSON
function json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// Start session and set content type
try {
    session_start();
    require_once '../db.php';
    header('Content-Type: application/json');
} catch (Exception $e) {
    json_error('Server configuration error: ' . $e->getMessage(), 500);
}

if (!isset($_SESSION['user_id'])) {
    json_error('Not authenticated', 401);
}

$user_id = $_SESSION['user_id'];
$path = $_SERVER['REQUEST_URI'] ?? '';

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (strpos($path, 'stats') !== false) {
            // Get user stats summary for profile page
            $stats = [];
            
            // Get total workouts
            $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM workouts WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $stats['total_workouts'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get personal records count
            $stmt = $pdo->prepare('
                SELECT COUNT(DISTINCT e.name) as total
                FROM workout_exercises we
                JOIN exercises e ON we.exercise_id = e.id
                JOIN workouts w ON we.workout_id = w.id
                WHERE w.user_id = ? AND we.weight > 0
            ');
            $stmt->execute([$user_id]);
            $stats['total_records'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get programs count
            $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM user_programs WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $stats['total_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get join date
            $stmt = $pdo->prepare('SELECT created_at FROM users WHERE id = ?');
            $stmt->execute([$user_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['join_date'] = $result ? $result['created_at'] : date('Y-m-d');
            
            echo json_encode(['stats' => $stats]);
        } elseif (strpos($path, 'settings') !== false) {
            // Check if settings column exists
            $hasSettingsColumn = false;
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'settings'");
                $hasSettingsColumn = $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                // Column doesn't exist
            }
            
            $result = null;
            if ($hasSettingsColumn) {
                // Get user settings from database
                $stmt = $pdo->prepare('SELECT settings FROM users WHERE id = ?');
                $stmt->execute([$user_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            // Default settings if none exist
            $settings = $result && !empty($result['settings']) ? json_decode($result['settings'], true) : [
                'notifications' => [
                    'workout_reminders' => true,
                    'achievements' => true,
                    'app_updates' => false
                ],
                'appearance' => [
                    'dark_mode' => false,
                    'accent_color' => 'blue'
                ],
                'privacy' => [
                    'profile_visibility' => 'public',
                    'stats_visibility' => 'friends',
                    'activity_tracking' => true
                ],
                'units' => 'metric'
            ];
            
            echo json_encode(['settings' => $settings]);
        } else {
            // Check which columns exist in the users table
            $columns = ['id', 'firstname', 'lastname', 'email'];
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
                if ($stmt->rowCount() > 0) $columns[] = 'avatar';
                
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'bio'");
                if ($stmt->rowCount() > 0) $columns[] = 'bio';
                
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'birthdate'");
                if ($stmt->rowCount() > 0) $columns[] = 'birthdate';
            } catch (PDOException $e) {
                // If error, just use basic columns
            }
            
            // Build the query dynamically based on available columns
            $columnsStr = implode(', ', $columns);
            $stmt = $pdo->prepare("SELECT $columnsStr FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Format birthdate if exists
            if (!empty($user['birthdate'])) {
                try {
                    $date = new DateTime($user['birthdate']);
                    $user['birthdate_formatted'] = $date->format('d F Y');
                } catch (Exception $e) {
                    $user['birthdate_formatted'] = $user['birthdate'];
                }
            }
            
            // Add default values for missing fields
            if (!isset($user['avatar'])) {
                $user['avatar'] = 'https://ui-avatars.com/api/?name=' . urlencode($user['firstname'] ?? 'User') . '&background=random&color=fff';
            }
            if (!isset($user['bio'])) {
                $user['bio'] = 'Passionné de fitness';
            }
            
            echo json_encode(['user' => $user]);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (strpos($path, 'settings') !== false) {
            // Check if settings column exists
            $hasSettingsColumn = false;
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'settings'");
                $hasSettingsColumn = $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                // Column doesn't exist
            }
            
            // Update user settings
            $data = json_decode(file_get_contents('php://input'), true);
            if (isset($data['settings']) && is_array($data['settings'])) {
                if ($hasSettingsColumn) {
                    $settings = json_encode($data['settings']);
                    $stmt = $pdo->prepare('UPDATE users SET settings = ? WHERE id = ?');
                    $stmt->execute([$settings, $user_id]);
                    echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
                } else {
                    // Store settings in session instead if column doesn't exist
                    $_SESSION['user_settings'] = $data['settings'];
                    echo json_encode(['success' => true, 'message' => 'Settings saved to session']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid settings data']);
            }
        } else {
            // Update user profile
            $fields = [];
            $params = [];
            
            if (isset($data['firstname'])) {
                $fields[] = 'firstname = ?';
                $params[] = $data['firstname'];
            }
            
            if (isset($data['lastname'])) {
                $fields[] = 'lastname = ?';
                $params[] = $data['lastname'];
            }
            
            if (isset($data['email'])) {
                $fields[] = 'email = ?';
                $params[] = $data['email'];
            }
            
            // Only include these fields if the columns exist in the database
            $columnsExist = true;
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'bio'");
                $bioExists = $stmt->rowCount() > 0;
                
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'birthdate'");
                $birthdateExists = $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                $columnsExist = false;
            }
            
            if ($columnsExist) {
                if (isset($data['bio']) && $bioExists) {
                    $fields[] = 'bio = ?';
                    $params[] = $data['bio'];
                }
                
                if (isset($data['birthdate']) && $birthdateExists) {
                    // Validate date format (YYYY-MM-DD)
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['birthdate'])) {
                        $fields[] = 'birthdate = ?';
                        $params[] = $data['birthdate'];
                    } else {
                        // Try to convert from display format to database format
                        try {
                            $date = DateTime::createFromFormat('d F Y', $data['birthdate']);
                            if ($date) {
                                $fields[] = 'birthdate = ?';
                                $params[] = $date->format('Y-m-d');
                            }
                        } catch (Exception $e) {
                            // Skip this field if invalid
                        }
                    }
                }
            }
            
            if (!empty($fields)) {
                $params[] = $user_id; // Add user_id for WHERE clause
                $query = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                
                // Update session data if firstname was updated
                if (isset($data['firstname'])) {
                    $_SESSION['firstname'] = $data['firstname'];
                }
                
                echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'No fields to update']);
            }
        }
        break;
        
    case 'PUT':
        if (strpos($path, 'avatar') !== false) {
            // Check if avatar column exists
            $hasAvatarColumn = false;
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
                $hasAvatarColumn = $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                // Column doesn't exist
            }
            
            // Handle avatar upload (simplified version - in production you'd handle file uploads)
            $data = json_decode(file_get_contents('php://input'), true);
            if (isset($data['avatar_url'])) {
                if ($hasAvatarColumn) {
                    $stmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                    $stmt->execute([$data['avatar_url'], $user_id]);
                    echo json_encode(['success' => true, 'message' => 'Avatar updated successfully']);
                } else {
                    // Return success even if column doesn't exist (we'll just use the default avatar)
                    echo json_encode(['success' => true, 'message' => 'Avatar updated (simulated)']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'No avatar URL provided']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
        
    default:
        json_error('Method not allowed', 405);
}
