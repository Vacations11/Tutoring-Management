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

        $programme_name = trim($_POST["programme_name"] ?? "");
        $programme_description = trim($_POST["programme_description"] ?? "");
        $programme_fee = $_POST["programme_fee"] ?? "";

        if (
            empty($programme_name) ||
            empty($programme_fee)
        ) {

            $message = "Please complete all required fields.";

        } elseif (!is_numeric($programme_fee) || $programme_fee <= 0) {

            $message = "Please enter a valid programme fee.";

        } else {

            $check = $conn->prepare(
                "SELECT programme_id FROM programmes
                 WHERE programme_name = ?"
            );

            $check->bind_param("s", $programme_name);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "This programme already exists.";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO programmes
                    (programme_name, programme_description, programme_fee)
                    VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssd",
                    $programme_name,
                    $programme_description,
                    $programme_fee
                );

                if ($stmt->execute()) {
                    $message = "Programme added successfully!";
                } else {
                    $message = "Unable to add programme.";
                }

                $stmt->close();
            }

            $check->close();
        }
    }

    elseif ($action == "update") {

        $programme_id = (int) ($_POST["programme_id"] ?? 0);
        $programme_name = trim($_POST["programme_name"] ?? "");
        $programme_description = trim($_POST["programme_description"] ?? "");
        $programme_fee = $_POST["programme_fee"] ?? "";

        if (
            $programme_id <= 0 ||
            empty($programme_name) ||
            empty($programme_fee)
        ) {

            $message = "Please complete all required fields.";

        } elseif (!is_numeric($programme_fee) || $programme_fee <= 0) {

            $message = "Please enter a valid programme fee.";

        } else {

            $check = $conn->prepare(
                "SELECT programme_id FROM programmes
                 WHERE programme_name = ? AND programme_id != ?"
            );

            $check->bind_param("si", $programme_name, $programme_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "Another programme already uses this name.";

            } else {

                $stmt = $conn->prepare(
                    "UPDATE programmes
                     SET programme_name = ?,
                         programme_description = ?,
                         programme_fee = ?
                     WHERE programme_id = ?"
                );

                $stmt->bind_param(
                    "ssdi",
                    $programme_name,
                    $programme_description,
                    $programme_fee,
                    $programme_id
                );

                if ($stmt->execute()) {
                    $message = "Programme updated successfully!";
                } else {
                    $message = "Unable to update programme.";
                }

                $stmt->close();
            }

            $check->close();
        }
    }

    elseif ($action == "delete") {

        $programme_id = (int) ($_POST["programme_id"] ?? 0);

        if ($programme_id <= 0) {

            $message = "Invalid programme selected.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM programmes WHERE programme_id = ?"
            );

            $stmt->bind_param("i", $programme_id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $message = "Programme deleted successfully!";
                } else {
                    $message = "Programme could not be found.";
                }

            } else {

                $message = "Unable to delete programme. It may have existing enrolments.";
            }

            $stmt->close();
        }
    }
}

$edit_programme = null;

if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT programme_id, programme_name,
                programme_description, programme_fee
         FROM programmes
         WHERE programme_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $edit_programme = $result->fetch_assoc();
    }

    $stmt->close();
}

$sql = "SELECT programme_id, programme_name,
               programme_description, programme_fee
        FROM programmes
        ORDER BY programme_id ASC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Programmes | TutorConnect</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <header class="navbar">

        <div class="logo">Tutor<span>Connect</span></div>

        <nav>
            <a href="admin_dashboard.php">Dashboard</a>
        </nav>

    </header>

    <main class="registration-container">

        <div class="registration-card">

            <h1>Manage Programmes</h1>

            <p class="subtitle">
                Add, view, update and delete tutoring programmes.
            </p>

            <?php if (!empty($message)) { ?>

                <p><?php echo htmlspecialchars($message); ?></p>

            <?php } ?>

            <h2>Add New Programme</h2>

            <form action="manage_programmes.php" method="POST">

                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="programme_name">Programme Name</label>

                    <input type="text" id="programme_name"
                        name="programme_name" maxlength="100" required>
                </div>

                <div class="form-group">
                    <label for="programme_description">Programme Description</label>

                    <textarea id="programme_description"
                        name="programme_description"
                        rows="4"></textarea>
                </div>

                <div class="form-group">
                    <label for="programme_fee">Programme Fee (R)</label>

                    <input type="number" id="programme_fee"
                        name="programme_fee"
                        min="0.01" step="0.01" required>
                </div>

                <button type="submit">Add Programme</button>

            </form>

            <?php if ($edit_programme) { ?>

                <hr>

                <h2>Edit Programme</h2>

                <form action="manage_programmes.php" method="POST">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="programme_id"
                        value="<?php echo $edit_programme["programme_id"]; ?>">

                    <div class="form-group">
                        <label for="edit_programme_name">Programme Name</label>

                        <input type="text" id="edit_programme_name"
                            name="programme_name"
                            value="<?php echo htmlspecialchars($edit_programme["programme_name"]); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_programme_description">
                            Programme Description
                        </label>

                        <textarea id="edit_programme_description"
                            name="programme_description"
                            rows="4"><?php echo htmlspecialchars($edit_programme["programme_description"] ?? ""); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_programme_fee">Programme Fee (R)</label>

                        <input type="number" id="edit_programme_fee"
                            name="programme_fee"
                            min="0.01" step="0.01"
                            value="<?php echo htmlspecialchars((string) $edit_programme["programme_fee"]); ?>"
                            required>
                    </div>

                    <button type="submit">Update Programme</button>

                    <a href="manage_programmes.php">Cancel</a>

                </form>

            <?php } ?>

            <hr>

            <h2>Available Programmes</h2>

            <?php if ($result->num_rows > 0) { ?>

                <table border="1" cellpadding="10" cellspacing="0">

                    <tr>
                        <th>ID</th>
                        <th>Programme Name</th>
                        <th>Description</th>
                        <th>Fee</th>
                        <th>Actions</th>
                    </tr>

                    <?php while ($programme = $result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo $programme["programme_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($programme["programme_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($programme["programme_description"] ?? ""); ?>
                            </td>

                            <td>
                                R<?php echo number_format((float) $programme["programme_fee"], 2); ?>
                            </td>

                            <td>

                                <a href="manage_programmes.php?edit=<?php echo $programme["programme_id"]; ?>">
                                    Edit
                                </a>

                                <form action="manage_programmes.php"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this programme?');">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="programme_id"
                                        value="<?php echo $programme["programme_id"]; ?>">

                                    <button type="submit">Delete</button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                </table>

            <?php } else { ?>

                <p>No programmes have been added yet.</p>

            <?php } ?>

        </div>

    </main>

</body>
</html>

<?php

$conn->close();

?>
