<?php

session_start();

if (!isset($_SESSION["admin_id"]) || $_SESSION["role"] !== "admin") {
    die("Access denied. Please log in as an administrator.");
}

require_once "../php/db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    if ($action == "add") {

        $first_name = trim($_POST["first_name"] ?? "");
        $last_name = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            empty($first_name) ||
            empty($last_name) ||
            empty($email) ||
            empty($password)
        ) {
            $message = "Please complete all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {
            $message = "Password must contain at least 8 characters.";

        } else {

            $check = $conn->prepare(
                "SELECT student_id FROM students WHERE email = ?"
            );

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "This email address is already registered.";

            } else {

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
                    $message = "Student added successfully!";
                } else {
                    $message = "Unable to add student.";
                }

                $stmt->close();
            }

            $check->close();
        }

    } elseif ($action == "update") {

        $student_id = (int) ($_POST["student_id"] ?? 0);
        $first_name = trim($_POST["first_name"] ?? "");
        $last_name = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            $student_id <= 0 ||
            empty($first_name) ||
            empty($last_name) ||
            empty($email)
        ) {
            $message = "Please complete all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";

        } elseif (!empty($password) && strlen($password) < 8) {
            $message = "New password must contain at least 8 characters.";

        } else {

            $check = $conn->prepare(
                "SELECT student_id FROM students
                 WHERE email = ? AND student_id != ?"
            );

            $check->bind_param("si", $email, $student_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "Another student already uses this email address.";

            } else {

                if (!empty($password)) {

                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "UPDATE students
                         SET first_name = ?, last_name = ?, email = ?,
                             phone = ?, password_hash = ?
                         WHERE student_id = ?"
                    );

                    $stmt->bind_param(
                        "sssssi",
                        $first_name,
                        $last_name,
                        $email,
                        $phone,
                        $password_hash,
                        $student_id
                    );

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE students
                         SET first_name = ?, last_name = ?,
                             email = ?, phone = ?
                         WHERE student_id = ?"
                    );

                    $stmt->bind_param(
                        "ssssi",
                        $first_name,
                        $last_name,
                        $email,
                        $phone,
                        $student_id
                    );
                }

                if ($stmt->execute()) {
                    $message = "Student updated successfully!";
                } else {
                    $message = "Unable to update student.";
                }

                $stmt->close();
            }

            $check->close();
        }

    } elseif ($action == "delete") {

        $student_id = (int) ($_POST["student_id"] ?? 0);

        if ($student_id <= 0) {

            $message = "Invalid student selected.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM students WHERE student_id = ?"
            );

            $stmt->bind_param("i", $student_id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $message = "Student deleted successfully!";
                } else {
                    $message = "Student could not be found.";
                }

            } else {
                $message = "Unable to delete student. The student may have existing enrolments or bookings.";
            }

            $stmt->close();
        }
    }
}

$edit_student = null;

if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT student_id, first_name, last_name, email, phone
         FROM students
         WHERE student_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $result_edit = $stmt->get_result();

    if ($result_edit->num_rows == 1) {
        $edit_student = $result_edit->fetch_assoc();
    }

    $stmt->close();
}

$sql = "SELECT student_id, first_name, last_name, email, phone
        FROM students
        ORDER BY student_id ASC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Students | TutorConnect</title>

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

            <h1>Manage Students</h1>

            <p class="subtitle">
                Add, view, update and delete student records.
            </p>

            <?php if (!empty($message)) { ?>

                <p class="message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </p>

            <?php } ?>

            <h2>Add New Student</h2>

            <form action="manage_students.php" method="POST">

                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name"
                        name="first_name" minlength="2"
                        maxlength="50" required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name"
                        name="last_name" minlength="2"
                        maxlength="50" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email"
                        name="email" maxlength="100" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone"
                        name="phone" maxlength="20">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password"
                        name="password" minlength="8" required>
                </div>

                <button type="submit">Add Student</button>

            </form>

            <?php if ($edit_student) { ?>

                <hr>

                <h2>Edit Student</h2>

                <form action="manage_students.php" method="POST">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="student_id"
                        value="<?php echo (int) $edit_student["student_id"]; ?>">

                    <div class="form-group">
                        <label for="edit_first_name">First Name</label>
                        <input type="text" id="edit_first_name"
                            name="first_name"
                            value="<?php echo htmlspecialchars($edit_student["first_name"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_last_name">Last Name</label>
                        <input type="text" id="edit_last_name"
                            name="last_name"
                            value="<?php echo htmlspecialchars($edit_student["last_name"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_email">Email Address</label>
                        <input type="email" id="edit_email"
                            name="email"
                            value="<?php echo htmlspecialchars($edit_student["email"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="tel" id="edit_phone"
                            name="phone"
                            value="<?php echo htmlspecialchars($edit_student["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                    </div>

                    <div class="form-group">
                        <label for="edit_password">
                            New Password (leave blank to keep current password)
                        </label>

                        <input type="password" id="edit_password"
                            name="password" minlength="8">
                    </div>

                    <button type="submit">Update Student</button>

                    <a href="manage_students.php">Cancel</a>

                </form>

            <?php } ?>

            <hr>

            <h2>Registered Students</h2>

            <?php if ($result && $result->num_rows > 0) { ?>

                <div class="table-wrapper">

                    <table class="manage-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($student = $result->fetch_assoc()) { ?>

                                <tr>

                                    <td>
                                        <?php echo (int) $student["student_id"]; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["first_name"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["last_name"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["email"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>

                                        <a href="manage_students.php?edit=<?php echo (int) $student["student_id"]; ?>">
                                            Edit
                                        </a>

                                        <form action="manage_students.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this student?');">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="student_id"
                                                value="<?php echo (int) $student["student_id"]; ?>">

                                            <button type="submit">Delete</button>

                                        </form>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <p>No students have been registered yet.</p>

            <?php } ?>

        </div>

    </main>

</body>

</html>

<?php

$conn->close();

?>
