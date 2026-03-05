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
            $student_location = getRecord('student_location', 'student_id = ' . $row['student_id'] . ' ORDER BY created_at DESC LIMIT 1');
            if ($student) {
                $students[] = array(
                    'student_id' => $student['id'],
                    'first_name' => $student['first_name'],
                    'last_name' => $student['last_name'],
                    'email' => $student['email'],
                    'profile_photo' => $student['profile_photo'],
                    'phone_number' => $student['phone_number'],
                    'gender' => $student['gender'],
                    'coords' => [$student_location['latitude'], $student_location['longitude']],
                    'lat' => $student_location['latitude'],
                    'lng' => $student_location['longitude'],
                    'is_online' => $student['is_online'],
                    'is_in_school' => $student_location['is_in_school'],
                    'battery' => $student_location['battery']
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
