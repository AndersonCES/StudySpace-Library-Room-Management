<?php
require_once 'functions.php';
$page_title = 'About';
include 'header.php';
?>
        <div class="container section">
            <section class="card prose">
                <h1>About StudySpace</h1>
                <p>
                    StudySpace is a study room management system for the Taylor's University Library, built for the
                    ITS30605 Web Programming practical assignment. Students can see which rooms are free, reserve a
                    time slot for their group, and change or cancel it later. The system blocks double bookings
                    and checks that every group fits the room.
                </p>

                <h2>What you can do</h2>
                <ul>
                    <li><strong>Students:</strong> browse rooms, book a slot with group members, edit or cancel their own bookings.</li>
                    <li><strong>Admins:</strong> add, update and delete rooms, view and cancel any booking, and read the daily booking summary.</li>
                </ul>

                <h2>Technology</h2>
                <ul>
                    <li><strong>Front end:</strong> HTML5 and one external CSS file, no frameworks.</li>
                    <li><strong>Back end:</strong> PHP with prepared statements, hashed passwords and session-based login.</li>
                    <li><strong>Database:</strong> MySQL / MariaDB with four linked tables (users, rooms, bookings, booking members).</li>
                    <li><strong>JavaScript:</strong> mobile menu, live student search, form checks and delete confirmations.</li>
                </ul>

                <h2>Project team</h2>
                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr><th>Member</th><th>Student ID</th><th>Responsibility</th></tr>
                        </thead>
                        <tbody>
                            <tr><td data-label="Member">Anderson Chung</td><td data-label="Student ID">0393718</td><td data-label="Responsibility">Admin Page and Database</td></tr>
                            <tr><td data-label="Member">Ching Jia Min</td><td data-label="Student ID">0394838</td><td data-label="Responsibility">Availability Page and CSS Styling</td></tr>
                            <tr><td data-label="Member">Lai Hong Ray</td><td data-label="Student ID">0393624</td><td data-label="Responsibility">Login and Logout Page</td></tr>
                            <tr><td data-label="Member">Alfred Yeow</td><td data-label="Student ID">0393934</td><td data-label="Responsibility">Booking Pages and JavaScript</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
