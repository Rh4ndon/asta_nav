<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_unique_id = $_POST['student_unique_id'];
    $parent_id = $_POST['parent_id'];
    $student = getRecord('students', 'unique_id = "' . $student_unique_id . '"');
    $parent = getRecord('parents', 'id = ' . $parent_id);

    if (!$student) {
        header('Content-Type: application/json');
        echo json_encode(array('error' => 'Student'));
        exit();
    }

    // Check if the relation already exists
    $existing_relation = getRecord('parent_student', 'student_id = ' . $student['id'] . ' AND parent_id = ' . $parent_id);
    if ($existing_relation) {
        header('Content-Type: application/json');
        echo json_encode(array('error' => 'Relation already exists.'));
        exit();
    }

    $data = array(
        'student_id' => $student['id'],
        'parent_id' => $parent['id']
    );

    $result = insertRecord('parent_student', $data);

    if ($result) {
        header('Content-Type: application/json');
        echo json_encode(array('success' => true));
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('error' => 'Invalid request method.'));
}
