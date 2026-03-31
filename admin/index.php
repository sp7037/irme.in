<?php 
@ob_start();
@session_start();
include("include/config.php");
$error_msg=$nameerr=$passerr=$error='';

if(isset($_POST["login"]))
{
    if(empty($_POST['username']) || empty($_POST['password'])) {
        $error = "Username or Password is invalid";
    }
    else
    {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $username = stripslashes($username);
        $password = stripslashes($password);
        
        if(empty($username))
        {
            $nameerr = "please enter name";
        }
        elseif(empty($password))
        {
            $passerr = "please enter password";
        }
        else
        {
            // Using prepared statement for security
            if (!isset($conn) || !$conn) {
                $error_msg = "Database connection failed. Please check DB config and credentials.";
                goto login_done;
            }
            $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE username = ? AND password = ?");
            if (!$stmt) {
                $error_msg = "Login service temporarily unavailable.";
                goto login_done;
            }
            mysqli_stmt_bind_param($stmt, "ss", $username, $password);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $fetch_value = mysqli_fetch_array($result);
            $fetch_num = mysqli_num_rows($result);
            
            if($fetch_num == 1)
            {
                $adminid = $fetch_value['id'];
                $typeid = $fetch_value['type'];
                
                // Set session variables that dashboard expects
                $_SESSION['aid'] = $adminid;           // Keep original for backward compatibility
                $_SESSION['type'] = $typeid;           // Keep original for backward compatibility
                $_SESSION['userid'] = $adminid;        // What dashboard expects
                $_SESSION['username'] = $username;     // What dashboard expects
                
                // Clear any output buffer before redirect
                ob_clean();
                header("Location: dashboard.php");
                exit();
            }
            else
            {
                $error_msg = "Incorrect User Name Or Password";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
login_done:
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Login</title>
    <!-- Mobile Specific Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <!-- Font-->
    <link rel="stylesheet" type="text/css" href="css1/nunito-font.css">
    <!-- Main Style Css -->
    <link rel="stylesheet" href="css1/style.css"/>
</head>
<body class="form-v9" style="background:#705682;">
    <div class="page-content" style="background:#705682;">
        <div class="form-v9-content" style="background:#8080FF;margin: 50px;">
            <form class="form-detail" action="#" method="post">
               
            <p style="text-align:center; color:#ff0000"><?=$error_msg?></p>
                <h2>Admin Login</h2>
                <div class="form-row-total">
                    <div class="form-row">
                        <input type="text" name="username" id="username" class="input-text" placeholder="User Name" required>
                    </div>
                    <br>
                    <div class="form-row" style="position: relative;">
                        <input type="password" name="password" id="password" class="input-text" placeholder="Password" required>
                        <span id="togglePassword" style="
                            position: absolute; 
                            right: 10px; 
                            top: 50%; 
                            transform: translateY(-50%); 
                            cursor: pointer;
                        ">👁️</span>
                    </div>
                </div>
                <div class="form-row-last">
                    <input type="submit" name="login" class="register" value="Login">
                </div>
            </form>
        </div>
    </div>
    <script>
        const togglePassword = document.getElementById("togglePassword");
        const passwordField = document.getElementById("password");
        togglePassword.addEventListener("click", function () {
            const type = passwordField.type === "password" ? "text" : "password";
            passwordField.type = type;
            togglePassword.textContent = type === "password" ? "👁️" : "🙈";
        });
    </script>
</body>
</html>