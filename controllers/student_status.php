<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $status = $_POST['status'];

    $id = getRecord('students', 'id = ' . $user_id);
    if ($status == 'online') {
        $is_online = 1;
    } else {
        $is_online = 0;
    }
    $data = array(
        'is_online' => $is_online
    );
    if ($id) {
        $result = editRecord('students', $data, 'id = ' . $user_id);
    }

    if ($result) {
        header('Content-Type: application/json');
        echo json_encode(array('success' => true));
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('error' => 'Invalid request method.'));
}
