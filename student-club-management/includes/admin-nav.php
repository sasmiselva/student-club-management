<?php
/**
 * Administrator Sub-Navigation Menu
 * Student Club Management System
 */

$currentAdminFile = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-subnav">
  <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <ul class="admin-subnav-list">
      <li class="admin-subnav-item">
        <a href="<?= url('admin/dashboard.php') ?>" class="<?= $currentAdminFile === 'dashboard.php' ? 'active' : '' ?>">&#128202; Dashboard</a>
      </li>
      <li class="admin-subnav-item">
        <a href="<?= url('admin/manage-clubs.php') ?>" class="<?= in_array($currentAdminFile, ['manage-clubs.php', 'add-club.php', 'edit-club.php']) ? 'active' : '' ?>">&#127979; Clubs</a>
      </li>
      <li class="admin-subnav-item">
        <a href="<?= url('admin/manage-events.php') ?>" class="<?= in_array($currentAdminFile, ['manage-events.php', 'add-event.php', 'edit-event.php']) ? 'active' : '' ?>">&#128197; Events</a>
      </li>
      <li class="admin-subnav-item">
        <a href="<?= url('admin/manage-students.php') ?>" class="<?= $currentAdminFile === 'manage-students.php' ? 'active' : '' ?>">&#128100; Students</a>
      </li>
      <li class="admin-subnav-item">
        <a href="<?= url('admin/manage-memberships.php') ?>" class="<?= $currentAdminFile === 'manage-memberships.php' ? 'active' : '' ?>">&#128101; Memberships</a>
      </li>
      <li class="admin-subnav-item">
        <a href="<?= url('admin/manage-registrations.php') ?>" class="<?= $currentAdminFile === 'manage-registrations.php' ? 'active' : '' ?>">&#127915; Registrations</a>
      </li>
    </ul>

    <div style="display:flex; gap:8px;">
      <a href="<?= url('admin/add-club.php') ?>" class="btn btn-secondary btn-sm">+ Add Club</a>
      <a href="<?= url('admin/add-event.php') ?>" class="btn btn-primary btn-sm">+ Add Event</a>
    </div>
  </div>
</nav>
