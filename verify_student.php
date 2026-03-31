<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Verification</title>

    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- ✅ Use the Full jQuery Version (NOT Slim) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
        }
        .verification-wrapper {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        .btn-verify {
            background-color: #2F4B82;
            color: white;
            font-weight: bold;
        }
        .btn-verify:hover {
            background-color: #1D3B66;
        }
        .result-box {
            margin-top: 20px;
            padding: 15px;
            background: #e9ecef;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<!-- Include Header -->


<div class="container">
    <div class="verification-wrapper text-center">
        <h3 class="text-primary">Verify Student Details</h3>
        <p>Enter the Registration Number to verify details.</p>

        <input type="text" id="reg_no" class="form-control" placeholder="Enter Registration Number" required>
        <button class="btn btn-verify mt-3" id="verifyBtn">Verify</button>

        <div id="verificationResult" class="result-box mt-3" style="display: none;"></div>
    </div>
</div>

<!-- ✅ Updated JavaScript Fix -->
<script>
    $(document).ready(function() {
        $("#verifyBtn").click(function() {
            var regNo = $("#reg_no").val().trim();
            
            if (regNo === "") {
                alert("Please enter a valid Registration Number.");
                $("#verificationResult").hide().html("");
                return;
            }

            $.ajax({
                url: "verify_student_backend.php",
                type: "POST",
                data: { reg_no: regNo },
                dataType: "json",
                success: function(response) {
                    if (response.success) {
                        $("#verificationResult").html(`
                            <h5 class="text-success">Verification Successful</h5>
                            <p><strong>Student Name:</strong> ${response.name}</p>
                            <p><strong>Course:</strong> ${response.course}</p>
                            <p><strong>Address:</strong> ${response.address}</p>
                            <p><strong>Certificate Serial No:</strong> ${response.cert_serial}</p>
                            <p><strong>Valid Until:</strong> ${response.valid_until}</p>
                        `).fadeIn();
                    } else {
                        $("#verificationResult").html(`<h5 class="text-danger">${response.message}</h5>`).fadeIn();
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", error);
                    $("#verificationResult").html(`<h5 class="text-danger">Error fetching details. Please try again.</h5>`).fadeIn();
                }
            });
        });
    });
</script>

</body>
</html>
