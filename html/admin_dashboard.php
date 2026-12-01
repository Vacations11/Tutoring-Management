<?php

session_start();

if (
    !isset($_SESSION["admin_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    die("Access denied. Please log in as an administrator.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Dashboard | TutorConnect</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <header class="navbar">

        <div class="logo">
            Tutor<span>Connect</span>
        </div>

        <nav>
            <a href="../php/logout.php">Logout</a>
        </nav>

    </header>

    <main class="registration-container">

        <div class="registration-card">

            <h1>Administrator Dashboard</h1>

            <p class="subtitle">
                Manage and oversee TutorConnect operations.
            </p>

            <div class="form-group">

                <h3>Student Management</h3>

                <p>
                    View and manage student registrations and accounts.
                </p>

                <form action="manage_students.php" method="GET">
                    <button type="submit">Manage Students</button>
                </form>

            </div>

            <div class="form-group">

                <h3>Tutor Management</h3>

                <p>
                    View tutors and manage their information.
                </p>

                <form action="manage_tutors.php" method="GET">
                    <button type="submit">Manage Tutors</button>
                </form>

            </div>

            <div class="form-group">

                <h3>Programme Management</h3>

                <p>
                    Manage Mathematics and Data Science programmes.
                </p>

                <form action="manage_programmes.php" method="GET">
                    <button type="submit">Manage Programmes</button>
                </form>

            </div>

            <div class="form-group">

                <h3>Payment Management</h3>

                <p>
                    Monitor and verify student payments.
                </p>

                <form action="manage_payments.php" method="GET">
                    <button type="submit">Manage Payments</button>
                </form>

            </div>

            <div class="form-group">

                <h3>Booking Management</h3>

                <p>
                    View and manage tutoring session bookings.
                </p>

                <form action="manage_bookings.php" method="GET">
                    <button type="submit">Manage Bookings</button>
                </form>

            </div>

        </div>

    </main>

</body>

</html>
