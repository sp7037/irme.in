// Toggle council fields based on certificate type
function toggleCouncilFields() {
    var certificateType = document.getElementById('edit_certificate_type').value;
    var councilSection = document.getElementById('council_fields_section');
    
    if (certificateType === 'council') {
        councilSection.style.display = 'block';
        document.getElementById('edit_council_reg_no').required = true;
    } else {
        councilSection.style.display = 'none';
        document.getElementById('edit_council_reg_no').required = false;
        document.getElementById('edit_council_reg_no').value = '';
    }
}

// Edit certificate function
function editCertificate(certId) {
    // Show loading state
    $('#editCertificateModal').modal('show');
    $('#editCertificateForm')[0].reset();
    document.getElementById('edit_cert_id').value = certId;
    
    // Fetch certificate data via AJAX
    $.ajax({
        url: 'ajax/get_certificate_data.php',
        type: 'GET',
        data: { id: certId },
        dataType: 'json',
        success: function(data) {
            if (data.success) {
                var cert = data.certificate;
                
                // Populate form fields
                document.getElementById('edit_student_id').value = cert.student_id;
                document.getElementById('edit_course_id').value = cert.course_id;
                document.getElementById('edit_certificate_type').value = cert.certificate_type;
                document.getElementById('edit_session').value = cert.session || '';
                document.getElementById('edit_duration').value = cert.duration || '';
                document.getElementById('edit_issue_date').value = cert.issue_date;
                document.getElementById('edit_validity_date').value = cert.validity_date || '';
                document.getElementById('edit_certificate_serial_no').value = cert.certificate_serial_no || '';
                document.getElementById('edit_council_reg_no').value = cert.council_reg_no || '';
                
                // Toggle council fields
                toggleCouncilFields();
            } else {
                alert('Error loading certificate data: ' + (data.message || 'Unknown error'));
                $('#editCertificateModal').modal('hide');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            alert('Error loading certificate data. Please try again.');
            $('#editCertificateModal').modal('hide');
        }
    });
}

function deleteCertificate(certId, studentName) {
    if (confirm(`Are you sure you want to delete the certificate for ${studentName}?\n\nThis action cannot be undone.`)) {
        document.getElementById('deleteCertId').value = certId;
        document.getElementById('deleteForm').submit();
    }
}

function regenerateCertificate(certId) {
    if (confirm('Are you sure you want to regenerate this certificate?\n\nThis will update the issue date to today.')) {
        document.getElementById('regenerateCertId').value = certId;
        document.getElementById('regenerateForm').submit();
    }
}

// Document ready functions
$(document).ready(function() {
    // Handle Edit Certificate Form Submission
    $('#editCertificateForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        var submitBtn = $(this).find('button[type="submit"]');
        var originalText = submitBtn.html();
        
        // Show loading state
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Updating...');
        submitBtn.prop('disabled', true);
        
        // Submit form normally (not AJAX since we want page refresh)
        this.submit();
    });

    // Handle Completion Certificate Form Submission
    $('#completionCertificateForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        var submitBtn = $(this).find('button[type="submit"]');
        var originalText = submitBtn.html();
        
        // Show loading state
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Generating...');
        submitBtn.prop('disabled', true);
        
        $.ajax({
            url: 'ajax/generate_completion_certificate.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Completion certificate generated successfully!');
                    $('#addCertificateModal').modal('hide');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to generate certificate'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                alert('Error generating certificate. Please try again.');
            },
            complete: function() {
                submitBtn.html(originalText);
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Handle Council Certificate Form Submission
    $('#councilCertificateForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        var submitBtn = $(this).find('button[type="submit"]');
        var originalText = submitBtn.html();
        
        // Show loading state
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Generating...');
        submitBtn.prop('disabled', true);
        
        $.ajax({
            url: 'ajax/generate_council_certificate.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Council certificate generated successfully!');
                    $('#addCertificateModal').modal('hide');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to generate certificate'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                alert('Error generating certificate. Please try again.');
            },
            complete: function() {
                submitBtn.html(originalText);
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Reset forms when modals are closed
    $('#addCertificateModal').on('hidden.bs.modal', function() {
        $('#completionCertificateForm')[0].reset();
        $('#councilCertificateForm')[0].reset();
        $('.nav-tabs a[href="#completion-tab"]').tab('show');
    });

    $('#editCertificateModal').on('hidden.bs.modal', function() {
        $('#editCertificateForm')[0].reset();
    });

    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert').alert('close');
    }, 5000);
});