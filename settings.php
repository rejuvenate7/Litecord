<?php
session_name("litecord");
session_start();


if (!isset($_SESSION['user_id'])) {
   header("Location: login-signup.php");
   exit(); // Ensure the script stops executing after redirect
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <title>User Settings</title>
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
      /* Additional styles for the settings page */
      .settings-container {
         background-color: #ffffff;
         border: 1px solid #dcdcdc;
         border-radius: 10px;
         padding: 20px;
         margin: 20px auto;
         box-sizing: border-box;
      }

      .profile-pic-section {
         display: flex;
         flex-direction: column;
         align-items: center;
         margin-bottom: 20px;
      }

      #profile-pic {
         width: 100px;
         height: 100px;
         border-radius: 50%;
         margin-bottom: 10px;
         object-fit: cover;
      }

      input[type="file"] {
         margin-bottom: 20px;
      }

      label {
         display: block;
         margin-top: 25px;
         margin-bottom: 5px;
         font-weight: bold;
         color: #98a0a4;
      }

      input[type="text"],
      input[type="password"] {
         width: 100%;
         padding: 10px;
         border: 1px solid #dcdcdc;
         border-radius: 5px;
         box-sizing: border-box;
      }

      .settings-buttons {
         margin-top: 20px;
      }

      .save {
         width: 100%;
         /* Matches input fields */
         background-color: #007bff;
         color: white;
         border: none;
         padding: 10px;
         border-radius: 5px;
         cursor: pointer;
      }

      .save:hover {
         background-color: #0069d9;
      }

      .cancel {
         background-color: #f8f4f4;
         border: 1px solid #dcdcdc;
         color: #5e5f5e;
      }

      .cancel:hover {
         background-color: #e9e9e9;
      }

      .password-message {
         text-align: center;
         margin-bottom: 15px;
         font-size: 16px;
         display: none;
      }

      .password-message.success {
         color: green;
      }

      .password-message.error {
         color: red;
      }
   </style>
</head>

<body>
   <div class="top-bar">
      <div class="logo">LITECORD</div>
      <div class="icons">
         <button id="help-button" class="bar-btn" onclick="back()">
            <i class="fa fa-arrow-circle-left"></i>
         </button>
      </div>

   </div>
   <div class="main-content">
      <div class="content">
         <div class="settings-container">
            <h2 style="text-align: center">Account Settings</h2>
            <div id="passwordMessage" class="password-message"></div>
            <div class="profile-pic-section">
               <img id="profile-pic" src="images/loading.gif" alt="Profile Picture" />
               <input type="file" id="upload-pic" accept="image/*" />
            </div>

            <button id="toggle-password-fields" class="save">Change Password</button>

            <div id="password-fields" style="display: none;">
               <label for="password">CURRENT PASSWORD</label>
               <input type="password" id="currentpassword" placeholder="Enter current password" />

               <label for="password">NEW PASSWORD</label>
               <input type="password" id="password" placeholder="Enter new password" />

               <label for="password">CONFIRM PASSWORD</label>
               <input type="password" id="confirmpassword" placeholder="Confirm new password" />
            </div>

            <div class="settings-buttons">
               <button id="save-settings" class="save">Save</button>
            </div>


         </div>
      </div>
   </div>
   <script>
      // load pfp on load
      document.addEventListener("DOMContentLoaded", async function() {
         const userId = <?php echo $_SESSION['user_id']; ?>;
         const profilePicUrl = await getProfilePicture(userId);
         document.getElementById("profile-pic").src = profilePicUrl;
      });

      // Profile picture upload preview
      document.getElementById("upload-pic").addEventListener("change", function(event) {
         const file = event.target.files[0];
         if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
               document.getElementById("profile-pic").src = e.target.result;
            };
            reader.readAsDataURL(file);
         }
      });

      document.getElementById("save-settings").addEventListener("click", async function(event) {
         event.preventDefault();

         const fileInput = document.getElementById("upload-pic");
         const currentPassword = document.getElementById("currentpassword").value.trim();
         const password = document.getElementById("password").value.trim();
         const confirmPassword = document.getElementById("confirmpassword").value.trim();

         if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const response = await uploadProfilePicture(file);

            if (response.status === "success") {
               location.reload(); // Refresh to see the new profile picture
            } else {
               alert("Error: " + response.message);
            }
         }

         const messageBox = document.getElementById("passwordMessage");

         // Password change logic
         if (password.length > 0 || confirmPassword.length > 0 || currentPassword.length > 0) {
            messageBox.style.display = "none";
            messageBox.textContent = "";
            messageBox.className = "password-message";

            if (password !== confirmPassword) {
               messageBox.textContent = "Passwords do not match!";
               messageBox.classList.add("error");
               messageBox.style.display = "block";
               return;
            }

            if (currentPassword === "") {
               messageBox.textContent = "Please enter your current password.";
               messageBox.classList.add("error");
               messageBox.style.display = "block";
               return;
            }

            const changeResult = await changePassword(currentPassword, password);

            if (changeResult.status === "success") {
               messageBox.textContent = "Password was changed successfully!";
               messageBox.classList.add("success");
               messageBox.style.display = "block";
               document.getElementById("currentpassword").value = "";
               document.getElementById("password").value = "";
               document.getElementById("confirmpassword").value = "";
            } else {
               messageBox.textContent = changeResult.message || "Failed to change password.";
               messageBox.classList.add("error");
               messageBox.style.display = "block";
            }
         }


      });

      document.addEventListener("DOMContentLoaded", () => {
         const toggleBtn = document.getElementById("toggle-password-fields");
         const passwordFields = document.getElementById("password-fields");

         toggleBtn.addEventListener("click", () => {
            if (passwordFields.style.display === "none") {
               passwordFields.style.display = "block";
               toggleBtn.textContent = "Hide Password Fields";
            } else {
               passwordFields.style.display = "none";
               toggleBtn.textContent = "Change Password";
            }
         });
      });


      function back() {
         window.location.href = 'index.php';
      }
   </script>
</body>

</html>