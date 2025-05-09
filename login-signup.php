<?php
session_name("litecord");
session_start();  // Start session at the very beginning
?>
<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8" />
   <title>Login / Signup</title>
   <link rel="icon" type="image/x-icon" href="images/icon.ico">
   <link rel="stylesheet" href="icons/font-awesome-4.7.0/css/font-awesome.min.css" />
   <link rel="stylesheet" href="css/main.css" />
   <link rel="preconnect" href="https://fonts.googleapis.com" />
   <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
   <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Source+Sans+3:ital,wght@0,200..900;1,200..900&display=swap"
      rel="stylesheet" />
   <script src="js/utils.js"></script>
   <style>
      body {
         background-color: #f1f1f0;
         display: flex;
         justify-content: center;
         align-items: center;
         height: 90vh;
         margin: 0;
      }

      label {
         display: block;
         margin-top: 15px;
         margin-bottom: 5px;
         font-weight: bold;
         color: #98a0a4;
      }

      .container {
         background-color: white;
         border: 1px solid #dcdcdc;
         padding: 30px;
         border-radius: 8px;
         width: 300px;
         text-align: center;
         transition: all 0.3s;
      }

      .form-group {
         margin-bottom: 15px;
      }

      .form-group label {
         display: block;
         margin-bottom: 5px;
         text-align: left;
      }

      .form-group input {
         width: 100%;
         padding: 10px;
         border: 1px solid #ddd;
         border-radius: 4px;
         box-sizing: border-box;
      }

      .button {
         width: 100%;
         padding: 10px;
         background-color: #007bff;
         color: white;
         border: none;
         border-radius: 4px;
         cursor: pointer;
         transition: background-color 0.3s;
      }

      .button:hover {
         background-color: #0056b3;
      }

      .toggle-link {
         margin-top: 15px;
         color: #007bff;
         cursor: pointer;
         text-decoration: underline;
      }

      .toggle-link:hover {
         color: #0056b3;
      }

      .error-message {
         color: red;
         margin-bottom: 15px;
         font-size: 16px;
         display: none;
      }

      /* Initially hide signup form */
      #signupForm {
         display: none;
      }

      .logo {
         font-optical-sizing: auto;
         font-size: 50px;
         color: #799ef5;
         font-weight: 800;
         font-style: normal;
         padding: 15px;
      }
   </style>
</head>

<body>
   <div class="logo">LITECORD</div>
   <div class="container">
      <!-- Login Form -->
      <div id="loginForm">
         <h2>Login</h2>
         <div id="loginError" class="error-message">Invalid username or password</div>
         <form id="loginFormSubmit">
            <div class="form-group">
               <label for="loginUsername">USERNAME</label>
               <input type="text" id="loginUsername" name="username" required />
            </div>
            <div class="form-group">
               <label for="loginPassword">PASSWORD</label>
               <input type="password" id="loginPassword" name="password" required />
            </div>
            <button type="submit" class="button">Log In</button>
         </form>
         <p class="toggle-link" onclick="toggleForm()">Don't have an account? Sign Up</p>
      </div>

      <!-- Signup Form -->
      <div id="signupForm">
         <h2>Sign Up</h2>
         <div id="signupError" class="error-message">Passwords do not match</div>
         <form id="signupFormSubmit">
            <div class="form-group">
               <label for="signupUsername">USERNAME</label>
               <input type="text" id="signupUsername" name="username" required />
            </div>
            <div class="form-group">
               <label for="signupPassword">PASSWORD</label>
               <input type="password" id="signupPassword" name="password" required />
            </div>
            <div class="form-group">
               <label for="confirmPassword">CONFIRM PASSWORD</label>
               <input type="password" id="confirmPassword" name="confirmPassword" required />
            </div>
            <button type="submit" class="button">Sign Up</button>
         </form>
         <p class="toggle-link" onclick="toggleForm()">Already have an account? Log In</p>
      </div>
   </div>

   <script>
      // Login Form Submission
      document.getElementById("loginFormSubmit").addEventListener("submit", async function(e) {
         e.preventDefault();

         // Capture login inputs
         const username = document.getElementById("loginUsername").value;
         const password = document.getElementById("loginPassword").value;
         const loginError = document.getElementById("loginError");

         // Send login request to PHP script
         try {
            const response = await fetch('php/login.php', {
               method: 'POST',
               headers: {
                  'Content-Type': 'application/json'
               },
               body: JSON.stringify({
                  username,
                  password
               })
            });

            const data = await response.json();

            if (data.status === "success") {
               window.location.href = "index.php"; // Redirect on success
            } else {
               loginError.textContent = data.message; // Show error message
               loginError.style.color = "red";
               loginError.style.display = "block";
            }
         } catch (error) {
            loginError.textContent = "An error occurred. Please try again.";
            loginError.style.color = "red";
            loginError.style.display = "block";
         }
      });


      // Signup Form Submission
      document.getElementById("signupFormSubmit").addEventListener("submit", async function(e) {
         e.preventDefault();

         // Capture signup inputs
         const username = document.getElementById("signupUsername").value;
         const password = document.getElementById("signupPassword").value;
         const confirmPassword = document.getElementById("confirmPassword").value;
         const signupError = document.getElementById("signupError");

         // Validate inputs
         if (password !== confirmPassword) {
            signupError.textContent = "Passwords do not match";
            signupError.style.display = "block";
            return;
         }
         try {
            await registerUser(username, password, "images/default2.jpg");
            // Send login request to PHP script
            try {
               const response = await fetch('php/login.php', {
                  method: 'POST',
                  headers: {
                     'Content-Type': 'application/json'
                  },
                  body: JSON.stringify({
                     username,
                     password
                  })
               });

               const data = await response.json();

               if (data.status === "success") {
                  window.location.href = "index.php"; // Redirect on success
               } else {
                  signupError.textContent = data.message; // Show error message
                  signupError.style.color = "red";
                  signupError.style.display = "block";
               }
            } catch (error) {
               signupError.textContent = "An error occurred. Please try again.";
               signupError.style.color = "red";
               signupError.style.display = "block";
            }
         } catch (error) {
            signupError.textContent = "Username already exists.";
            signupError.style.color = "red";
            signupError.style.display = "block";
         }
      });

      // Existing toggle form function remains the same
      function toggleForm() {
         const loginForm = document.getElementById("loginForm");
         const signupForm = document.getElementById("signupForm");
         const loginError = document.getElementById("loginError");
         const signupError = document.getElementById("signupError");

         // Reset error messages
         loginError.style.display = "none";
         signupError.style.display = "none";

         if (loginForm.style.display === "none") {
            loginForm.style.display = "block";
            signupForm.style.display = "none";
         } else {
            loginForm.style.display = "none";
            signupForm.style.display = "block";
         }
      }
   </script>
</body>

</html>