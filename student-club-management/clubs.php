<?php
/**
 * Club Listing Page - Single-Page Full Details View
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = "Explore Campus Clubs";

// Handle Join or Leave Action directly on this page
$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$targetClubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : (isset($_POST['club_id']) ? (int)$_POST['club_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0));

if (!empty($action) && $targetClubId > 0) {
    if (!isStudent()) {
        $_SESSION['redirect_after_login'] = url('clubs.php?action=join&club_id=' . $targetClubId . '#club-' . $targetClubId);
        setFlash('info', 'Please log in to your student account to join this club.');
        header('Location: ' . url('login.php'));
        exit;
    }

    $studentId = $_SESSION['user_id'];

    // Check if club exists
    $chkStmt = $pdo->prepare("SELECT club_name FROM clubs WHERE club_id = ?");
    $chkStmt->execute([$targetClubId]);
    $targetClub = $chkStmt->fetch();

    if ($targetClub) {
        $stmtCheck = $pdo->prepare("SELECT membership_id FROM club_members WHERE student_id = ? AND club_id = ? LIMIT 1");
        $stmtCheck->execute([$studentId, $targetClubId]);
        $alreadyMember = (bool)$stmtCheck->fetch();

        if ($action === 'join') {
            if ($alreadyMember) {
                setFlash('info', 'You are already an active member of ' . $targetClub['club_name'] . '.');
            } else {
                try {
                    $joinStmt = $pdo->prepare("INSERT INTO club_members (student_id, club_id, joined_at) VALUES (?, ?, NOW())");
                    $joinStmt->execute([$studentId, $targetClubId]);
                    setFlash('success', 'Congratulations! You have successfully joined ' . $targetClub['club_name'] . '. Welcome aboard!');
                } catch (PDOException $e) {
                    setFlash('error', 'Failed to join club. Duplicate registration prevented.');
                }
            }
        } elseif ($action === 'leave') {
            if ($alreadyMember) {
                try {
                    $leaveStmt = $pdo->prepare("DELETE FROM club_members WHERE student_id = ? AND club_id = ?");
                    $leaveStmt->execute([$studentId, $targetClubId]);
                    setFlash('info', 'You have left ' . $targetClub['club_name'] . '.');
                } catch (PDOException $e) {
                    setFlash('error', 'Failed to leave club.');
                }
            }
        }
    }
    header('Location: ' . url('clubs.php#club-' . $targetClubId));
    exit;
}

// Get search and category filters from GET parameters (server-side support)
$searchQuery = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? 'all');

try {
    // Distinct categories for filter dropdown
    $catStmt = $pdo->query("SELECT DISTINCT category FROM clubs ORDER BY category ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

    // Build query with optional filters
    $sql = "
        SELECT c.*, COUNT(m.membership_id) AS total_members 
        FROM clubs c 
        LEFT JOIN club_members m ON c.club_id = m.club_id 
    ";
    $params = [];
    $whereConditions = [];

    if (!empty($searchQuery)) {
        $whereConditions[] = "(c.club_name LIKE ? OR c.description LIKE ? OR c.faculty_coordinator LIKE ?)";
        $params[] = "%{$searchQuery}%";
        $params[] = "%{$searchQuery}%";
        $params[] = "%{$searchQuery}%";
    }

    if (!empty($categoryFilter) && $categoryFilter !== 'all') {
        $whereConditions[] = "c.category = ?";
        $params[] = $categoryFilter;
    }

    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(' AND ', $whereConditions);
    }

    $sql .= " GROUP BY c.club_id ORDER BY c.club_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $clubs = $stmt->fetchAll();

    // Fetch upcoming events grouped by club_id
    $eventsByClub = [];
    $evStmt = $pdo->query("
        SELECT * FROM events 
        WHERE event_date >= CURDATE() 
        ORDER BY event_date ASC, event_time ASC
    ");
    $rawEvents = $evStmt->fetchAll();
    foreach ($rawEvents as $ev) {
        $eventsByClub[$ev['club_id']][] = $ev;
    }
} catch (PDOException $e) {
    $clubs = [];
    $categories = [];
    $eventsByClub = [];
}

// Student joined clubs for UI badge
$myClubs = [];
if (isStudent()) {
    $stId = $_SESSION['user_id'];
    $stmtM = $pdo->prepare("SELECT club_id FROM club_members WHERE student_id = ?");
    $stmtM->execute([$stId]);
    $myClubs = $stmtM->fetchAll(PDO::FETCH_COLUMN);
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="section">
  <div class="container">
    <!-- Header Title -->
    <div class="section-title-wrap">
      <span class="section-subtitle">Student Organizations</span>
      <h1 class="section-title">Discover Campus Clubs &amp; Societies</h1>
      <p class="section-desc">Explore full society details, learn about objectives, browse activities, check upcoming events, and join clubs directly on this page.</p>
    </div>

    <?= renderFlash() ?>

    <!-- Search & Filter Toolbar -->
    <div class="filter-toolbar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
      <div style="display:flex; gap:14px; flex-wrap:wrap; flex:1; min-width:280px;">
        <div class="search-input-group" style="flex:1; min-width:220px;">
          <span class="search-icon">&#128269;</span>
          <input type="text" id="clubSearchInput" placeholder="Search clubs by name, keywords, or coordinator..." value="<?= sanitize($searchQuery) ?>">
        </div>

        <div class="filter-group">
          <label for="clubCategoryFilter" style="font-size:0.9rem; font-weight:600; color:var(--text-muted);">Category:</label>
          <select id="clubCategoryFilter" class="filter-select">
            <option value="all">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= sanitize($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= sanitize($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div style="display:flex; align-items:center; gap:10px;">
        <button type="button" id="toggleAllClubsBtn" class="btn btn-secondary btn-sm" title="Toggle full details for all clubs">
          <span id="toggleAllIcon">&#9650;</span> <span id="toggleAllText">Collapse All</span>
        </button>
      </div>
    </div>

    <!-- Expanded Single-Page Clubs List -->
    <div class="clubs-expanded-list" id="clubsGrid">
      <?php if (!empty($clubs)): ?>
        <?php foreach ($clubs as $club): ?>
          <?php 
            $cId = (int)$club['club_id'];
            $isJoined = in_array($cId, $myClubs);
            $logoUrl = upload_url('clubs', $club['logo']);
            $clubEvs = $eventsByClub[$cId] ?? [];
          ?>
          <article class="club-expanded-card club-card-item" 
                   id="club-<?= $cId ?>"
                   data-name="<?= sanitize($club['club_name']) ?>" 
                   data-category="<?= sanitize($club['category']) ?>" 
                   data-desc="<?= sanitize($club['description']) ?>"
                   data-faculty="<?= sanitize($club['faculty_coordinator']) ?>">
            
            <!-- Club Banner Header -->
            <div class="club-expanded-header">
              <div class="club-expanded-brand">
                <img src="<?= $logoUrl ?>" alt="<?= sanitize($club['club_name']) ?>" class="club-expanded-logo">
                <div class="club-expanded-title-wrap">
                  <h2>
                    <span><?= sanitize($club['club_name']) ?></span>
                    <span class="club-category-badge-inline"><?= sanitize($club['category']) ?></span>
                  </h2>
                  <div class="club-expanded-meta-inline">
                    <span>&#128101; <strong><?= (int)$club['total_members'] ?></strong> Active Members</span>
                    <span>&bull;</span>
                    <span>&#128100; Coordinator: <strong><?= sanitize($club['faculty_coordinator']) ?></strong></span>
                    <span>&bull;</span>
                    <span>&#128197; <strong><?= count($clubEvs) ?></strong> Upcoming Events</span>
                  </div>
                </div>
              </div>

              <!-- Top Action Controls -->
              <div class="club-expanded-actions">
                <?php if ($isJoined): ?>
                  <span class="badge badge-success" style="font-size:0.85rem; padding:7px 14px;">&#10003; Active Member</span>
                  <a href="<?= url('clubs.php?action=leave&club_id=' . $cId) ?>" 
                     class="btn btn-sm" 
                     onclick="return confirmAction('Are you sure you want to leave <?= addslashes(sanitize($club['club_name'])) ?>?');"
                     style="color: var(--danger); border: 1px solid var(--danger-border); background: var(--danger-bg);">Leave Club</a>
                <?php else: ?>
                  <a href="<?= url('clubs.php?action=join&club_id=' . $cId) ?>" class="btn btn-primary btn-sm">Join Club</a>
                <?php endif; ?>

                <button type="button" class="btn btn-outline-white btn-sm toggle-club-btn" data-target="club-body-<?= $cId ?>" title="Toggle Details">
                  <span class="toggle-icon">&#9650;</span> <span class="toggle-text">Collapse Details</span>
                </button>
              </div>
            </div>

            <!-- Full Expanded Details Body -->
            <div class="club-expanded-body" id="club-body-<?= $cId ?>">
              <!-- Main Left Column -->
              <div class="club-main-details">
                <!-- About Society -->
                <div class="club-detail-section">
                  <h3 class="club-detail-section-title">&#128214; About the Society</h3>
                  <p style="font-size: 1rem; line-height: 1.75; color: var(--text-main); margin: 0;">
                    <?= nl2br(sanitize($club['description'])) ?>
                  </p>
                </div>

                <!-- Objectives & Mission -->
                <?php if (!empty($club['objectives'])): ?>
                  <div class="club-detail-section">
                    <h3 class="club-detail-section-title">&#127919; Club Objectives &amp; Mission</h3>
                    <p style="line-height: 1.75; color: var(--text-main); margin: 0;">
                      <?= nl2br(sanitize($club['objectives'])) ?>
                    </p>
                  </div>
                <?php endif; ?>

                <!-- Activities & Workshops Conducted -->
                <?php if (!empty($club['activities'])): ?>
                  <div class="club-detail-section">
                    <h3 class="club-detail-section-title">&#128640; Activities &amp; Workshops Conducted</h3>
                    <p style="line-height: 1.75; color: var(--text-main); margin: 0;">
                      <?= nl2br(sanitize($club['activities'])) ?>
                    </p>
                  </div>
                <?php endif; ?>

                <!-- Upcoming Club Events -->
                <div class="club-detail-section">
                  <h3 class="club-detail-section-title">
                    &#128197; Upcoming Club Events 
                    <span style="font-size:0.85rem; font-weight:normal; color:var(--text-muted); margin-left:6px;">
                      (<?= count($clubEvs) ?> scheduled)
                    </span>
                  </h3>
                  <?php if (!empty($clubEvs)): ?>
                    <div class="club-events-compact-list">
                      <?php foreach ($clubEvs as $ev): ?>
                        <?php 
                          $evDate = strtotime($ev['event_date']);
                          $isDeadlinePassed = strtotime($ev['registration_deadline']) < time();
                        ?>
                        <div class="club-event-item">
                          <div>
                            <h4 style="margin: 0 0 4px 0; font-size: 0.95rem; color: var(--primary-navy);"><?= sanitize($ev['event_name']) ?></h4>
                            <div style="font-size: 0.82rem; color: var(--text-muted);">
                              <span>&#128197; <?= date('M d, Y', $evDate) ?> @ <?= date('g:i A', strtotime($ev['event_time'])) ?></span> &bull; 
                              <span>&#128205; <?= sanitize($ev['venue']) ?></span>
                            </div>
                          </div>
                          <div>
                            <?php if ($isDeadlinePassed): ?>
                              <span class="badge badge-danger">Registration Closed</span>
                            <?php else: ?>
                              <a href="<?= url('event-register.php?id=' . $ev['event_id']) ?>" class="btn btn-primary btn-sm">Register Now</a>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <p style="color: var(--text-muted); font-style: italic; font-size: 0.9rem; margin: 0;">No upcoming events currently scheduled for this club. Check back soon!</p>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Right Sidebar Column -->
              <div class="club-detail-sidebar">
                <!-- Membership Action Card -->
                <div class="club-sidebar-box" style="text-align: center; border-top: 4px solid var(--accent-blue);">
                  <h4 style="margin-bottom: 8px; font-size: 1.05rem; color: var(--primary-navy);">Society Membership</h4>
                  <?php if ($isJoined): ?>
                    <div class="alert alert-success" style="margin-bottom: 12px; font-size: 0.88rem; justify-content: center; padding: 10px;">
                      <span>&#10003;</span>
                      <span>You are an active member!</span>
                    </div>
                    <p style="font-size: 0.85rem; margin-bottom: 16px; color: var(--text-muted);">You are enrolled in all notifications and activities for this society.</p>
                    <a href="<?= url('clubs.php?action=leave&club_id=' . $cId) ?>" 
                       class="btn btn-secondary btn-block btn-sm" 
                       onclick="return confirmAction('Are you sure you want to leave <?= addslashes(sanitize($club['club_name'])) ?>?');"
                       style="color: var(--danger);">Leave Club</a>
                  <?php else: ?>
                    <p style="font-size: 0.88rem; margin-bottom: 16px; color: var(--text-muted);">Join to participate in weekly meetups, projects, hackathon teams, and exclusive club activities.</p>
                    <a href="<?= url('clubs.php?action=join&club_id=' . $cId) ?>" class="btn btn-primary btn-block btn-md">Join This Club</a>
                  <?php endif; ?>
                </div>

                <!-- Coordinator & Schedule Info -->
                <div class="club-sidebar-box">
                  <h4 style="margin-bottom: 14px; font-size: 1rem; color: var(--primary-navy);">&#9881; Society Information</h4>
                  <ul class="sidebar-list">
                    <li>
                      <strong>Category</strong>
                      <span><span class="badge badge-info"><?= sanitize($club['category']) ?></span></span>
                    </li>
                    <li>
                      <strong>Coordinator</strong>
                      <span><?= sanitize($club['faculty_coordinator']) ?></span>
                    </li>
                    <li>
                      <strong>Official Email</strong>
                      <a href="mailto:<?= sanitize($club['contact_email']) ?>"><?= sanitize($club['contact_email']) ?></a>
                    </li>
                    <li>
                      <strong>Schedule</strong>
                      <span><?= sanitize($club['meeting_info']) ?></span>
                    </li>
                    <li>
                      <strong>Members</strong>
                      <span><?= (int)$club['total_members'] ?> registered students</span>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Empty State for JS & Server Filter -->
    <div id="noClubsFound" class="empty-state" style="<?= empty($clubs) ? 'display:block;' : 'display:none;' ?> margin-top: 30px;">
      <div class="empty-state-icon">&#128269;</div>
      <h3>No Clubs Found</h3>
      <p>No student organizations matched your current search criteria. Try searching for a different keyword or category.</p>
      <a href="<?= url('clubs.php') ?>" class="btn btn-secondary">Reset Filters</a>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
