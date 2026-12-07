# ULAB Pulse – Campus Events & Smart Ticketing Portal

**ULAB Pulse** is a full-stack web application developed for the **CSE 3120 (Web Programming)** course at the **University of Liberal Arts Bangladesh (ULAB)**. It centralizes campus event discovery, automated class timetable clash detection, QR-based venue entry, smart waitlists, and teammate matchmaking for students and club organizers at the ULAB Permanent Campus.

---

## Key Features

- **Flexible Authentication & Role Access:** Streamlined student and organizer login/registration portal with glassmorphism UI styled around ULAB Permanent Campus aesthetics.
- **Smart Class Clash Detector:** Students can save their weekly Fall 2026 class schedule (`My Routine`) and receive automatic conflict alerts if an event overlaps with an ongoing lecture or lab.
- **QR Digital Ticketing & Smart Waitlist:** Generates unique QR tokens upon registration. When seats reach full capacity, applicants automatically enter a FIFO waitlist and get promoted if a confirmed spot opens up.
- **Teammate Finder Board:** Enables students to post their technical or presentation skills and connect with teammates for hackathons, case competitions, and group events.
- **Organizer Event Management & E-Certificates:** Full CRUD support for creating and managing club events, verifying QR tokens at the venue gate, awarding Pulse Points, and unlocking printable E-Certificates upon check-in.
- **Dark Mode & Responsive UI:** Built with Tailwind CSS for seamless viewing across desktop and mobile devices.

---

## Tech Stack

- **Frontend:** HTML5, Tailwind CSS, JavaScript
- **Backend:** PHP 8+ (MySQLi Prepared Statements)
- **Database:** MySQL / MariaDB (`ulab_pulse`)
- **Local Server:** XAMPP (Apache & MySQL)
- **External API:** QR Server API for instant ticket QR generation

---

## Project Structure

```text
ULAB-Event-Management-/
├── index.php          # Authentication portal (Login, Sign Up, Password Reset)
├── dashboard.php      # Main application portal (Events, Tickets, Routine, Team Finder, Organizer)
├── db.php             # MySQL database connection & session initialization
├── logout.php         # Session termination & redirect
├── ulab_campus.jpg    # ULAB Permanent Campus hero & auth background asset
└── ulab_pulse.sql     # Database schema & initial seed data