<?php

require_once "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request.");
}

$first_name = trim($_POST["first_name"] ?? "");
$last_name = trim($_POST["last_name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";

if (
    $first_name === "" ||
    $last_name === "" ||
    $email === "" ||
    $password === "" ||
    $confirm_password === ""
) {
    die("Please complete all required fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Please enter a valid email address.");
}

if ($password !== $confirm_password) {
    die("Passwords do not match.");
}

if (strlen($password) < 8) {
    die("Password must contain at least 8 characters.");
}

$check_email = $conn->prepare(
    "SELECT student_id
     FROM students
     WHERE email = ?"
);

$check_email->bind_param("s", $email);
$check_email->execute();
$check_email->store_result();

if ($check_email->num_rows > 0) {
    $check_email->close();

    die("This email address is already registered.");
}

$check_email->close();

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO students
     (first_name, last_name, email, phone, password_hash)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "sssss",
    $first_name,
    $last_name,
    $email,
    $phone,
    $password_hash
);

if ($stmt->execute()) {
    echo "Registration successful! Your account has been created.";
} else {
    echo "Registration failed. Please try again.";
}

$stmt->close();
$conn->close();

?>
