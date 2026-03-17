<?php
include '../models/functions.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['parent_id']) || empty($_GET['parent_id'])) {
        header('Content-Type: application/json');
        echo json_encode(array('success' => false, 'error' => 'parent_id is required'));
        exit();
    }

    $parent_id = $_GET['parent_id'];
    $students = array();

    $relation = getAllRecords('parent_student', 'WHERE parent_id = ' . $parent_id);

    if ($relation && count($relation) > 0) {
        foreach ($relation as $row) {
            $student = getRecord('students', 'id = ' . $row['student_id']);

            if ($student) {
                // Get all location history for this student, ordered by timestamp
                $student_locations = getAllRecords('student_location', 'WHERE student_id = ' . $row['student_id'] . ' AND accuracy <= 10   ORDER BY updated_at ASC');

                $location_history = array();

                if ($student_locations && count($student_locations) > 0) {
                    foreach ($student_locations as $location) {
                        $location_history[] = array(
                            'lat' => floatval($location['latitude']),
                            'lng' => floatval($location['longitude']),
                            'timestamp' => $location['updated_at'],
                            'is_online' => $location['is_online'],
                            'is_in_school' => $location['is_in_school'],
                            'battery' => $location['battery']
                        );
                    }
                }

                $students[] = array(
                    'student_id' => $student['id'],
                    'first_name' => $student['first_name'],
                    'last_name' => $student['last_name'],
                    'email' => $student['email'],
                    'profile_photo' => $student['profile_photo'],
                    'phone_number' => $student['phone_number'],
                    'gender' => $student['gender'],
                    'location_history' => $location_history
                );
            }
        }
    }

    header('Content-Type: application/json');
    if (count($students) > 0) {
        echo json_encode(array(
            'success' => true,
            'students' => $students,
            'count' => count($students)
        ));
    } else {
        echo json_encode(array(
            'success' => true,
            'students' => array(),
            'count' => 0,
            'message' => 'No students found for this parent'
        ));
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Invalid request method.'));
}
