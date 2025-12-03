<nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <h3>Yobe AGILE MIS</h3>
    </div>

    <ul class="list-unstyled components">
        <li class="active">
            <a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        </li>
        <li>
            <a href="enrollment-report.php"><i class="bi bi-file-text"></i> Enrollment Report</a>
        </li>
        <li>
            <a href="enrollment-management.php"><i class="bi bi-people"></i> Enrollment Management</a>
        </li>
        <li>
            <a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a>
        </li>
        <li>
            <a href="atm-id-cards.php"><i class="bi bi-credit-card"></i> ATM & ID Cards Distribution</a>
        </li>
        <li>
            <a href="#paymentSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="bi bi-cash"></i> Payment
            </a>
            <ul class="collapse list-unstyled" id="paymentSubmenu">
                <li>
                    <a href="fee-template.php">Fee Template Manager</a>
                </li>
                <li>
                    <a href="create-schedule.php">Create Schedule</a>
                </li>
                <li>
                    <a href="manage-draft-payment.php">Manage Draft Payment Schedule</a>
                </li>
            </ul>
        </li>
        <li>
            <a href="user-management.php"><i class="bi bi-person-gear"></i> User Management</a>
        </li>
        <li>
            <a href="audit-trail.php"><i class="bi bi-journal-text"></i> Users Audit Trail</a>
        </li>
        <li>
            <a href="#settingsSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="bi bi-gear"></i> Settings
            </a>
            <ul class="collapse list-unstyled" id="settingsSubmenu">
            <li>
                    <a href="roles-management.php">Roles Management</a>
                </li>   
            <li>
                    <a href="academic-session.php">Academic Session</a>
                </li>
                <li>
                    <a href="manage-cohort.php">Manage Cohort</a>
                </li>
                <li>
                    <a href="manage-beneficiaries.php">Manage Beneficiaries</a>
                </li>
                <li>
                    <a href="download-id-cards.php">Download Beneficiaries ID Card</a>
                </li>
               
            </ul>
        </li>
    </ul>
    <div class="sidebar-footer">
        <a href="logout.php" class="btn btn-danger w-100">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>