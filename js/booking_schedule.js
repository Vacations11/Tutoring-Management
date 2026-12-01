let sessions = [];

const addSessionButton = document.querySelector("#addSessionButton");
const sessionSchedule = document.querySelector("#sessionSchedule");

function displaySessions() {

    sessionSchedule.innerHTML = "";

    if (sessions.length === 0) {
        sessionSchedule.textContent = "No sessions added yet.";
        return;
    }

    sessions.forEach(function (session, index) {

        const sessionDiv = document.createElement("div");
        sessionDiv.className = "form-group";

        const sessionDetails = document.createElement("p");

        sessionDetails.textContent =
            "Subject: " + session.subject +
            " | Date: " + session.date +
            " | Time: " + session.time;

        const removeButton = document.createElement("button");
        removeButton.type = "button";
        removeButton.textContent = "Remove Session";

        removeButton.addEventListener("click", function () {

            sessions.splice(index, 1);

            displaySessions();
        });

        sessionDiv.appendChild(sessionDetails);
        sessionDiv.appendChild(removeButton);

        sessionSchedule.appendChild(sessionDiv);

    });
}

addSessionButton.addEventListener("click", function () {

    const subject = document.querySelector("#subject").value;
    const date = document.querySelector("#booking_date").value;
    const time = document.querySelector("#booking_time").value;

    if (subject === "" || date === "" || time === "") {
        alert("Please select a subject, date and time before adding a session.");
        return;
    }

    const selectedDate = new Date(date + "T00:00:00");
    const today = new Date();

    today.setHours(0, 0, 0, 0);

    if (selectedDate < today) {
        alert("You cannot add a session for a past date.");
        return;
    }

    const day = selectedDate.getDay();

    if (day === 0 || day === 6) {
        alert("Tutoring sessions are only available Monday to Friday.");
        return;
    }

    const newSession = {
        subject: subject,
        date: date,
        time: time
    };

    sessions.push(newSession);

    displaySessions();

    alert("Session added to your schedule preview!");

});
