<?php

require_once "db_connect.php";

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        die("Please enter your email and password.");
    }

    $stmt = $conn->prepare(
        "SELECT student_id, first_name, password_hash
         FROM students
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $student = $result->fetch_assoc();

        if (password_verify($password, $student["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["student_id"] = $student["student_id"];
            $_SESSION["first_name"] = $student["first_name"];
            $_SESSION["role"] = "student";

            header("Location: ../html/student_dashboard.php");
            exit;

        } else {
            echo "Incorrect email or password.";
        }

    } else {
        echo "Incorrect email or password.";
    }

    $stmt->close();

} else {
    echo "Invalid request.";
}

$conn->close();

?>
