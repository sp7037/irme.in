<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// General admission must use the course enquiry form — this URL is telemedicine-center only.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && (string) ($_GET['context'] ?? '') !== 'telemedicine_center') {
    header('Location: enquiry.php', true, 302);
    exit;
}

$pageTitle = "Apply Now for Telemedicine Center | IRME Institute";
$pageDescription = "Apply to set up your own Telemedicine Center with IRME Institute. Fill out the application form and join the healthcare revolution today.";
include('include/head.php');
include('include/header.php');
include('process_telemedicine_aform.php'); // Include the PHP logic
?>
<body>
    <!-- Breadcrumb Navigation for Apply Now Page -->
<nav aria-label="breadcrumb" class="bg-light py-2">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="telemedicine.php">Telemedicine</a></li>
            <li class="breadcrumb-item"><a href="telemedicine_center.php">Open Telemedicine Center</a></li>
            <li class="breadcrumb-item active" aria-current="page">Apply Now</li>
        </ol>
    </div>
</nav>

<!-- Main Content -->
<!-- Form Section with Logo -->
<!-- Main Content -->
<section class="apply-now-form py-5">
    <div class="container">
        <div class="row">
            <!-- Form Section (60% Width) -->
            <div class="col-md-7">
                <!-- Logo Placement -->
                <div class="text-center mb-4">
                    <img src="images/logos/IRME_Telemedicine_Logo.webp" alt="IRME Telemedicine Logo" class="img-fluid" width="200" height="124" loading="lazy" style="max-width: 150px;">
                </div>
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Apply for Telemedicine Center</h2>
                        <form method="POST" onsubmit="return validateForm()">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name:</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="mobile" class="form-label">Mobile Number:</label>
                                <input type="tel" class="form-control" id="mobile" name="mobile" pattern="[0-9]{10}" required>
                            </div>
                            <div class="mb-3">
                                <label for="pin" class="form-label">PIN Code:</label>
                                <input type="text" class="form-control" id="pin" name="pin" pattern="[0-9]{6}" required>
                            </div>
                            <div class="mb-3">
                                <label for="state" class="form-label">State:</label>
                                <input type="text" class="form-control" id="state" name="state" readonly>
                                <small class="form-text text-muted">Auto-filled based on PIN</small>
                            </div>
                            <div class="mb-3">
                                <label for="district" class="form-label">District:</label>
                                <input type="text" class="form-control" id="district" name="district" readonly>
                                <small class="form-text text-muted">Auto-filled based on PIN</small>
                            </div>
                            <div class="mb-3">
                                <label for="village" class="form-label">Village/Town:</label>
                                <input type="text" class="form-control" id="village" name="village" required>
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">Full Address:</label>
                                <input type="text" class="form-control" id="address" name="address" required>
                            </div>
                            <div class="mb-3">
                                <label for="qualification" class="form-label">Qualification:</label>
                                <input type="text" class="form-control" id="qualification" name="qualification" required>
                            </div>
                            <div class="mb-3">
                                <label for="experience" class="form-label">Experience (if any):</label>
                                <input type="text" class="form-control" id="experience" name="experience">
                            </div>
                            <div class="mb-3">
                                <label for="remarks" class="form-label">Remarks:</label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Submit Application</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Section (40% Width) -->
            <div class="col-md-5">
                <!-- Instructions Section -->
                <div class="card shadow border-0 mb-4">
                    <div class="card-body">
                        <h3 class="card-title mb-3">Instructions for Applying</h3>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Ensure all the required fields are completed accurately.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Use a valid 10-digit mobile number for verification purposes.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Enter your PIN code to auto-populate state and district details.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Provide a detailed address and accurate information about your qualifications.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Double-check the form before submission to avoid errors.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Contact our support team if you encounter any issues while applying.</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Once the form is submitted successfully, we shall contact you within the next 24 hours for further process.</li>
                        </ul>
                        <p class="mt-3 text-muted">Note: Incomplete applications may be delayed or rejected.</p>
                    </div>
                </div>

                <!-- Documents Required Section -->
                <div class="card shadow border-0">
                    <div class="card-body">
                        <h3 class="card-title mb-3">Documents Required</h3>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Proof of Identity (e.g., Aadhaar Card, Passport, Voter ID)</li>
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Proof of Address (e.g., Utility Bill, Rent Agreement, Aadhaar Card)</li>
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Educational Certificates (for verification of qualifications)</li>
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Experience Certificates (if any, for previous relevant experience)</li>
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Passport-Sized Photographs (recent, in color)</li>
                            <li class="mb-2"><i class="bi bi-file-earmark-text text-primary"></i> Any Other Relevant Documents (as requested by the institute)</li>
                        </ul>
                        <p class="mt-3 text-muted">Note: Keep scanned copies ready for quicker processing after submission.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Include Footer -->
<?php include('include/footer.php'); ?>

<!-- JavaScript for Form Validation and Address Handling -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const pinInput = document.getElementById('pin');
        const stateInput = document.getElementById('state');
        const districtInput = document.getElementById('district');

        // Fetch district and state data when a valid PIN code is entered
        pinInput.addEventListener('blur', function() {
            const enteredPin = pinInput.value.trim();

            if (/^\d{6}$/.test(enteredPin)) { // Validate if the PIN code is 6 digits
                fetch(`https://api.postalpincode.in/pincode/${enteredPin}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data[0].Status === "Success") {
                            const postOffices = data[0].PostOffice;
                            const district = postOffices[0].District;
                            const state = postOffices[0].State;

                            // Auto-populate state and district fields
                            stateInput.value = state;
                            districtInput.value = district;
                        } else {
                            alert("Invalid PIN code or no data available for the given PIN.");
                            stateInput.value = "";
                            districtInput.value = "";
                        }
                    })
                    .catch(error => {
                        console.error("Error fetching district data:", error);
                        alert("Failed to fetch district data. Please try again.");
                        stateInput.value = "";
                        districtInput.value = "";
                    });
            } else {
                alert("Please enter a valid 6-digit PIN code.");
                stateInput.value = "";
                districtInput.value = "";
            }
        });
    });

    function validateForm() {
        const name = document.getElementById('name').value.trim();
        const mobile = document.getElementById('mobile').value.trim();
        const pin = document.getElementById('pin').value.trim();

        if (name === "" || mobile === "" || pin === "") {
            alert("Please fill out all required fields.");
            return false;
        }

        if (!/^\d{10}$/.test(mobile)) {
            alert("Please enter a valid 10-digit mobile number.");
            return false;
        }

        if (!/^\d{6}$/.test(pin)) {
            alert("Please enter a valid 6-digit PIN code.");
            return false;
        }

        return true;
    }
</script>
</body>
</html>
