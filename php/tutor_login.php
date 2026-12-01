<?php

require_once "db_connect.php";

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        die("Please enter your email and password.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Please enter a valid email address.");
    }

    $stmt = $conn->prepare(
        "SELECT tutor_id, first_name, password_hash
         FROM tutors
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $tutor = $result->fetch_assoc();

        if (password_verify($password, $tutor["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["tutor_id"] = $tutor["tutor_id"];
            $_SESSION["first_name"] = $tutor["first_name"];
            $_SESSION["role"] = "tutor";

            header("Location: ../html/tutor_availability.php");
            exit;

        } else {
            die("Incorrect email or password.");
        }

    } else {
        die("Incorrect email or password.");
    }

    $stmt->close();

} else {
    die("Invalid request.");
}

$conn->close();

?>
