<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $password = $_POST['password'];
    $role = $_POST['role'];


    $hash_password = password_hash($password, PASSWORD_BCRYPT);
    $data = array(
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'password' => $hash_password,
        'gender' => $gender
    );

    if ($role == 'student') {
        $unique_id = str_pad(substr(uniqid(), -10), 10, '0', STR_PAD_LEFT);
        $data['unique_id'] = $unique_id;
        $data['phone_number'] = $_POST['student_phone_number'];;
        $result = insertRecord('students', $data);
        $id = getRecord('students', 'email = "' . $email . '"');
        if ($result) {
            header('Content-Type: application/json');
            echo json_encode(array('success' => true, 'id' => $id['id'], 'unique_id' => $id['unique_id']));
        }
    } else {
        $data['phone_number'] = $_POST['parent_phone_number'];;
        $result = insertRecord('parents', $data);
        $id = getRecord('parents', 'email = "' . $email . '"');
        if ($result) {
            header('Content-Type: application/json');
            echo json_encode(array('success' => true, 'id' => $id['id']));
        }
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('error' => 'Invalid request method.'));
}
