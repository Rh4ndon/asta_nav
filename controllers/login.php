<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];


    if ($role == 'student') {
        $user = getRecord('students', 'email = "' . $email . '"');
        if ($user && password_verify($password, $user['password'])) {
            $data = array(
                'id' => $user['id'],
                'role' => $role,
                'unique_id' => $user['unique_id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'gender' => $user['gender'],
                'phone_number' => $user['phone_number'],
                'login_time' => time(),
                'message' => 'Login successful',
                'profile_photo' => $user['profile_photo'],
                'success' => true
            );
            header('Content-Type: application/json');
            echo json_encode($data);
            exit();
        } else if ($user && !password_verify($password, $user['password'])) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Invalid password.'));
            exit();
        } else if (!$user) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Invalid email or password.'));
            exit();
        }
    } else if ($role == 'parent') {
        $user = getRecord('parents', 'email = "' . $email . '"');
        if ($user && password_verify($password, $user['password'])) {
            $data = array(
                'id' => $user['id'],
                'role' => $role,
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'gender' => $user['gender'],
                'phone_number' => $user['phone_number'],
                'login_time' => time(),
                'message' => 'Login successful',
                'profile_photo' => $user['profile_photo'],
                'success' => true
            );
            header('Content-Type: application/json');
            echo json_encode($data);
            exit();
        } else if ($user && !password_verify($password, $user['password'])) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Invalid password.'));
            exit();
        } else if (!$user) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Invalid email or password.'));
            exit();
        }
    }
}
