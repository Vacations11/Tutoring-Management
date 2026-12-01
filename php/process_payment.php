<?php

require_once "db_connect.php";

session_start();

if (!isset($_SESSION["student_id"])) {
    die("Please log in before submitting a payment.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = $_SESSION["student_id"];
    $programme_id = (int) $_POST["programme_id"];
    $payment_amount = (float) $_POST["payment_amount"];
    $payment_method = $_POST["payment_method"];
    $payment_reference = trim($_POST["payment_reference"]);

    if (
        $programme_id <= 0 ||
        $payment_amount <= 0 ||
        empty($payment_method) ||
        empty($payment_reference)
    ) {
        die("Please complete all payment fields.");
    }

    if (!in_array($payment_method, ["EFT", "Card"], true)) {
        die("Invalid payment method.");
    }

    $stmt = $conn->prepare(
        "SELECT programme_fee
         FROM programmes
         WHERE programme_id = ?"
    );

    $stmt->bind_param("i", $programme_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows != 1) {
        die("Selected programme does not exist.");
    }

    $programme = $result->fetch_assoc();
    $actual_fee = (float) $programme["programme_fee"];

    $stmt->close();

    if (round($payment_amount, 2) != round($actual_fee, 2)) {
        die("Payment amount does not match the programme fee.");
    }

    $conn->begin_transaction();

    try {

        $enrolment_date = date("Y-m-d");
        $enrolment_status = "Active";

        $stmt = $conn->prepare(
            "INSERT INTO enrolments
            (student_id, programme_id, enrolment_date, enrolment_status)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "iiss",
            $student_id,
            $programme_id,
            $enrolment_date,
            $enrolment_status
        );

        $stmt->execute();

        $enrolment_id = $conn->insert_id;

        $stmt->close();

        $admin_id = 1;
        $payment_date = date("Y-m-d");
        $payment_status = "Paid";

        $stmt = $conn->prepare(
            "INSERT INTO payments
            (enrolment_id, admin_id, payment_amount,
             payment_date, payment_method, payment_status)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "iidsss",
            $enrolment_id,
            $admin_id,
            $actual_fee,
            $payment_date,
            $payment_method,
            $payment_status
        );

        $stmt->execute();

        $stmt->close();

        $conn->commit();

        echo "Payment successful! You have been enrolled in the selected programme.";

    } catch (Exception $e) {

        $conn->rollback();

        echo "Payment processing failed. Please try again.";

    }

} else {
    echo "Invalid request.";
}

$conn->close();

?>
