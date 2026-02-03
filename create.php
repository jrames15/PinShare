<?php
$page_title = 'Create Pin';
include 'includes/header.php';
checkLogin();

$error = '';
$selected_image_url = '';
$image_source = ''; // 'upload' or 'stock'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $link = sanitize($_POST['link']);
    $image_source = isset($_POST['image_source']) ? $_POST['image_source'] : '';
    
    if (empty($title)) {
        $error = 'Title is required.';
    } elseif ($image_source === 'upload') {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Please upload an image.';
        } else {
            $upload_result = uploadImage($_FILES['image'], 'uploads/pins/');
            
            if ($upload_result['success']) {
                $image_url = $upload_result['filename'];
                $user_id = $_SESSION['user_id'];
                
                $insert_query = "INSERT INTO pins (user_id, title, description, image_url, link) 
                                VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $insert_query);
                
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'issss', $user_id, $title, $description, $image_url, $link);
                    if (mysqli_stmt_execute($stmt)) {
                        header('Location: index.php');
                        exit();
                    } else {
                        $error = 'Failed to create pin: ' . mysqli_stmt_error($stmt);
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $error = 'Database error: ' . mysqli_error($conn);
                }
            } else {
                $error = $upload_result['message'];
            }
        }
    } elseif ($image_source === 'stock') {
        $stock_url = sanitize($_POST['stock_url']);
        if (empty($stock_url)) {
            $error = 'Please select a stock image.';
        } else {
            $user_id = $_SESSION['user_id'];
            $insert_query = "INSERT INTO pins (user_id, title, description, image_url, link) 
                            VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_query);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'issss', $user_id, $title, $description, $stock_url, $link);
                if (mysqli_stmt_execute($stmt)) {
                    header('Location: index.php');
                    exit();
                } else {
                    $error = 'Failed to create pin: ' . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
        }
    } else {
        $error = 'Please choose an image source.';
    }
}
?>

<div class="main-content">
    <div class="form-container" style="max-width: 700px;">
        <h1>Create Pin</h1>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" id="createPinForm">
            <!-- Image Source Selection -->
            <div class="form-group">
                <label>Image Source</label>
                <div class="image-source-tabs">
                    <button type="button" class="source-tab active" data-source="upload">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                    <button type="button" class="source-tab" data-source="stock">
                        <i class="fas fa-images"></i> Stock Images
                    </button>
                </div>
                <input type="hidden" name="image_source" id="imageSourceInput" value="upload">
            </div>
            
            <!-- Upload Image Section -->
            <div id="uploadSection" class="image-section active">
                <div class="form-group">
                    <label>Upload Image</label>
                    <div class="file-upload">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload or drag and drop</p>
                        <p style="font-size: 14px; color: var(--secondary-color);">JPG, PNG, GIF, or WEBP (Max 5MB)</p>
                        <input type="file" name="image" accept="image/*" id="fileInput">
                    </div>
                </div>
            </div>
            
            <!-- Stock Image Section -->
            <div id="stockSection" class="image-section">
                <div class="form-group">
                    <label>Search Stock Images</label>
                    <div class="stock-search">
                        <input type="text" id="stockSearch" placeholder="Search for images..." class="stock-search-input">
                        <button type="button" id="searchBtn" class="btn-primary" style="padding: 10px 20px; font-size: 14px;">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <div id="stockLoadingSpinner" class="loading-spinner" style="display: none; margin-top: 16px;">
                        <i class="fas fa-spinner fa-spin"></i> Loading images...
                    </div>
                </div>
                
                <div id="stockGallery" class="stock-gallery" style="display: none; margin-bottom: 24px;">
                    <div id="stockImages" class="stock-images-grid"></div>
                </div>
                
                <div id="selectedStockImage" class="selected-stock-image" style="display: none;">
                    <label>Selected Image</label>
                    <img id="selectedImagePreview" src="" alt="Selected stock image" style="max-width: 100%; border-radius: 12px; margin-top: 12px;">
                    <input type="hidden" name="stock_url" id="stockUrlInput">
                </div>
            </div>
            
            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" required placeholder="Add a title">
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Tell everyone what your Pin is about"></textarea>
            </div>
            
            <div class="form-group">
                <label for="link">Link (optional)</label>
                <input type="url" id="link" name="link" placeholder="Add a destination link">
            </div>
            
            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <a href="index.php" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Publish</button>
            </div>
        </form>
    </div>
</div>

<script>
// Server-side proxy endpoint for Pexels API (keeps API key secure)
const SEARCH_ENDPOINT = 'ajax/search-stock-images.php';

const sourceTabs = document.querySelectorAll('.source-tab');
const imageSourceInput = document.getElementById('imageSourceInput');
const uploadSection = document.getElementById('uploadSection');
const stockSection = document.getElementById('stockSection');
const searchBtn = document.getElementById('searchBtn');
const stockSearch = document.getElementById('stockSearch');
const stockImages = document.getElementById('stockImages');
const loadingSpinner = document.getElementById('stockLoadingSpinner');
const stockGallery = document.getElementById('stockGallery');
const selectedStockImageDiv = document.getElementById('selectedStockImage');
const selectedImagePreview = document.getElementById('selectedImagePreview');
const stockUrlInput = document.getElementById('stockUrlInput');
const fileInput = document.getElementById('fileInput');
const createPinForm = document.getElementById('createPinForm');

// Switch between upload and stock images
sourceTabs.forEach(tab => {
    tab.addEventListener('click', () => {
        const source = tab.dataset.source;
        
        // Update active tab
        sourceTabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        
        // Update hidden input
        imageSourceInput.value = source;
        
        // Show/hide sections
        if (source === 'upload') {
            uploadSection.classList.add('active');
            stockSection.classList.remove('active');
            fileInput.required = true;
        } else {
            uploadSection.classList.remove('active');
            stockSection.classList.add('active');
            fileInput.required = false;
        }
    });
});

// Search stock images
searchBtn.addEventListener('click', async () => {
    const query = stockSearch.value.trim();
    if (!query) {
        alert('Please enter a search term');
        return;
    }
    
    await searchStockImages(query);
});

// Allow Enter key to search
stockSearch.addEventListener('keypress', async (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        const query = stockSearch.value.trim();
        if (query) {
            await searchStockImages(query);
        }
    }
});

async function searchStockImages(query) {
    loadingSpinner.style.display = 'flex';
    stockGallery.style.display = 'none';
    stockImages.innerHTML = '';
    
    try {
        const response = await fetch(`${SEARCH_ENDPOINT}?query=${encodeURIComponent(query)}&per_page=15&page=1`);
        
        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            const errorMsg = errorData.error || ('Status: ' + response.status);
            throw new Error(errorMsg);
        }
        
        const data = await response.json();
        
        if (!data.photos || data.photos.length === 0) {
            loadingSpinner.style.display = 'none';
            stockImages.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: var(--secondary-color);">No images found. Try another search.</p>';
            stockGallery.style.display = 'block';
            return;
        }
        
        data.photos.forEach(photo => {
            const div = document.createElement('div');
            div.className = 'stock-image-item';
            div.innerHTML = `
                <img src="${photo.src.medium}" alt="${photo.photographer}" loading="lazy">
                <div class="stock-image-overlay">
                    <button type="button" class="select-stock-btn">Select</button>
                </div>
            `;
            
            div.querySelector('.select-stock-btn').addEventListener('click', (e) => {
                e.preventDefault();
                selectStockImage(photo);
            });
            
            stockImages.appendChild(div);
        });
        
        loadingSpinner.style.display = 'none';
        stockGallery.style.display = 'block';
    } catch (error) {
        loadingSpinner.style.display = 'none';
        stockImages.innerHTML = `<p style="grid-column: 1/-1; text-align: center; color: #c00;"><strong>Error:</strong> ${error.message}</p>`;
        stockGallery.style.display = 'block';
        console.error('Error:', error);
    }
}

function selectStockImage(photo) {
    selectedImagePreview.src = photo.src.large;
    stockUrlInput.value = photo.src.large;
    selectedStockImageDiv.style.display = 'block';
    
    // Scroll to selected image
    selectedStockImageDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// Form validation
createPinForm.addEventListener('submit', (e) => {
    const source = imageSourceInput.value;
    
    if (source === 'upload' && !fileInput.files.length) {
        e.preventDefault();
        alert('Please upload an image');
    } else if (source === 'stock' && !stockUrlInput.value) {
        e.preventDefault();
        alert('Please select a stock image');
    }
});
</script>

<?php include 'includes/footer.php'; ?>
