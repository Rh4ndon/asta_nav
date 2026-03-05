<?php
include '../models/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $role = $_POST['role'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $phone_number = $_POST['phone_number'];

    $data = array(
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'gender' => $gender,
        'phone_number' => $phone_number
    );

    $password = $_POST['new_password'] ?? '';
    $current_password = $_POST['current_password'] ?? '';

    if (!empty($password) && !empty($current_password)) {
        $user = getRecord($role . 's', 'id = ' . $id);
        if (!$user || !password_verify($current_password, $user['password'])) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Invalid current password.'));
            exit();
        } else {
            $hash_password = password_hash($password, PASSWORD_BCRYPT);
            $data['password'] = $hash_password;
        }
    }

    // Handle file upload if photo is not empty
    if (!empty($_FILES['profile_photo']['name'])) {
        // delete first the old photo
        $user = getRecord($role . 's', 'id = ' . $id);
        if ($user['profile_photo']) {
            $photo_path = '../view/uploads/' . $role . '/' . $user['profile_photo'];
            if (file_exists($photo_path)) {
                unlink($photo_path);
            }
        }

        $image = $_FILES['profile_photo'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($image['type'], $allowed_types)) {
            throw new Exception("Invalid image type. Only JPG, PNG, and GIF are allowed.");
        }

        $upload_dir = '../view/uploads/' . $role . '/';

        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception("Failed to create upload directory.");
            }
        }

        // Generate unique filename
        $image_name = time() . '_' . $first_name   . '_' . $last_name . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $image['name']);
        $upload_file = $upload_dir . $image_name;

        if (!move_uploaded_file($image['tmp_name'], $upload_file)) {
            throw new Exception("Failed to upload image. Check directory permissions.");
        }

        $data['profile_photo'] = $image_name;
    }

    if ($role == 'student') {
        $result = editRecord('students', $data, 'id = ' . $id);
        $profile = getRecord('students', 'email = "' . $email . '"');
    } else {
        $result = editRecord('parents', $data, 'id = ' . $id);
        $profile = getRecord('parents', 'email = "' . $email . '"');
    }

    if ($result) {
        header('Content-Type: application/json');
        echo json_encode(array('success' => true, 'profile_photo' => $profile['profile_photo']));
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(array('error' => 'Invalid request method.'));
}
