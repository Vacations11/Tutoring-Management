<?php

require_once "db_connect.php";

session_start();

if (!isset($_SESSION["tutor_id"]) || $_SESSION["role"] !== "tutor") {
    die("Access denied. Please log in as a tutor.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $tutor_id = (int) $_SESSION["tutor_id"];

    $available_day = trim($_POST["available_day"] ?? "");
    $start_time = $_POST["start_time"] ?? "";
    $end_time = $_POST["end_time"] ?? "";
    $availability_status = $_POST["availability_status"] ?? "";

    if (
        empty($available_day) ||
        empty($start_time) ||
        empty($end_time) ||
        empty($availability_status)
    ) {
        die("Please complete all availability fields.");
    }

    $valid_days = [
        "Monday",
        "Tuesday",
        "Wednesday",
        "Thursday",
        "Friday"
    ];

    if (!in_array($available_day, $valid_days, true)) {
        die("Invalid day selected.");
    }

    if (!in_array($availability_status, ["Available", "Unavailable"], true)) {
        die("Invalid availability status.");
    }

    if (
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start_time) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end_time)
    ) {
        die("Please enter valid start and end times.");
    }

    if ($end_time <= $start_time) {
        die("End time must be later than start time.");
    }

    $stmt = $conn->prepare(
        "INSERT INTO tutor_availability
        (tutor_id, available_day, start_time, end_time, availability_status)
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "issss",
        $tutor_id,
        $available_day,
        $start_time,
        $end_time,
        $availability_status
    );

    if ($stmt->execute()) {
        echo "Tutor availability saved successfully!";
    } else {
        echo "Unable to save tutor availability.";
    }

    $stmt->close();

} else {
    echo "Invalid request.";
}

$conn->close();

?>
