# Project Report: NewCarpool 2.0

## 1. Introduction
NewCarpool 2.0 is a web-based carpooling platform designed to connect passengers with drivers who have available seats. The system provides an eco-friendly and cost-effective travel alternative. The platform facilitates ride publishing, searching, and secure booking management, supported by OTP-based email verification and a driver rating system.

## 2. Objectives
* To provide an affordable travel solution by enabling users to share journey expenses.
* To promote environmental sustainability by reducing the number of individual vehicles.
* To ensure user safety and trust through an OTP verification and post-ride review mechanism.
* To deliver a seamless user experience for ride scheduling and booking.
* To implement a robust admin dashboard for monitoring platform operations.

## 3. Tools and Environment
* **Frontend:** HTML5, CSS3, JavaScript (ES6)
* **Backend:** PHP 8.0+
* **Database:** MySQL 8.0+
* **Web Server:** Apache (via XAMPP)
* **Libraries/APIs:** PHPMailer (for SMTP emails), OpenStreetMap Nominatim (for location autocompletion)
* **Development Environment:** Windows OS, VS Code

## 4. Analysis Document

### 4.1 Software Requirements Specification (SRS)
**Functional Requirements:**
1. **User Module:** Users can register, log in, and verify their accounts using an OTP sent via email. 
2. **Ride Module:** Verified drivers can publish ride details (route, date, time, seats, price).
3. **Search Module:** Users can search and filter rides based on source, destination, and date.
4. **Booking Module:** Passengers can book available seats on a ride. Automated email confirmations are sent to both parties.
5. **Review Module:** Passengers can submit a rating and review for completed rides.
6. **Admin Module:** Administrators can view and manage all users, active rides, and bookings.

**Non-Functional Requirements:**
* **Security:** User passwords must be securely hashed. 
* **Reliability:** Booking and cancellation processes must be handled transactionally to ensure seat count accuracy.
* **Usability:** The interface must be fully responsive for desktop and mobile devices.

### 4.2 Entity-Relationship (ER) Diagram Overview
* **Entities:** USERS, RIDES, BOOKINGS, REVIEWS.
* **Relationships:**
  * One USER (Driver) can publish Many RIDES (1:N).
  * One USER (Passenger) can make Many BOOKINGS (1:N).
  * One RIDE can have Many BOOKINGS (1:N).
  * One BOOKING generates strictly One REVIEW (1:1).
  * One USER receives Many REVIEWS and writes Many REVIEWS.

### 4.3 Data Flow Diagrams (DFD)
**Level 0 DFD (Context Diagram):**
* **Inputs:** Search queries, registration data, ride details, booking requests, and reviews from Users.
* **Outputs:** Ride search results, OTP emails, booking confirmations, and dashboard statistics sent back to Users and Admins.

**Level 1 DFD:**
1. **Authentication:** Validates user credentials against the database and maintains session states.
2. **Ride Management:** Processes published rides and handles search queries.
3. **Booking Verification:** Verifies seat availability, updates database, and triggers email notifications.
4. **Reporting:** Aggregates system metrics for the Admin dashboard.

### 4.4 Data Dictionary
* **USERS:** id (INT, PK), name (VARCHAR), email (VARCHAR, Unique), password (VARCHAR), role (ENUM), otp (VARCHAR), is_verified (TINYINT).
* **RIDES:** id (INT, PK), user_id (INT, FK), departure (VARCHAR), destination (VARCHAR), departure_date (DATE), departure_time (TIME), seats (INT), price (DECIMAL).
* **BOOKINGS:** id (INT, PK), ride_id (INT, FK), user_id (INT, FK), seats_booked (INT), status (ENUM).
* **REVIEWS:** id (INT, PK), booking_id (INT, FK), reviewer_id (INT, FK), driver_id (INT, FK), ride_id (INT, FK), rating (INT), comment (TEXT).

## 5. Design Document

### 5.1 Modularization Details
* **Auth Module:** Manages login, registration, and OTP verification (`login.php`, `register.php`, `verify.php`).
* **Core Module:** Handles ride creation, searching, booking, and cancellations (`search.php`, `publishride.php`, `book.php`).
* **User Support Module:** Displays user specific dashboards and handles reviews (`dashboard.php`, `review.php`).
* **Admin Module:** Central tracking and management interface (`admin_dashboard.php`).

### 5.2 Data Integrity and Constraints
* Primary Keys are enforced across all entities.
* Foreign Keys (`ON DELETE CASCADE`) maintain structural integrity among users, rides, and bookings.
* Database transactions enforce atomicity during seat allocation and deallocation to prevent concurrency issues.

### 5.3 Procedural Design
The system uses a Post-Redirect-Get (PRG) pattern for form submissions. Secure session management restricts access to protected application modules.

### 5.4 User Interface Design
The UI implements a clean, modern aesthetic utilizing responsive CSS Grid and Flexbox layouts. The application provides immediate visual feedback through dynamic modals and CSS animations.

## 6. Program Code (Detailed Algorithms)

### 6.1 Ride Search Algorithm
1. Retrieve `departure`, `destination`, and `date` inputs.
2. Formulate an SQL query applying `LIKE` conditions for the locations.
3. Apply filter: `seats > 0` and `departure_date >= CURDATE()`.
4. Perform an SQL `JOIN` on the `users` and `reviews` tables to calculate the driver's average rating.
5. Execute the query and render the returned array of available rides.

### 6.2 Secure Booking Algorithm
1. Validate active user session.
2. Read requested `ride_id` and passenger inputs.
3. Check database to ensure available `seats >= requested_seats`.
4. Begin MySQL Transaction.
5. Decrement available seats in the `rides` table.
6. Insert a new record into the `bookings` table.
7. Commit the Transaction.
8. Initialize SMTP mailer and send confirmation emails to the passenger and driver.

## 7. Testing & Validations

### 7.1 Unit Testing
* **Test Case 1:** User Registration Password Verification.
  * **Evaluation:** Confirmed that plain-text passwords are not saved; bcrypt hashing functions successfully. 
  * **Status:** Pass
* **Test Case 2:** SQL Injection Handling.
  * **Evaluation:** Evaluated login forms using boolean SQL injections. Submissions were neutralized securely. 
  * **Status:** Pass

### 7.2 Integration Testing
* **Test Case 1:** Booking updates and Notification hooks.
  * **Evaluation:** Tested if a booking safely decrements available seats while concurrently triggering PHPMailer workflows. 
  * **Status:** Pass
* **Test Case 2:** Review Constraints.
  * **Evaluation:** Assured a user cannot submit a review for an upcoming ride or a cancelled booking. 
  * **Status:** Pass

### 7.3 System Testing
* **Test Case 1:** End-to-End Application Flow.
  * **Evaluation:** Processed a complete cycle (Registration -> OTP -> List Ride -> Book -> Cancel -> System reflects restored seats). 
  * **Status:** Pass
* **Test Case 2:** Role-based Authorization.
  * **Evaluation:** General users were successfully blocked from accessing the administrator dashboard. 
  * **Status:** Pass

## 8. Input and Output Screens
* **Input Screens:** User Registration Form, Login Form, Search Filters, Publish Ride Form, Booking Confirmation Input, Review Submission.
* **Output Screens:** Available Rides List, User Booking Dashboard, Dynamic Driver Profile Details, Master Admin Dashboard.

## 9. Limitations of the Project
* **Geolocation Mapping:** Locations depend on string-based matching without true map route integration.
* **Offline Payments:** Transactions happen offline in cash rather than through a dedicated online payment gateway inside the app.
* **Synchronous Updates:** Real-time push notifications are omitted; alerts strictly utilize email delivery.

## 10. Future Application of the Project
* Integration of a secure online payment gateway (e.g., Stripe, Razorpay).
* Transformation into a cross-platform mobile application.
* Implementation of a live GPS vehicle tracking system.
* Incorporation of automated driver document verification utilizing AI and OCR capabilities.

## 11. Bibliography
* Visual Studio Code IDE Documentation
* PHP Official Documentation (php.net)
* MySQL Reference Manual (dev.mysql.com)
* PHPMailer Integration Guides (github.com/PHPMailer)
* Software Engineering methodologies for SDLC Documentation.
