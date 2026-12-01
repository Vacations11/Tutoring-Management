<?php

session_start();

require_once "../php/db_connect.php";

if (
    !isset($_SESSION["admin_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    die("Access denied. Please log in as an administrator.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $payment_id = filter_input(INPUT_POST, "payment_id", FILTER_VALIDATE_INT);
    $payment_status = $_POST["payment_status"] ?? "";

    $allowed_statuses = ["Pending", "Paid", "Failed", "Refunded"];

    if (!$payment_id || !in_array($payment_status, $allowed_statuses, true)) {

        $message = "Invalid payment information.";

    } else {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare(
                "UPDATE payments
                 SET payment_status = ?
                 WHERE payment_id = ?"
            );

            $stmt->bind_param("si", $payment_status, $payment_id);
            $stmt->execute();

            if ($payment_status === "Paid") {
                $enrolment_status = "Active";
            } elseif ($payment_status === "Pending") {
                $enrolment_status = "Pending";
            } else {
                $enrolment_status = "Inactive";
            }

            $stmt->close();

            $stmt = $conn->prepare(
                "UPDATE enrolments
                 SET enrolment_status = ?
                 WHERE enrolment_id = (
                     SELECT enrolment_id
                     FROM payments
                     WHERE payment_id = ?
                 )"
            );

            $stmt->bind_param("si", $enrolment_status, $payment_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Payment status updated successfully!";

        } catch (Exception $e) {

            $conn->rollback();

            $message = "Payment update failed. Please try again.";
        }
    }
}

$sql = "
    SELECT
        pay.payment_id,
        pay.payment_amount,
        pay.payment_date,
        pay.payment_method,
        pay.payment_status,
        s.first_name,
        s.last_name,
        p.programme_name,
        a.first_name AS admin_first_name,
        a.last_name AS admin_last_name
    FROM payments pay
    INNER JOIN enrolments e
        ON pay.enrolment_id = e.enrolment_id
    INNER JOIN students s
        ON e.student_id = s.student_id
    INNER JOIN programmes p
        ON e.programme_id = p.programme_id
    INNER JOIN administrators a
        ON pay.admin_id = a.admin_id
    ORDER BY pay.payment_id DESC
";

$result = $conn->query($sql);

function escapeOutput($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment Management | TutorConnect</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<header class="navbar">
    <div class="logo">Tutor<span>Connect</span></div>

    <nav>
        <a href="admin_dashboard.php">Admin Dashboard</a>
    </nav>
</header>

<main class="registration-container">

    <section class="registration-card">

        <h2>Payment Management</h2>

        <p class="subtitle">
            View payment records and manage payment statuses.
        </p>

        <?php if ($message !== ""): ?>
            <p>
                <?php echo escapeOutput($message); ?>
            </p>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>

            <div style="overflow-x: auto;">

                <table style="width: 100%; border-collapse: collapse;">

                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Student</th>
                            <th>Programme</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Admin</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($payment = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo escapeOutput($payment["payment_id"]); ?>
                                </td>

                                <td>
                                    <?php
                                    echo escapeOutput(
                                        $payment["first_name"] . " " .
                                        $payment["last_name"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo escapeOutput($payment["programme_name"]); ?>
                                </td>

                                <td>
                                    R<?php echo number_format((float)$payment["payment_amount"], 2); ?>
                                </td>

                                <td>
                                    <?php echo escapeOutput($payment["payment_date"]); ?>
                                </td>

                                <td>
                                    <?php echo escapeOutput($payment["payment_method"]); ?>
                                </td>

                                <td>
                                    <?php
                                    echo escapeOutput(
                                        $payment["admin_first_name"] . " " .
                                        $payment["admin_last_name"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo escapeOutput($payment["payment_status"]); ?>
                                </td>

                                <td>

                                    <form method="POST" action="manage_payments.php">

                                        <input
                                            type="hidden"
                                            name="payment_id"
                                            value="<?php echo escapeOutput($payment["payment_id"]); ?>"
                                        >

                                        <select name="payment_status" required>

                                            <option value="Pending"
                                                <?php if ($payment["payment_status"] === "Pending") echo "selected"; ?>>
                                                Pending
                                            </option>

                                            <option value="Paid"
                                                <?php if ($payment["payment_status"] === "Paid") echo "selected"; ?>>
                                                Paid
                                            </option>

                                            <option value="Failed"
                                                <?php if ($payment["payment_status"] === "Failed") echo "selected"; ?>>
                                                Failed
                                            </option>

                                            <option value="Refunded"
                                                <?php if ($payment["payment_status"] === "Refunded") echo "selected"; ?>>
                                                Refunded
                                            </option>

                                        </select>

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No payment records were found.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
