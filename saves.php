<?php
$page_title = 'Saved Pins';
include 'includes/header.php';
checkLogin();

$user_id = $_SESSION['user_id'];
$query = "SELECT p.*, u.username, u.profile_image 
          FROM pins p 
          JOIN users u ON p.user_id = u.id
          JOIN saves s ON p.id = s.pin_id
          WHERE s.user_id = $user_id
          ORDER BY s.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<div class="main-content">
    <h1 style="margin-bottom: 32px;">Saved Pins</h1>
    
    <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="masonry-grid">
            <?php while ($pin = mysqli_fetch_assoc($result)): ?>
                <div class="pin-card" data-pin-id="<?php echo $pin['id']; ?>" onclick="window.location='pin.php?id=<?php echo $pin['id']; ?>'">
                    <?php 
                        $img_src = (strpos($pin['image_url'], 'http') === 0) 
                            ? htmlspecialchars($pin['image_url']) 
                            : 'uploads/pins/' . htmlspecialchars($pin['image_url']);
                    ?>
                    <img src="<?php echo $img_src; ?>" 
                         alt="<?php echo htmlspecialchars($pin['title']); ?>" 
                         class="pin-image">
                    <div class="pin-overlay">
                        <div class="pin-actions">
                            <?php if ($current_user): ?>
                                <button class="pin-btn save-btn-<?php echo $pin['id']; ?>" onclick="event.stopPropagation(); toggleSave(<?php echo $pin['id']; ?>)">
                                    <i class="fas fa-bookmark"></i> Saved
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($pin['title']); ?></div>
                            <div class="pin-user">
                                <div class="pin-user-avatar">
                                    <?php echo strtoupper(substr($pin['username'], 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($pin['username']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-bookmark"></i>
            <h2>No saved pins yet</h2>
            <p>Start saving pins to collect your favorites!</p>
            <a href="index.php" class="btn-primary">Explore Pins</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
