<?php
$conn = new mysqli("localhost", "root", "", "orgportal");
if ($conn->connect_error) {
    die("DB connection failed");
}

/* Academic Organizations */
$academicOrgs = [];
$acadSql = "SELECT org_code, org_name, org_course FROM dtp_organization WHERE org_status = 'approved'";
$acadResult = $conn->query($acadSql);
while ($row = $acadResult->fetch_assoc()) {
    $academicOrgs[] = $row;
}

/* Non-Academic Organizations */
$nonAcadOrgs = [];
$nonSql = "SELECT org_code, org_name FROM nonacad_organization WHERE org_status = 'approved'";
$nonResult = $conn->query($nonSql);
while ($row = $nonResult->fetch_assoc()) {
    $nonAcadOrgs[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sign Up</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/signup.css">
</head>
<body>
    <div class="form-container">
        <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
        <h2>Create Account</h2>
        <p class="form-subtitle">Fill in your details to join ORGPORTAL</p>

        <form action="adviser_signupProcess.php" method="POST">

            <label for="id_no">ID No.:</label>
            <input type="text" name="id_no" id="id_no" required>
            
            <label for="name">Name:</label>
            <input type="text" name="name" id="name" required>

            <label for="department">Department:</label>
            <select name="department" id="department" required>
                <option value="">Select Department</option>
                <option value="Department of Accounting Education">Department of Accounting Education</option>
                <option value="Department of Art and Sciences">Department of Art and Sciences</option>
                <option value="Department of Business Administration">Department of Business Administration</option>
                <option value="Department of Hospitality Education">Department of Hospitality Education</option>
                <option value="Department of Criminal Justice Education">Department of Criminal Justice Education</option>
                <option value="Department of Teachers Education">Department of Teachers Education</option>
                <option value="Department of Technical Programs">Department of Technical Programs</option>
            </select>

            <label for="course">Course:</label>
            <select name="course" id="course" required>
                <option value="">Select Course</option>
            </select>
            
            <label for="organization">Organization:</label>
            <select name="organization" id="organization" required>
                <option value="">Select Organization</option>
                <option value="No organization">No organization</option>
            </select>
            
            <label for="password">Password:</label>
            <div class="password-wrapper">
                    <input type="password" name="password" id="password" placeholder="Password" required>
                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Show password"
                    >
                        <!-- Eye Icon -->
                        <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 12C1 12 5 5 12 5C19 5 23 12 23 12C23 12 19 19 12 19C5 19 1 12 1 12Z"
                                stroke="currentColor" stroke-width="2" />
                            <circle cx="12" cy="12" r="3"
                                    stroke="currentColor" stroke-width="2" />
                        </svg>
                    </button>
                </div>
            
            <input type="submit" value="Sign Up">
        </form>
    </div>

    <script>
        const academicOrganizations = <?php echo json_encode($academicOrgs); ?>;
        const nonAcademicOrganizations = <?php echo json_encode($nonAcadOrgs); ?>;
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const departmentCourses = {
                "Department of Technical Programs": [
                    "BS IN INFORMATION TECHNOLOGY",
                    "BS IN COMPUTER ENGINEERING"
                ],
                "Department of Accounting Education": [
                    "BS IN ACCOUNTANCY",
                    "BS IN INTERNAL AUDITING",
                    "BS IN MANAGEMENT ACCOUNTING"
                ],
                "Department of Art and Sciences": [
                    "BS IN PSYCHOLOGY",
                    "BS IN SOCIAL WORK",
                    "BA IN POLITICAL SCIENCE",
                    "BA IN COMMUNICATION"
                ],
                "Department of Business Administration": [
                    "BS IN BUSINESS ADMINISTRATION - FINANCIAL MANAGEMENT",
                    "BS IN BUSINESS ADMINISTRATION - HUMAN RESOURCE MANAGEMENT",
                    "BS IN BUSINESS ADMINISTRATION - MARKETING MANAGEMENT"
                ],
                "Department of Hospitality Education": [
                    "BS IN TOURISM MANAGEMENT"
                ],
                "Department of Criminal Justice Education": [
                    "BS IN CRIMINOLOGY"
                ],
                "Department of Teachers Education":[
                    "BACHELOR IN ELEMENTARY EDUCATION",
                    "BACHELOR IN SPECIAL NEEDS EDUCATION MAJOR IN ELEMENTARY SCHOOL TEACHING",
                    "BACHELOR OF PHYSICAL EDUCATION",
                    "BACHELOR OF SECONDARY EDUCATION - SCIENCE",
                    "BACHELOR OF SECONDARY EDUCATION - ENGLISH",
                    "BACHELOR OF SECONDARY EDUCATION - FILIPINO",
                    "BACHELOR OF SECONDARY EDUCATION - SOCIAL STUDIES",
                    "BACHELOR OF SECONDARY EDUCATION - MATHEMATICS",
                    "BACHELOR OF TECHNICAL VOCATIONAL TEACHER EDUCATION - FOOD SERVICE",
                    "BACHELOR OF TECHNICAL VOCATIONAL TEACHER EDUCATION - AUTOMOTIVE TECHNOLOGY"
                ]
            };
    
            // Department → Courses
            document.getElementById("department").addEventListener("change", function() {
                const dept = this.value;
                const courseDropdown = document.getElementById("course");

                courseDropdown.innerHTML = '<option value="">Select Course</option>';

                if (departmentCourses[dept]) {
                    departmentCourses[dept].forEach(course => {
                        let opt = document.createElement("option");
                        opt.value = course;
                        opt.textContent = course;
                        courseDropdown.appendChild(opt);
                    });
                }
            });

            function loadNonAcademicOrganizations() {
                const orgDropdown = document.getElementById("organization");

                orgDropdown.innerHTML = `
                    <option value="">Select Organization</option>
                    <option value="No organization">No organization</option>
                `;

                if (nonAcademicOrganizations.length > 0) {
                    const label = document.createElement("option");
                    label.textContent = "── NON-ACADEMIC ORGANIZATIONS ──";
                    label.disabled = true;
                    orgDropdown.appendChild(label);

                    nonAcademicOrganizations.forEach(org => {
                        const opt = document.createElement("option");
                        opt.value = org.org_code;      // stored
                        opt.textContent = org.org_name; // displayed
                        orgDropdown.appendChild(opt);
                    });
                }
            }

            loadNonAcademicOrganizations();

            // NEW: Course → Organizations
            document.getElementById("course").addEventListener("change", function () {
                const course = this.value;
                const orgDropdown = document.getElementById("organization");

                // RESET dropdown but KEEP non-academic orgs
                loadNonAcademicOrganizations();

                if (!course) return; // safety

                /* ACADEMIC ORGANIZATIONS (FILTERED BY COURSE) */
                const filteredAcad = academicOrganizations.filter(
                    o => o.org_course === course
                );

                if (filteredAcad.length > 0) {
                    const acadLabel = document.createElement("option");
                    acadLabel.textContent = "── ACADEMIC ORGANIZATIONS ──";
                    acadLabel.disabled = true;
                    orgDropdown.appendChild(acadLabel);

                    filteredAcad.forEach(o => {
                        const opt = document.createElement("option");
                        opt.value = o.org_code;      // ✅ STORED VALUE
                        opt.textContent = o.org_name; // ✅ DISPLAYED TEXT
                        orgDropdown.appendChild(opt);
                    });
                }
            });
        });
    </script>

    <script>
        function togglePassword() {
        const password = document.getElementById("password");
        const eyeIcon = document.getElementById("eyeIcon");
        const toggleBtn = document.querySelector(".toggle-password");

        if (password.type === "password") {
            password.type = "text";
            toggleBtn.setAttribute("aria-label", "Hide password");

            eyeIcon.innerHTML = `
                <path d="M3 3L21 21"
                      stroke="currentColor"
                      stroke-width="2" />
                <path d="M1 12C1 12 5 5 12 5C14.5 5 16.7 5.9 18.5 7.1"
                      stroke="currentColor"
                      stroke-width="2" />
                <path d="M23 12C23 12 19 19 12 19C9.5 19 7.3 18.1 5.5 16.9"
                      stroke="currentColor"
                      stroke-width="2" />
            `;
        } else {
            password.type = "password";
            toggleBtn.setAttribute("aria-label", "Show password");

            eyeIcon.innerHTML = `
                <path d="M1 12C1 12 5 5 12 5C19 5 23 12 23 12C23 12 19 19 12 19C5 19 1 12 1 12Z"
                      stroke="currentColor"
                      stroke-width="2" />
                <circle cx="12" cy="12" r="3"
                        stroke="currentColor"
                        stroke-width="2" />
            `;
        }
    }
    </script>
</body>
</html>
