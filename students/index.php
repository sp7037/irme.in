<?php 

include_once("include/config.php");
if($_SESSION['username'] != '')
{
    //header("location:dashboard.php");
}

if(isset($_POST['login']))
{
    $username=mysqli_real_escape_string($conn,trim($_POST['username']));
    $user_strip=stripcslashes($username);
    $pass=mysqli_real_escape_string($conn,trim($_POST['password']));
    $pass_strip=stripslashes($pass);
    if(empty($username)){$usernameerr = "Please Enter UserName And Email";}
    elseif(empty($pass)){$passerr="Please Enter Password";}
    else
    {

        $query = "select * from students where (username='".$user_strip."') and password='".$pass_strip."' and status=1";
    //    echo "$query"; exit;
        $final_query=mysqli_query($conn,$query);
        $fetch_data=mysqli_fetch_array($final_query,MYSQLI_ASSOC);
        $data=mysqli_num_rows($final_query);
        if($data==1)
        {
           
            
            $uid=$fetch_data['id'];
            $_SESSION['userid']=$uid;
            $_SESSION['username']=$fetch_data['username'];
            $_SESSION['name']=$fetch_data['fullname'];
            $_SESSION['active']=$fetch_data['active'];
            header("location:dashboard.php");
            }
            else
            {
            $msg="Username or Password Invalid Or Not Active By Admin";
            //echo "<script>alert('Username or Password Invalid');</script>";
            }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>IRME-Student Login</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <style>
a {
    color: #a2191f;
    text-decoration: none;
    background-color: transparent;
}
a:hover {
    color: skyblue;
    text-decoration: none;
    background-color: transparent;
}
.red{
    color: red;
}
.white{
    color: #fff;
}
.yellow{
    color: yellow;
}
.skyblue{
    color: skyblue;
}
.text-gray-900 {
    color: #fff !important;
}

.custom-control-label {
    position: relative;
    margin-bottom: 0;
    vertical-align: top;
    color: #fff;
}
.bg-gradient-primary {
    background-color: #2368D6;
}

</style>
</head>

<body class="bg-gradient-primary">
  <!-- Login Content -->
  <div class="container-login" >
    <div class="row justify-content-center">
      <div class="col-xl-10 col-lg-12 col-md-12">
        <div class="card shadow-sm my-5 bg-gradient-primary">
          <div class="card-body p-0">
            <div class="row">
                
              <div class="col-lg-12">
                
                <div class="login-form">
                 
                  <div class="text-center">
                      
                    <h1 class="h4 text-gray-900 mb-4">Students Login</h1>
                  </div>
                  <form class="user" method="post">
                    <div class="form-group">
                      <input type="text" class="form-control" id="username" name="username" aria-describedby="emailHelp"
                        placeholder="Enter Username">
                    </div>
                    <div class="form-group">
                      <input type="password" class="form-control" id="password" name="password" placeholder="Enter Password">
                    </div>
                    <div class="form-group">
                      <div class="custom-control custom-checkbox small" style="line-height: 1.5rem;">
                        <input type="checkbox" class="custom-control-input" id="customCheck">
                        <label class="custom-control-label" for="customCheck">Remember
                          Me</label>
                      </div>
                    </div>
                    <div class="form-group">
                      <input type="submit" name="login" value="Login" class="btn btn-success  btn-block">
                    </div>
                    <hr>
                    
                  </form>
                  
                  <div class="text-center">
                    <a class="font-weight-bold small yellow" href="forget.php">Forgot Password!</a>
                  </div>
                  <div class="text-center">
                    <a class="font-weight-bold small skyblue" href="../">Home</a>
                  </div>
                  <?php if(isset($msg)){?>
                  <div class="text-center">
                    <a class="font-weight-bold small red" href="register.php"><?=$msg;?></a>
                  </div>
                  <?php }?>
                  <div class="text-center">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Login Content -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
</body>

</html>