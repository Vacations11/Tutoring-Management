<?php

session_start();

if (
    !isset($_SESSION["tutor_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "tutor"
) {
    die("Access denied. Please log in as a tutor.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tutor Availability | TutorConnect</title>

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

            <h1>Manage Availability</h1>

            <p class="subtitle">
                Select the days and times you are available for tutoring.
            </p>

            <form action="../php/save_availability.php" method="POST">

                <div class="form-group">

                    <label for="available_day">Available Day</label>

                    <select
                        id="available_day"
                        name="available_day"
                        required
                    >

                        <option value="">Choose a day</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="start_time">Start Time</label>

                    <input
                        type="time"
                        id="start_time"
                        name="start_time"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="end_time">End Time</label>

                    <input
                        type="time"
                        id="end_time"
                        name="end_time"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="availability_status">
                        Availability Status
                    </label>

                    <select
                        id="availability_status"
                        name="availability_status"
                        required
                    >

                        <option value="">Choose status</option>
                        <option value="Available">Available</option>
                        <option value="Unavailable">Unavailable</option>

                    </select>

                </div>

                <button type="submit">Save Availability</button>

            </form>

        </div>

    </main>

</body>

</html>
