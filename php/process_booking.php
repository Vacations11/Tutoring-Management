<?php

require_once "db_connect.php";

session_start();

if (
    !isset($_SESSION["student_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    die("Please log in as a student before booking a tutoring session.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request.");
}

$student_id = (int) $_SESSION["student_id"];

$subject = trim($_POST["subject"] ?? "");
$booking_date = $_POST["booking_date"] ?? "";
$booking_time = $_POST["booking_time"] ?? "";

if (
    $subject === "" ||
    $booking_date === "" ||
    $booking_time === ""
) {
    die("Please complete all booking fields.");
}

if (!in_array($subject, ["Mathematics", "Data Science"], true)) {
    die("Invalid subject selected.");
}

$date = DateTime::createFromFormat("!Y-m-d", $booking_date);

if (!$date || $date->format("Y-m-d") !== $booking_date) {
    die("Please enter a valid booking date.");
}

if ($booking_date < date("Y-m-d")) {
    die("You cannot book a tutoring session for a past date.");
}

$day_of_week = (int) $date->format("N");

if ($day_of_week >= 6) {
    die("Tutoring sessions can only be booked from Monday to Friday.");
}

$time = DateTime::createFromFormat("!H:i", $booking_time);

if (!$time || $time->format("H:i") !== $booking_time) {
    die("Please enter a valid booking time.");
}

$stmt = $conn->prepare(
    "SELECT e.enrolment_id
     FROM enrolments e
     INNER JOIN programmes p
        ON e.programme_id = p.programme_id
     INNER JOIN payments pay
        ON e.enrolment_id = pay.enrolment_id
     WHERE e.student_id = ?
       AND p.programme_name = ?
       AND e.enrolment_status = 'Active'
       AND pay.payment_status = 'Paid'
     LIMIT 1"
);

$stmt->bind_param("is", $student_id, $subject);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();

    die(
        "You must be enrolled and have a successful payment " .
        "for this subject before booking."
    );
}

$stmt->close();

$booking_day = $date->format("l");

$stmt = $conn->prepare(
    "SELECT t.tutor_id
     FROM tutors t
     INNER JOIN tutor_availability ta
        ON t.tutor_id = ta.tutor_id
     WHERE t.subject_expertise = ?
       AND ta.available_day = ?
       AND ta.availability_status = 'Available'
       AND ta.start_time <= ?
       AND ta.end_time > ?
       AND NOT EXISTS (
           SELECT 1
           FROM bookings b
           WHERE b.tutor_id = t.tutor_id
             AND b.booking_date = ?
             AND b.booking_time = ?
             AND b.booking_status != 'Cancelled'
       )
     ORDER BY t.tutor_id ASC
     LIMIT 1"
);

$stmt->bind_param(
    "ssssss",
    $subject,
    $booking_day,
    $booking_time,
    $booking_time,
    $booking_date,
    $booking_time
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();

    die(
        "No available tutor was found for your selected subject, " .
        "date and time. Please try another time."
    );
}

$tutor = $result->fetch_assoc();
$tutor_id = (int) $tutor["tutor_id"];

$stmt->close();

$booking_status = "Pending";

$stmt = $conn->prepare(
    "INSERT INTO bookings
     (student_id, tutor_id, booking_date, booking_time, booking_status)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "iisss",
    $student_id,
    $tutor_id,
    $booking_date,
    $booking_time,
    $booking_status
);

if ($stmt->execute()) {
    echo "Booking successful! Your session has been submitted. " .
         "An available tutor has been assigned.";
} else {
    echo "Booking failed. Please try again.";
}

$stmt->close();
$conn->close();

?>
