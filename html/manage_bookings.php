<?php

session_start();

if (!isset($_SESSION["admin_id"]) || $_SESSION["role"] !== "admin") {
    die("Access denied. Please log in as an administrator.");
}

require_once "../php/db_connect.php";

$message = "";

function validateBooking($conn, $student_id, $tutor_id, $booking_date, $booking_time, $exclude_booking_id = 0) {

    $date = DateTime::createFromFormat("!Y-m-d", $booking_date);

    if (!$date || $date->format("Y-m-d") !== $booking_date) {
        return "Please enter a valid booking date.";
    }

    if ($date->format("N") >= 6) {
        return "Tutoring sessions can only be booked from Monday to Friday.";
    }

    $time = DateTime::createFromFormat("!H:i", $booking_time);

    if (!$time || $time->format("H:i") !== $booking_time) {
        return "Please enter a valid booking time.";
    }

    $booking_day = $date->format("l");

    $stmt = $conn->prepare(
        "SELECT e.enrolment_id
         FROM enrolments e
         INNER JOIN programmes p
            ON e.programme_id = p.programme_id
         INNER JOIN payments pay
            ON e.enrolment_id = pay.enrolment_id
         INNER JOIN tutors t
            ON t.subject_expertise = p.programme_name
         WHERE e.student_id = ?
         AND t.tutor_id = ?
         AND e.enrolment_status = 'Active'
         AND pay.payment_status = 'Paid'
         LIMIT 1"
    );

    $stmt->bind_param("ii", $student_id, $tutor_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $stmt->close();
        return "The student must have an active, paid enrolment in a subject taught by this tutor.";
    }

    $stmt->close();

    $stmt = $conn->prepare(
        "SELECT availability_id
         FROM tutor_availability
         WHERE tutor_id = ?
         AND available_day = ?
         AND availability_status = 'Available'
         AND start_time <= ?
         AND end_time > ?
         LIMIT 1"
    );

    $stmt->bind_param(
        "isss",
        $tutor_id,
        $booking_day,
        $booking_time,
        $booking_time
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $stmt->close();
        return "The selected tutor is not available on this day or at this time.";
    }

    $stmt->close();

    $stmt = $conn->prepare(
        "SELECT booking_id
         FROM bookings
         WHERE tutor_id = ?
         AND booking_date = ?
         AND booking_time = ?
         AND booking_status != 'Cancelled'
         AND booking_id != ?
         LIMIT 1"
    );

    $stmt->bind_param(
        "issi",
        $tutor_id,
        $booking_date,
        $booking_time,
        $exclude_booking_id
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $stmt->close();
        return "This tutor already has a booking at that date and time.";
    }

    $stmt->close();

    return "";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    if ($action == "add") {

        $student_id = (int) ($_POST["student_id"] ?? 0);
        $tutor_id = (int) ($_POST["tutor_id"] ?? 0);
        $booking_date = $_POST["booking_date"] ?? "";
        $booking_time = $_POST["booking_time"] ?? "";

        if (
            $student_id <= 0 ||
            $tutor_id <= 0 ||
            empty($booking_date) ||
            empty($booking_time)
        ) {

            $message = "Please complete all booking fields.";

        } else {

            $stmt = $conn->prepare(
                "SELECT s.student_id, t.tutor_id
                 FROM students s
                 CROSS JOIN tutors t
                 WHERE s.student_id = ?
                 AND t.tutor_id = ?"
            );

            $stmt->bind_param("ii", $student_id, $tutor_id);
            $stmt->execute();

            $result_check = $stmt->get_result();
            $valid_records = ($result_check->num_rows == 1);

            $stmt->close();

            if (!$valid_records) {

                $message = "Invalid student or tutor selected.";

            } else {

                $error = validateBooking(
                    $conn,
                    $student_id,
                    $tutor_id,
                    $booking_date,
                    $booking_time
                );

                if ($error != "") {

                    $message = $error;

                } else {

                    $booking_status = "Pending";

                    $stmt = $conn->prepare(
                        "INSERT INTO bookings
                        (student_id, tutor_id, booking_date,
                         booking_time, booking_status)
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
                        $message = "Booking created successfully!";
                    } else {
                        $message = "Unable to create booking.";
                    }

                    $stmt->close();
                }
            }
        }

    } elseif ($action == "update") {

        $booking_id = (int) ($_POST["booking_id"] ?? 0);
        $student_id = (int) ($_POST["student_id"] ?? 0);
        $tutor_id = (int) ($_POST["tutor_id"] ?? 0);
        $booking_date = $_POST["booking_date"] ?? "";
        $booking_time = $_POST["booking_time"] ?? "";
        $booking_status = $_POST["booking_status"] ?? "";

        $valid_statuses = [
            "Pending",
            "Confirmed",
            "Cancelled"
        ];

        if (
            $booking_id <= 0 ||
            $student_id <= 0 ||
            $tutor_id <= 0 ||
            empty($booking_date) ||
            empty($booking_time) ||
            !in_array($booking_status, $valid_statuses, true)
        ) {

            $message = "Please complete all booking fields correctly.";

        } else {

            $check = $conn->prepare(
                "SELECT booking_id FROM bookings WHERE booking_id = ?"
            );

            $check->bind_param("i", $booking_id);
            $check->execute();
            $check->store_result();

            $booking_exists = ($check->num_rows == 1);

            $check->close();

            if (!$booking_exists) {

                $message = "Booking could not be found.";

            } else {

                $error = "";

                if ($booking_status != "Cancelled") {

                    $error = validateBooking(
                        $conn,
                        $student_id,
                        $tutor_id,
                        $booking_date,
                        $booking_time,
                        $booking_id
                    );
                }

                if ($error != "") {

                    $message = $error;

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE bookings
                         SET student_id = ?,
                             tutor_id = ?,
                             booking_date = ?,
                             booking_time = ?,
                             booking_status = ?
                         WHERE booking_id = ?"
                    );

                    $stmt->bind_param(
                        "iisssi",
                        $student_id,
                        $tutor_id,
                        $booking_date,
                        $booking_time,
                        $booking_status,
                        $booking_id
                    );

                    if ($stmt->execute()) {
                        $message = "Booking updated successfully!";
                    } else {
                        $message = "Unable to update booking.";
                    }

                    $stmt->close();
                }
            }
        }

    } elseif ($action == "delete") {

        $booking_id = (int) ($_POST["booking_id"] ?? 0);

        if ($booking_id <= 0) {

            $message = "Invalid booking selected.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM bookings WHERE booking_id = ?"
            );

            $stmt->bind_param("i", $booking_id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $message = "Booking deleted successfully!";
                } else {
                    $message = "Booking could not be found.";
                }

            } else {
                $message = "Unable to delete booking.";
            }

            $stmt->close();
        }
    }
}

$edit_booking = null;

if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT booking_id, student_id, tutor_id,
                booking_date, booking_time, booking_status
         FROM bookings
         WHERE booking_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $result_edit = $stmt->get_result();

    if ($result_edit->num_rows == 1) {
        $edit_booking = $result_edit->fetch_assoc();
    }

    $stmt->close();
}

$sql = "SELECT
            b.booking_id,
            b.booking_date,
            b.booking_time,
            b.booking_status,
            s.first_name AS student_first_name,
            s.last_name AS student_last_name,
            t.first_name AS tutor_first_name,
            t.last_name AS tutor_last_name,
            t.subject_expertise
        FROM bookings b
        INNER JOIN students s
            ON b.student_id = s.student_id
        INNER JOIN tutors t
            ON b.tutor_id = t.tutor_id
        ORDER BY b.booking_date ASC, b.booking_time ASC";

$result = $conn->query($sql);

$students = $conn->query(
    "SELECT student_id, first_name, last_name
     FROM students
     ORDER BY first_name ASC"
);

$tutors = $conn->query(
    "SELECT tutor_id, first_name, last_name, subject_expertise
     FROM tutors
     ORDER BY first_name ASC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Bookings | TutorConnect</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <header class="navbar">

        <div class="logo">Tutor<span>Connect</span></div>

        <nav>
            <a href="admin_dashboard.php">Dashboard</a>
        </nav>

    </header>

    <main class="manage-page">

        <div class="manage-card">

            <h1>Manage Bookings</h1>

            <p class="subtitle">
                Create, view, update and delete tutoring bookings.
            </p>

            <?php if (!empty($message)) { ?>

                <p class="message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </p>

            <?php } ?>

            <h2>Create New Booking</h2>

            <form action="manage_bookings.php" method="POST">

                <input type="hidden" name="action" value="add">

                <div class="form-group">

                    <label for="student_id">Select Student</label>

                    <select id="student_id" name="student_id" required>

                        <option value="">Choose a student</option>

                        <?php while ($student = $students->fetch_assoc()) { ?>

                            <option value="<?php echo (int) $student["student_id"]; ?>">

                                <?php echo htmlspecialchars(
                                    $student["first_name"] . " " .
                                    $student["last_name"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="tutor_id">Select Tutor</label>

                    <select id="tutor_id" name="tutor_id" required>

                        <option value="">Choose a tutor</option>

                        <?php while ($tutor = $tutors->fetch_assoc()) { ?>

                            <option value="<?php echo (int) $tutor["tutor_id"]; ?>">

                                <?php echo htmlspecialchars(
                                    $tutor["first_name"] . " " .
                                    $tutor["last_name"] . " - " .
                                    $tutor["subject_expertise"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="booking_date">Booking Date</label>

                    <input type="date" id="booking_date"
                        name="booking_date" required>

                </div>

                <div class="form-group">

                    <label for="booking_time">Booking Time</label>

                    <input type="time" id="booking_time"
                        name="booking_time" required>

                </div>

                <button type="submit">Create Booking</button>

            </form>

            <?php if ($edit_booking) { ?>

                <hr>

                <h2>Edit Booking</h2>

                <form action="manage_bookings.php" method="POST">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="booking_id"
                        value="<?php echo (int) $edit_booking["booking_id"]; ?>">

                    <div class="form-group">

                        <label for="edit_student_id">Student</label>

                        <select id="edit_student_id"
                            name="student_id" required>

                            <?php
                            $students->data_seek(0);

                            while ($student = $students->fetch_assoc()) {
                            ?>

                                <option value="<?php echo (int) $student["student_id"]; ?>"
                                    <?php if ($edit_booking["student_id"] == $student["student_id"]) echo "selected"; ?>>

                                    <?php echo htmlspecialchars(
                                        $student["first_name"] . " " .
                                        $student["last_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="edit_tutor_id">Tutor</label>

                        <select id="edit_tutor_id"
                            name="tutor_id" required>

                            <?php
                            $tutors->data_seek(0);

                            while ($tutor = $tutors->fetch_assoc()) {
                            ?>

                                <option value="<?php echo (int) $tutor["tutor_id"]; ?>"
                                    <?php if ($edit_booking["tutor_id"] == $tutor["tutor_id"]) echo "selected"; ?>>

                                    <?php echo htmlspecialchars(
                                        $tutor["first_name"] . " " .
                                        $tutor["last_name"] . " - " .
                                        $tutor["subject_expertise"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="edit_booking_date">Booking Date</label>

                        <input type="date" id="edit_booking_date"
                            name="booking_date"
                            value="<?php echo htmlspecialchars($edit_booking["booking_date"], ENT_QUOTES, "UTF-8"); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="edit_booking_time">Booking Time</label>

                        <input type="time" id="edit_booking_time"
                            name="booking_time"
                            value="<?php echo htmlspecialchars(substr($edit_booking["booking_time"], 0, 5), ENT_QUOTES, "UTF-8"); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="booking_status">Booking Status</label>

                        <select id="booking_status"
                            name="booking_status" required>

                            <option value="Pending"
                                <?php if ($edit_booking["booking_status"] == "Pending") echo "selected"; ?>>
                                Pending
                            </option>

                            <option value="Confirmed"
                                <?php if ($edit_booking["booking_status"] == "Confirmed") echo "selected"; ?>>
                                Confirmed
                            </option>

                            <option value="Cancelled"
                                <?php if ($edit_booking["booking_status"] == "Cancelled") echo "selected"; ?>>
                                Cancelled
                            </option>

                        </select>

                    </div>

                    <button type="submit">Update Booking</button>

                    <a href="manage_bookings.php">Cancel</a>

                </form>

            <?php } ?>

            <hr>

            <h2>All Bookings</h2>

            <?php if ($result && $result->num_rows > 0) { ?>

                <div class="table-wrapper">

                    <table class="manage-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Tutor</th>
                                <th>Subject</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($booking = $result->fetch_assoc()) { ?>

                                <tr>

                                    <td>
                                        <?php echo (int) $booking["booking_id"]; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $booking["student_first_name"] . " " .
                                            $booking["student_last_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $booking["tutor_first_name"] . " " .
                                            $booking["tutor_last_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($booking["subject_expertise"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($booking["booking_date"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(substr($booking["booking_time"], 0, 5), ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($booking["booking_status"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>

                                        <a href="manage_bookings.php?edit=<?php echo (int) $booking["booking_id"]; ?>">
                                            Edit
                                        </a>

                                        <form action="manage_bookings.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this booking?');">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="booking_id"
                                                value="<?php echo (int) $booking["booking_id"]; ?>">

                                            <button type="submit">Delete</button>

                                        </form>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <p>No bookings have been created yet.</p>

            <?php } ?>

        </div>

    </main>

</body>

</html>

<?php

$conn->close();

?>
