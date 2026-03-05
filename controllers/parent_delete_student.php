<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : 0;

    // Validate inputs
    if ($student_id <= 0 || $parent_id <= 0) {
        echo json_encode(array(
            'success' => false,
            'error' => 'Invalid student or parent ID.'
        ));
        exit;
    }

    try {
        // Check if the relation exists
        $existing_relation = getRecord('parent_student', 'student_id = ' . $student_id . ' AND parent_id = ' . $parent_id);

        if (!$existing_relation) {
            echo json_encode(array(
                'success' => false,
                'error' => 'No relationship found between this parent and student.'
            ));
            exit;
        }

        // Delete the relation
        $result = deleteRecordWithConditions('parent_student', [
            'student_id' => $student_id,
            'parent_id' => $parent_id
        ]);

        if ($result) {
            echo json_encode(array(
                'success' => true,
                'message' => 'Student removed successfully.'
            ));
        } else {
            echo json_encode(array(
                'success' => false,
                'error' => 'Failed to remove student. Please try again.'
            ));
        }
    } catch (Exception $e) {
        error_log("Error in parent_delete_student.php: " . $e->getMessage());
        echo json_encode(array(
            'success' => false,
            'error' => 'An unexpected error occurred.'
        ));
    }
} else {
    echo json_encode(array(
        'success' => false,
        'error' => 'Invalid request method.'
    ));
}
