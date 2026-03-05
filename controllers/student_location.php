<?php
include '../models/functions.php';
include 'mailer.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Helper function: Get the latest location record for a student
function getLatestStudentLocation($student_id)
{
    global $conn;

    $query = "SELECT * FROM student_location WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        error_log("getLatestStudentLocation prepare failed: " . mysqli_error($conn));
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $record = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $record;
}

// Helper function: Count the number of location records for a student
function countStudentLocationRecords($student_id)
{
    global $conn;

    $query = "SELECT COUNT(*) as total FROM student_location WHERE student_id = ?";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        error_log("countStudentLocationRecords prepare failed: " . mysqli_error($conn));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return (int)$row['total'];
}

// Helper function: Delete the oldest location record for a student
function deleteOldestStudentLocation($student_id)
{
    global $conn;

    // First, get the ID of the oldest record
    $query = "SELECT id FROM student_location WHERE student_id = ? ORDER BY created_at ASC, id ASC LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        error_log("deleteOldestStudentLocation select prepare failed: " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$row) {
        return false;
    }

    // Now delete that record
    $deleteQuery = "DELETE FROM student_location WHERE id = ? LIMIT 1";
    $deleteStmt = mysqli_prepare($conn, $deleteQuery);

    if (!$deleteStmt) {
        error_log("deleteOldestStudentLocation delete prepare failed: " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($deleteStmt, "i", $row['id']);
    $result = mysqli_stmt_execute($deleteStmt);
    mysqli_stmt_close($deleteStmt);

    return $result;
}

// Function to calculate distance between two points using Haversine formula
function calculateDistance($lat1, $lng1, $lat2, $lng2)
{
    $earthRadius = 6371000; // Earth's radius in meters

    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
        sin($dLng / 2) * sin($dLng / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    $distance = $earthRadius * $c; // Distance in meters

    return $distance;
}

// Function to check if a point is inside a polygon
function pointInPolygon($point, $polygon)
{
    $x = $point['lat'];
    $y = $point['lng'];
    $inside = false;

    for ($i = 0, $j = count($polygon) - 1; $i < count($polygon); $j = $i++) {
        $xi = $polygon[$i]['lat'];
        $yi = $polygon[$i]['lng'];
        $xj = $polygon[$j]['lat'];
        $yj = $polygon[$j]['lng'];

        // Check if the point is exactly on a vertex
        if (($xi == $x && $yi == $y) || ($xj == $x && $yj == $y)) {
            return true;
        }

        // Check if the point is on a horizontal boundary
        if (($yi > $y) != ($yj > $y)) {
            // Calculate the intersection point
            $intersect = ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;

            // Check if point is on the segment
            if ($intersect == $x) {
                return true;
            }

            // Check if point is to the left of the intersection
            if ($intersect > $x) {
                $inside = !$inside;
            }
        }
    }

    return $inside;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $user_id = $_POST['user_id'];
    $lat = floatval($_POST['lat']);
    $lng = floatval($_POST['lng']);
    $accuracy = $_POST['accuracy'];

    // Define school polygon coordinates
    $schoolPolygon = [

        ['lat' => 15.622743, 'lng' => 121.148123],
        ['lat' => 15.623294, 'lng' => 121.150273],
        ['lat' => 15.625066, 'lng' => 121.149663],
        ['lat' => 15.625833, 'lng' => 121.149315],
        ['lat' => 15.625458, 'lng' => 121.148722],
        ['lat' => 15.625278, 'lng' => 121.148353],
        ['lat' => 15.625481, 'lng' => 121.148015],
        ['lat' => 15.625239, 'lng' => 121.147320]

    ];

    // Create the point to check
    $studentPoint = ['lat' => $lat, 'lng' => $lng];

    // Check if student is in school
    $is_in_school = pointInPolygon($studentPoint, $schoolPolygon);

    // Get the most recent location record for this student
    $lastLocation = getLatestStudentLocation($user_id);

    $shouldCreateNewRecord = false;
    $distance = 0;

    if ($lastLocation) {
        // Calculate distance from last position
        $distance = calculateDistance(
            $lastLocation['latitude'],
            $lastLocation['longitude'],
            $lat,
            $lng
        );

        // If moved more than 100 meters, create new record
        if ($distance >= 100) {
            $shouldCreateNewRecord = true;
        }
    } else {
        // No previous record, create first one
        $shouldCreateNewRecord = true;
    }

    // Prepare data for insert/update
    $data = array(
        'student_id' => $user_id,
        'latitude' => $lat,
        'longitude' => $lng,
        'accuracy' => $accuracy,
        'is_in_school' => $is_in_school ? 1 : 0
    );

    if (!empty($_POST['battery']) || $_POST['battery'] != 'null' || $_POST['battery'] != null || $_POST['battery'] != '' || $_POST['battery'] == '0') {
        $data['battery'] = $_POST['battery'];
    }

    // Get student info for email notification
    $student = getRecord('students', 'id = ' . $user_id);

    // Email parents when student leaves school
    // Check if student just left school (was in school in last location, now out of school)
    if ($is_in_school == false && $lastLocation && $lastLocation['is_in_school'] == 1 && $student['is_online'] == 1) {
        $parent_student = getRecord('parent_student', 'student_id = ' . $user_id);
        if ($parent_student) {
            $parent = getRecord('parents', 'id = ' . $parent_student['parent_id']);
            $parent_email = $parent['email'];
            $name = $parent['first_name'] . ' ' . $parent['last_name'];
            $message = 'Good day ' . $name . ',<br>Your child ' . $first_name . ' ' . $last_name . ' is not in school at the moment.<br>Thank you,<br>Admin';
            $alt_message = 'Your child ' . $first_name . ' ' . $last_name . ' is not in school';
            $subject = 'Child Left School - ' . date('Y-m-d H:i:s');
            $email_result = send_email($parent_email, $name, $message, $alt_message, $subject);

            // Log the email attempt
            $log_data = [
                'student_id' => $user_id,
                'parent_id' => $parent_student['parent_id'],
                'email' => $parent_email,
                'subject' => $subject,
                'message' => $message,
                'sent_at' => date('Y-m-d H:i:s'),
                'status' => $email_result ? 'sent' : 'failed'
            ];
            insertRecord('email_logs', $log_data);
        }
    }

    if ($shouldCreateNewRecord) {
        // Check how many records exist for this student
        $recordCount = countStudentLocationRecords($user_id);

        // If we have 10 or more records, delete the oldest one
        if ($recordCount >= 10) {
            deleteOldestStudentLocation($user_id);
        }

        // Insert new location record
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $result = insertRecord('student_location', $data);
    } else {
        // Update the most recent record (moved less than 100m)
        $data['updated_at'] = date('Y-m-d H:i:s');
        $result = editRecord('student_location', $data, 'id = ' . $lastLocation['id']);
    }

    if ($result) {
        header('Content-Type: application/json');
        echo json_encode(array(
            'success' => true,
            'is_in_school' => $is_in_school,
            'new_record' => $shouldCreateNewRecord,
            'distance_moved' => round($distance, 2)
        ));
    } else {
        header('Content-Type: application/json');
        echo json_encode(array('error' => 'Failed to save location.'));
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('error' => 'Invalid request method.'));
}
