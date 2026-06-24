<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .container {
            text-align: center;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
        }

        #logo {
            max-width: 100px;
            margin-bottom:auto;
        }

        button {
            background-color: #dc3545;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #c82333;
        }

        .success-message {
            color: #28a745;
            font-weight: bold;
            margin-top: 20px;
            display: none;
        }

        form {
            margin-top: 20px;
        }

        input {
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            margin-right: 10px;
        }
    </style>
</head>
<body>

<div class="container">
    <img id="logo" src="https://grofery.in/logos/Grofery_logo.png" alt="Logo">
    <!--<img id="logo" src="images/website/1763099304.jpeg" alt="Logo">-->
    <h1>Delete Your Account</h1>
    <p>Are you sure you want to delete your account? This action cannot be undone.</p>
    
    <form id="deleteForm">
        <label for="mobileNumber">Enter your mobile number:</label>
        <input type="text" id="mobileNumber" name="mobileNumber" required>
        <button type="button" onclick="deleteAccount()">Delete My Account</button>
    </form>

    <div id="successMessage" class="success-message">Account deleted successfully!</div>
</div>

<script>
    function deleteAccount() {
        // In a real scenario, this function would typically involve an AJAX request to a server
        // to handle the account deletion based on the provided mobile number.
        // For the sake of simplicity, we'll just show the success message here.

        // Display the success message
        var successMessage = document.getElementById("successMessage");
        successMessage.style.display = "block";
    }
</script>

</body>
</html>