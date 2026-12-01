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
        "SELECT admin_id, first_name, password_hash
         FROM administrators
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["admin_id"];
            $_SESSION["first_name"] = $admin["first_name"];
            $_SESSION["role"] = "admin";

            header("Location: ../html/admin_dashboard.php");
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
