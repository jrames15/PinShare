<?php
$page_title = 'Home';
include 'includes/header.php';

$query = "SELECT p.*, u.username, u.profile_image 
          FROM pins p 
          JOIN users u ON p.user_id = u.id 
          ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<div class="main-content">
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
                                <?php 
                                    $is_saved = hasSaved($current_user['id'], $pin['id']);
                                    $save_text = $is_saved ? 'Saved' : 'Save';
                                    $save_style = $is_saved ? 'background-color: #ad081b;' : '';
                                ?>
                                <button class="pin-btn save-btn-<?php echo $pin['id']; ?>" style="<?php echo $save_style; ?>" onclick="event.stopPropagation(); toggleSave(<?php echo $pin['id']; ?>)">
                                    <i class="fas fa-bookmark"></i> <?php echo $save_text; ?>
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
            <i class="fas fa-thumbtack"></i>
            <h2>No pins yet</h2>
            <p>Start creating and saving pins!</p>
            <?php if ($current_user): ?>
                <a href="create.php" class="btn-primary" style="margin-top: 20px; display: inline-block;">Create Pin</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
