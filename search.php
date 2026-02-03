<?php
$page_title = 'Search';
include 'includes/header.php';

$search_query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$pins_result = null;

if (!empty($search_query)) {
    $query = "SELECT p.*, u.username, u.profile_image 
              FROM pins p 
              JOIN users u ON p.user_id = u.id 
              WHERE p.title LIKE '%$search_query%' OR p.description LIKE '%$search_query%' 
              ORDER BY p.created_at DESC";
    $pins_result = mysqli_query($conn, $query);
}
?>

<div class="main-content">
    <?php if (!empty($search_query)): ?>
        <h2 style="margin-bottom: 24px;">Results for "<?php echo htmlspecialchars($search_query); ?>"</h2>
        
        <?php if ($pins_result && mysqli_num_rows($pins_result) > 0): ?>
            <div class="masonry-grid">
                <?php while ($pin = mysqli_fetch_assoc($pins_result)): ?>
                    <div class="pin-card" onclick="window.location='pin.php?id=<?php echo $pin['id']; ?>'">
                        <?php 
                            $img_src = (strpos($pin['image_url'], 'http') === 0) 
                                ? htmlspecialchars($pin['image_url']) 
                                : 'uploads/pins/' . htmlspecialchars($pin['image_url']);
                        ?>
                        <img src="<?php echo $img_src; ?>" 
                             alt="<?php echo htmlspecialchars($pin['title']); ?>" 
                             class="pin-image">
                        <div class="pin-overlay">
                            <div class="pin-info">
                                <div class="pin-title"><?php echo htmlspecialchars($pin['title']); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h2>No results found</h2>
                <p>Try searching for something else</p>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h2>Search for ideas</h2>
            <p>Enter a search term to find pins</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
