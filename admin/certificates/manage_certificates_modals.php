<!-- Add Certificate Modal -->
<div class="modal fade" id="addCertificateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle"></i> Add New Certificate
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Certificate Type Tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#completion-tab" role="tab">
                            <i class="fas fa-graduation-cap"></i> Completion Certificate
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#council-tab" role="tab">
                            <i class="fas fa-certificate"></i> Council Certificate
                        </a>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Completion Certificate Tab -->
                    <div class="tab-pane fade show active" id="completion-tab" role="tabpanel">
                        <div class="certificate-form">
                            <form id="completionCertificateForm">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-user"></i> Student</label>
                                            <select class="form-control" name="student_id" required>
                                                <option value="">Select Student</option>
                                                <?php while ($student = mysqli_fetch_assoc($studentsQuery)): ?>
                                                    <option value="<?= $student['id'] ?>">
                                                        <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['username']) ?>)
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-book"></i> Course</label>
                                            <select class="form-control" name="course_id" required>
                                                <option value="">Select Course</option>
                                                <?php 
                                                mysqli_data_seek($coursesForModal, 0);
                                                while ($course = mysqli_fetch_assoc($coursesForModal)): ?>
                                                    <option value="<?= $course['id'] ?>">
                                                        <?= htmlspecialchars($course['coursename']) ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar"></i> Session</label>
                                            <input type="text" class="form-control" name="session" required placeholder="e.g., 2024-2025">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-clock"></i> Duration</label>
                                            <input type="text" class="form-control" name="duration" required placeholder="e.g., 6 Months">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-alt"></i> Issue Date</label>
                                            <input type="date" class="form-control" name="issue_date" value="<?= date('Y-m-d') ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                            <input type="date" class="form-control" name="validity_date">
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-generate">
                                        <i class="fas fa-certificate"></i> Generate Completion Certificate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Council Certificate Tab -->
                    <div class="tab-pane fade" id="council-tab" role="tabpanel">
                        <div class="certificate-form">
                            <form id="councilCertificateForm">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-user"></i> Student</label>
                                            <select class="form-control" name="student_id" required>
                                                <option value="">Select Student</option>
                                                <?php 
                                                mysqli_data_seek($studentsQuery, 0);
                                                while ($student = mysqli_fetch_assoc($studentsQuery)): ?>
                                                    <option value="<?= $student['id'] ?>">
                                                        <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['username']) ?>)
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-book"></i> Course</label>
                                            <select class="form-control" name="course_id" required>
                                                <option value="">Select Course</option>
                                                <?php 
                                                mysqli_data_seek($coursesForModal, 0);
                                                while ($course = mysqli_fetch_assoc($coursesForModal)): ?>
                                                    <option value="<?= $course['id'] ?>">
                                                        <?= htmlspecialchars($course['coursename']) ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar"></i> Session</label>
                                            <input type="text" class="form-control" name="session" required placeholder="e.g., 2024-2025">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-clock"></i> Duration</label>
                                            <input type="text" class="form-control" name="duration" required placeholder="e.g., 6 Months">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-id-card"></i> Council Registration No</label>
                                            <input type="text" class="form-control" name="council_reg_no" required placeholder="Council Registration Number">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-certificate"></i> Certificate Serial No</label>
                                            <input type="text" class="form-control" name="certificate_serial_no" required placeholder="Certificate Serial Number">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-alt"></i> Issue Date</label>
                                            <input type="date" class="form-control" name="issue_date" value="<?= date('Y-m-d') ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                            <input type="date" class="form-control" name="validity_date">
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-generate">
                                        <i class="fas fa-certificate"></i> Generate Council Certificate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Certificate Modal -->
<div class="modal fade edit-modal" id="editCertificateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit"></i> Edit Certificate
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editCertificateForm" method="POST">
                    <input type="hidden" name="action" value="edit_certificate">
                    <input type="hidden" name="cert_id" id="edit_cert_id">
                    
                    <!-- Basic Information Section -->
                    <div class="edit-form-section">
                        <h6><i class="fas fa-info-circle"></i> Basic Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-user"></i> Student</label>
                                    <select class="form-control" name="student_id" id="edit_student_id" required>
                                        <option value="">Select Student</option>
                                        <?php 
                                        mysqli_data_seek($studentsQuery, 0);
                                        while ($student = mysqli_fetch_assoc($studentsQuery)): ?>
                                            <option value="<?= $student['id'] ?>">
                                                <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['username']) ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-book"></i> Course</label>
                                    <select class="form-control" name="course_id" id="edit_course_id" required>
                                        <option value="">Select Course</option>
                                        <?php 
                                        mysqli_data_seek($coursesForModal, 0);
                                        while ($course = mysqli_fetch_assoc($coursesForModal)): ?>
                                            <option value="<?= $course['id'] ?>">
                                                <?= htmlspecialchars($course['coursename']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Certificate Type</label>
                                    <select class="form-control" name="certificate_type" id="edit_certificate_type" required onchange="toggleCouncilFields()">
                                        <option value="completion">Completion Certificate</option>
                                        <option value="council">Council Certificate</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-certificate"></i> Certificate Serial No</label>
                                    <input type="text" class="form-control" name="certificate_serial_no" id="edit_certificate_serial_no" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Course Details Section -->
                    <div class="edit-form-section">
                        <h6><i class="fas fa-graduation-cap"></i> Course Details</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar"></i> Session</label>
                                    <input type="text" class="form-control" name="session" id="edit_session" required placeholder="e.g., 2024-2025">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-clock"></i> Duration</label>
                                    <input type="text" class="form-control" name="duration" id="edit_duration" required placeholder="e.g., 6 Months">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Council Certificate Fields -->
                    <div class="edit-form-section" id="council_fields_section" style="display: none;">
                        <h6><i class="fas fa-medal"></i> Council Registration Details</h6>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label><i class="fas fa-id-card"></i> Council Registration No</label>
                                    <input type="text" class="form-control" name="council_reg_no" id="edit_council_reg_no" placeholder="Council Registration Number">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Date Information Section -->
                    <div class="edit-form-section">
                        <h6><i class="fas fa-calendar-alt"></i> Date Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Issue Date</label>
                                    <input type="date" class="form-control" name="issue_date" id="edit_issue_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                    <input type="date" class="form-control" name="validity_date" id="edit_validity_date">
                                    <small class="form-text text-muted">Leave empty for lifetime validity</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-update">
                            <i class="fas fa-save"></i> Update Certificate
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Forms for Actions -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_certificate">
    <input type="hidden" name="cert_id" id="deleteCertId">
</form>

<form id="regenerateForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="regenerate_certificate">
    <input type="hidden" name="cert_id" id="regenerateCertId">
</form>