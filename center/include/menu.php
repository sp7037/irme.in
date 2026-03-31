<style>
.sidebar {
    background-color: #44558E !important;
    -webkit-box-shadow: 0 .15rem 1.75rem 0 rgba(58,59,69,.15)!important;
    box-shadow: 0 .15rem 1.75rem 0 rgba(58,59,69,.15)!important;
    z-index: 0;
}    
.sidebar-light .nav-item.active .nav-link {
    color: #fff;
}
.sidebar-light .nav-item.active .nav-link i {
    color: #fff;
}
.sidebar-light .nav-item .nav-link {
    color: #fff;
}
.sidebar-light .nav-item .nav-link i {
    color: #fff;
}
.sidebar-light .nav-item .nav-link[data-toggle=collapse]::after {
    color: #fff;
}
.bg-white {
    background-color: #5666d6 !important;
}

.bg-white {
    background-color: #5666d6 !important;
}
.sidebar .nav-item .collapse .collapse-inner .collapse-item, .sidebar .nav-item .collapsing .collapse-inner .collapse-item {
 
   color: #fff;
   
}
.sidebar .nav-item .nav-link span {
    font-size: 0.80rem;
   
}

.sidebar .nav-item .collapse .collapse-inner .collapse-item, .sidebar .nav-item .collapsing .collapse-inner .collapse-item {
   
    color: #fff;
    font-size: 0.80rem;
}

.nav-item a:hover {
  background-color: #2C95B1 !important;
  color:#fff !important;
}
.sidebar .sidebar-brand .sidebar-brand-icon img {
    max-height: 3.8rem;
}
</style>

<ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">
      <a class="sidebar-brand d-flex align-items-center justify-content-center bg-gradient-info" href="dashboard.php">
        <div class="sidebar-brand-icon">
          <h3>IRME</h3>
        </div>
      
      </a>
      <hr class="sidebar-divider my-0">
      <li class="nav-item active">
        <a class="nav-link" href="dashboard.php">
          <i class="fas fa-fw fa-tachometer-alt"></i>
          <span>Dashboard</span></a>
      </li>
      <hr class="sidebar-divider">
      
      <li class="nav-item">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseBootstrap"
          aria-expanded="true" aria-controls="collapseBootstrap">
          <i class="far fa-fw fa-window-maximize"></i>
          <span>Profile</span>
        </a>
        <div id="collapseBootstrap" class="collapse" aria-labelledby="headingBootstrap" data-parent="#accordionSidebar">
          <div class="bg-white py-2 collapse-inner rounded">
            <a class="collapse-item" href="#">My Profile</a>
            <a class="collapse-item" href="change.php">Change Password</a>
            <a class="collapse-item" href="support.php">Help Desk </a>
          </div>
        </div>
      </li>
      <li class="nav-item">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseForm" aria-expanded="true"
          aria-controls="collapseForm">
          <i class="fab fa-fw fa-wpforms"></i>
          <span>Students</span>
        </a>
        <div id="collapseForm" class="collapse" aria-labelledby="headingForm" data-parent="#accordionSidebar">
          <div class="bg-white py-2 collapse-inner rounded">
            <a class="collapse-item" href="students.php">Students List</a>
          
          </div>
        </div>
      </li>
      
      
   <li class="nav-item">
        <a class="nav-link" target="_blank" href="https://irme.in/students.php">
          <i class="fas fa-fw fa-palette"></i>
          <span>Add Students</span>
        </a>
      </li> 
    </ul>