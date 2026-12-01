<?php

session_start();

if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {
    header("Location: login.html");
    exit;
}

$first_name = htmlspecialchars(
    $_SESSION["first_name"],
    ENT_QUOTES,
    "UTF-8"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | TutorConnect</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <header class="navbar">

        <div class="logo">
            TutorConnect
        </div>

        <nav>
            <a href="../php/logout.php">Logout</a>
        </nav>

    </header>

    <main>

        <section class="home-hero">

            <div class="home-content">

                <h1>Welcome, <?php echo $first_name; ?>!</h1>

                <p>
                    Welcome to your student dashboard.
                    What would you like to do today?
                </p>

            </div>

        </section>

        <section class="login-options">

            <div class="login-card">

                <div class="login-icon">📅</div>

                <h3>Book a Tutoring Session</h3>

                <p>
                    Book a tutoring session with an available
                    tutor in Mathematics or Data Science.
                </p>

                <a href="booking.html" class="btn">
                    Make a Booking
                </a>

            </div>

            <div class="login-card">

                <div class="login-icon">💳</div>

                <h3>Programme Payment</h3>

                <p>
                    Make a programme payment to complete
                    your enrolment and access tutoring.
                </p>

                <a href="programme_payment.html" class="btn">
                    Make a Payment
                </a>

            </div>

        </section>

    </main>

    <footer>
        <p>&copy; 2026 TutorConnect. All rights reserved.</p>
    </footer>

</body>

</html>
