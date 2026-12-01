document.addEventListener("DOMContentLoaded", function () {

    const registerForm = document.querySelector("#registerForm");

    if (registerForm) {
        registerForm.addEventListener("submit", function (event) {

            const password = document.querySelector("#password").value;
            const confirmPassword = document.querySelector("#confirm_password").value;

            if (password !== confirmPassword) {
                event.preventDefault();
                alert("Passwords do not match. Please try again.");
                return;
            }

            if (password.length < 8) {
                event.preventDefault();
                alert("Password must contain at least 8 characters.");
                return;
            }
        });
    }

    const loginForm = document.querySelector("#loginForm");

    if (loginForm) {
        loginForm.addEventListener("submit", function (event) {

            const email = document.querySelector("#loginEmail").value.trim();
            const password = document.querySelector("#loginPassword").value;

            if (email === "" || password === "") {
                event.preventDefault();
                alert("Please enter both your email address and password.");
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                event.preventDefault();
                alert("Please enter a valid email address.");
                return;
            }
        });
    }

    const paymentForm = document.querySelector("#paymentForm");

    if (paymentForm) {
        paymentForm.addEventListener("submit", function (event) {

            const programme = document.querySelector("#programme").value;
            const amount = Number(document.querySelector("#payment_amount").value);
            const paymentMethod = document.querySelector("#payment_method").value;
            const reference = document.querySelector("#payment_reference").value.trim();

            if (programme === "") {
                event.preventDefault();
                alert("Please select a programme.");
                return;
            }

            let correctAmount;

            if (programme === "1") {
                correctAmount = 500;
            } else if (programme === "2") {
                correctAmount = 750;
            }

            if (!Number.isFinite(amount) || amount !== correctAmount) {
                event.preventDefault();
                alert("Please enter the correct payment amount for your selected programme.");
                return;
            }

            if (paymentMethod === "") {
                event.preventDefault();
                alert("Please select a payment method.");
                return;
            }

            if (reference.length < 3) {
                event.preventDefault();
                alert("Please enter a payment reference of at least 3 characters.");
                return;
            }

        });
    }

    const bookingForm = document.querySelector("#bookingForm");

    if (bookingForm) {
        bookingForm.addEventListener("submit", function (event) {

            const subject = document.querySelector("#subject").value;
            const bookingDate = document.querySelector("#booking_date").value;
            const bookingTime = document.querySelector("#booking_time").value;

            if (subject === "") {
                event.preventDefault();
                alert("Please select a subject.");
                return;
            }

            if (bookingDate === "") {
                event.preventDefault();
                alert("Please select a booking date.");
                return;
            }

            const selectedDate = new Date(bookingDate + "T00:00:00");
            const today = new Date();

            today.setHours(0, 0, 0, 0);

            if (selectedDate < today) {
                event.preventDefault();
                alert("You cannot book a session for a past date.");
                return;
            }

            const day = selectedDate.getDay();

            if (day === 0 || day === 6) {
                event.preventDefault();
                alert("Tutoring sessions are only available Monday to Friday.");
                return;
            }

            if (bookingTime === "") {
                event.preventDefault();
                alert("Please select a booking time.");
                return;
            }

        });
    }

});
