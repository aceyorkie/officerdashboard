<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/Login.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="text_primary">
            <h1>
                Be Part of Something <span class="text_main">Bigger</span>
                and Unlock Your <span class="text_main">Potential</span>.
            </h1>
            <h2>
                Join ORGPORTAL and unlock a world of opportunities! Discover organizations,
                connect with like-minded individuals, and explore events tailored to you.
            </h2>
        </div>
        <div class="form-container">
            <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
            <h2>Adviser Login</h2>

            <form action="adviser_loginProcess.php" method="POST">
                <input type="text" name="id_no" placeholder="ID Number" required>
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
                <input type="submit" value="Login">
            </form>

            <div class="signup-link">
                Don't have an account? <a href="adviser_signup.php">Sign up here</a>
            </div>
        </div> 
    </div>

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
