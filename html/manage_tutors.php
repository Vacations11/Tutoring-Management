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
        $subject_expertise = $_POST["subject_expertise"] ?? "";

        if (
            empty($first_name) ||
            empty($last_name) ||
            empty($email) ||
            empty($password) ||
            empty($subject_expertise)
        ) {
            $message = "Please complete all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {
            $message = "Password must contain at least 8 characters.";

        } elseif (!in_array($subject_expertise, ["Mathematics", "Data Science"], true)) {
            $message = "Invalid subject expertise selected.";

        } else {

            $check = $conn->prepare(
                "SELECT tutor_id FROM tutors WHERE email = ?"
            );

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "This email address is already registered.";

            } else {

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO tutors
                    (first_name, last_name, email, phone,
                     password_hash, subject_expertise)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssssss",
                    $first_name,
                    $last_name,
                    $email,
                    $phone,
                    $password_hash,
                    $subject_expertise
                );

                if ($stmt->execute()) {
                    $message = "Tutor added successfully!";
                } else {
                    $message = "Unable to add tutor.";
                }

                $stmt->close();
            }

            $check->close();
        }

    } elseif ($action == "update") {

        $tutor_id = (int) ($_POST["tutor_id"] ?? 0);
        $first_name = trim($_POST["first_name"] ?? "");
        $last_name = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";
        $subject_expertise = $_POST["subject_expertise"] ?? "";

        if (
            $tutor_id <= 0 ||
            empty($first_name) ||
            empty($last_name) ||
            empty($email) ||
            empty($subject_expertise)
        ) {
            $message = "Please complete all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";

        } elseif (!empty($password) && strlen($password) < 8) {
            $message = "New password must contain at least 8 characters.";

        } elseif (!in_array($subject_expertise, ["Mathematics", "Data Science"], true)) {
            $message = "Invalid subject expertise selected.";

        } else {

            $check = $conn->prepare(
                "SELECT tutor_id FROM tutors
                 WHERE email = ? AND tutor_id != ?"
            );

            $check->bind_param("si", $email, $tutor_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "Another tutor already uses this email address.";

            } else {

                if (!empty($password)) {

                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "UPDATE tutors
                         SET first_name = ?, last_name = ?, email = ?,
                             phone = ?, password_hash = ?, subject_expertise = ?
                         WHERE tutor_id = ?"
                    );

                    $stmt->bind_param(
                        "ssssssi",
                        $first_name,
                        $last_name,
                        $email,
                        $phone,
                        $password_hash,
                        $subject_expertise,
                        $tutor_id
                    );

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE tutors
                         SET first_name = ?, last_name = ?, email = ?,
                             phone = ?, subject_expertise = ?
                         WHERE tutor_id = ?"
                    );

                    $stmt->bind_param(
                        "sssssi",
                        $first_name,
                        $last_name,
                        $email,
                        $phone,
                        $subject_expertise,
                        $tutor_id
                    );
                }

                if ($stmt->execute()) {
                    $message = "Tutor updated successfully!";
                } else {
                    $message = "Unable to update tutor.";
                }

                $stmt->close();
            }

            $check->close();
        }

    } elseif ($action == "delete") {

        $tutor_id = (int) ($_POST["tutor_id"] ?? 0);

        if ($tutor_id <= 0) {

            $message = "Invalid tutor selected.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM tutors WHERE tutor_id = ?"
            );

            $stmt->bind_param("i", $tutor_id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $message = "Tutor deleted successfully!";
                } else {
                    $message = "Tutor could not be found.";
                }

            } else {
                $message = "Unable to delete tutor. The tutor may have existing bookings or availability records.";
            }

            $stmt->close();
        }
    }
}

$edit_tutor = null;

if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT tutor_id, first_name, last_name, email,
                phone, subject_expertise
         FROM tutors
         WHERE tutor_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $result_edit = $stmt->get_result();

    if ($result_edit->num_rows == 1) {
        $edit_tutor = $result_edit->fetch_assoc();
    }

    $stmt->close();
}

$sql = "SELECT tutor_id, first_name, last_name,
               email, phone, subject_expertise
        FROM tutors
        ORDER BY tutor_id ASC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Tutors | TutorConnect</title>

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

            <h1>Manage Tutors</h1>

            <p class="subtitle">
                Add, view, update and delete tutor records.
            </p>

            <?php if (!empty($message)) { ?>

                <p class="message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </p>

            <?php } ?>

            <h2>Add New Tutor</h2>

            <form action="manage_tutors.php" method="POST">

                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name"
                        name="first_name" required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name"
                        name="last_name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email"
                        name="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone"
                        name="phone">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password"
                        name="password" minlength="8" required>
                </div>

                <div class="form-group">
                    <label for="subject_expertise">Subject Expertise</label>

                    <select id="subject_expertise"
                        name="subject_expertise" required>

                        <option value="">Select a subject</option>
                        <option value="Mathematics">Mathematics</option>
                        <option value="Data Science">Data Science</option>

                    </select>
                </div>

                <button type="submit">Add Tutor</button>

            </form>

            <?php if ($edit_tutor) { ?>

                <hr>

                <h2>Edit Tutor</h2>

                <form action="manage_tutors.php" method="POST">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="tutor_id"
                        value="<?php echo (int) $edit_tutor["tutor_id"]; ?>">

                    <div class="form-group">
                        <label for="edit_first_name">First Name</label>

                        <input type="text" id="edit_first_name"
                            name="first_name"
                            value="<?php echo htmlspecialchars($edit_tutor["first_name"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_last_name">Last Name</label>

                        <input type="text" id="edit_last_name"
                            name="last_name"
                            value="<?php echo htmlspecialchars($edit_tutor["last_name"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_email">Email Address</label>

                        <input type="email" id="edit_email"
                            name="email"
                            value="<?php echo htmlspecialchars($edit_tutor["email"], ENT_QUOTES, "UTF-8"); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>

                        <input type="tel" id="edit_phone"
                            name="phone"
                            value="<?php echo htmlspecialchars($edit_tutor["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                    </div>

                    <div class="form-group">
                        <label for="edit_password">
                            New Password (leave blank to keep current password)
                        </label>

                        <input type="password" id="edit_password"
                            name="password" minlength="8">
                    </div>

                    <div class="form-group">
                        <label for="edit_subject_expertise">
                            Subject Expertise
                        </label>

                        <select id="edit_subject_expertise"
                            name="subject_expertise" required>

                            <option value="Mathematics"
                                <?php if ($edit_tutor["subject_expertise"] == "Mathematics") echo "selected"; ?>>
                                Mathematics
                            </option>

                            <option value="Data Science"
                                <?php if ($edit_tutor["subject_expertise"] == "Data Science") echo "selected"; ?>>
                                Data Science
                            </option>

                        </select>
                    </div>

                    <button type="submit">Update Tutor</button>

                    <a href="manage_tutors.php">Cancel</a>

                </form>

            <?php } ?>

            <hr>

            <h2>Registered Tutors</h2>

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
                                <th>Subject Expertise</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($tutor = $result->fetch_assoc()) { ?>

                                <tr>

                                    <td><?php echo (int) $tutor["tutor_id"]; ?></td>

                                    <td><?php echo htmlspecialchars($tutor["first_name"], ENT_QUOTES, "UTF-8"); ?></td>

                                    <td><?php echo htmlspecialchars($tutor["last_name"], ENT_QUOTES, "UTF-8"); ?></td>

                                    <td><?php echo htmlspecialchars($tutor["email"], ENT_QUOTES, "UTF-8"); ?></td>

                                    <td><?php echo htmlspecialchars($tutor["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?></td>

                                    <td><?php echo htmlspecialchars($tutor["subject_expertise"], ENT_QUOTES, "UTF-8"); ?></td>

                                    <td>

                                        <a href="manage_tutors.php?edit=<?php echo (int) $tutor["tutor_id"]; ?>">
                                            Edit
                                        </a>

                                        <form action="manage_tutors.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this tutor?');">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="tutor_id"
                                                value="<?php echo (int) $tutor["tutor_id"]; ?>">

                                            <button type="submit">Delete</button>

                                        </form>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            <?php } else { ?>

                <p>No tutors have been registered yet.</p>

            <?php } ?>

        </div>

    </main>

</body>

</html>

<?php

$conn->close();

?>
