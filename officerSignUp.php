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
    <!-- <script>
        function redirectToPage(event) {
            event.preventDefault();
            var organization = document.getElementById("organization").value;
            
            if (organization === "GMITS") {
                window.location.href = "GMITSofficer.php";
            } else {
                event.target.submit();
            }
        }
    </script> -->
</head>
<body>
    <div class="form-container">
        <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
        <h2>Create Account</h2>
        <p class="form-subtitle">Fill in your details to join ORGPORTAL</p>

        <form action="officerSignupProcess.php" method="POST">

            <!-- ROW 1 -->
            <div class="form-row two">
                <input type="text" name="id_no" placeholder="ID Number" required>
                <select name="year" id="year" required>
                    <option value="">Year</option>
                    <option value="1ST">1ST</option>
                    <option value="2ND">2ND</option>
                    <option value="3RD">3RD</option>
                    <option value="4TH">4TH</option>
                </select>
            </div>

            <!-- ROW 2 -->
            <div class="form-row">
                <input type="text" name="name" placeholder="Full Name" required>
            </div>

            <!-- ROW 3 -->
            <div class="form-row two">
                <select name="department" id="department" required>
                    <option value="">Department</option>
                    <option value="Department of Accounting Education">Accounting Education</option>
                    <option value="Department of Art and Sciences">Art and Sciences</option>
                    <option value="Department of Business Administration">Business Administration</option>
                    <option value="Department of Hospitality Education">Hospitality Education</option>
                    <option value="Department of Criminal Justice Education">Criminal Justice</option>
                    <option value="Department of Teachers Education">Teachers Education</option>
                    <option value="Department of Technical Programs">Technical Programs</option>
                </select>

                <select name="course" id="course" required>
                    <option value="">Course</option>
                </select>
            </div>
            
            <!-- ROW 4 -->
            <div class="form-row two">
                <select name="position" id="position" required>
                    <option value="">Position</option>
                    <option value="President">President</option>
                    <option value="Vice-President">Vice-President</option>
                    <option value="Secretary">Secretary</option>
                </select>

                <select name="organization" id="organization" required>
                    <option value="">Organization</option>
                    <option value="No organization">No organization</option>
                </select>
            </div>

            <!-- ROW 5 -->
            <div class="form-row">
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