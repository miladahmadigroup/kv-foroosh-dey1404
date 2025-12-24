<?php
require_once '../../config/config.php';
check_permission('admin');

$product = new Product($db);
$category = new Category($db);

$message = '';
$error = '';
$form_data = [];

$categories = $category->getAll(false);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = sanitize_input($_POST);
    
    $errors = [];
    
    if (empty($form_data['name'])) {
        $errors[] = 'نام محصول الزامی است.';
    }
    
    if (empty($form_data['code'])) {
        $errors[] = 'کد محصول الزامی است.';
    } elseif ($product->codeExists($form_data['code'])) {
        $errors[] = 'این کد محصول قبلاً استفاده شده است.';
    }
    
    if (empty($form_data['category_ids']) || !is_array($form_data['category_ids'])) {
        $errors[] = 'انتخاب حداقل یک دسته‌بندی الزامی است.';
    }
    
    $price_fields = ['price_representative', 'price_partner', 'price_expert', 'price_consumer'];
    foreach ($price_fields as $field) {
        if (!isset($form_data[$field]) || !is_numeric($form_data[$field]) || $form_data[$field] < 0) {
            $form_data[$field] = 0;
        }
    }
    
    if (!empty($form_data['main_image_url'])) {
        if (!filter_var($form_data['main_image_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'لینک تصویر اصلی معتبر نیست.';
        }
    }
    
    $gallery_urls = [];
    if (!empty($form_data['gallery_urls'])) {
        $urls = explode("\n", $form_data['gallery_urls']);
        foreach ($urls as $url) {
            $url = trim($url);
            if (!empty($url)) {
                if (filter_var($url, FILTER_VALIDATE_URL)) {
                    $gallery_urls[] = $url;
                } else {
                    $errors[] = "لینک گالری معتبر نیست: $url";
                }
            }
        }
    }
    
    if (!empty($form_data['video_url'])) {
        if (!filter_var($form_data['video_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'آدرس ویدئو معتبر نیست.';
        }
    }
    
    if (empty($errors)) {
        $form_data['category_ids_json'] = json_encode($form_data['category_ids']);
        $form_data['gallery_urls_json'] = json_encode($gallery_urls);
        
        $product_id = $product->create($form_data);
        if ($product_id) {
            $message = 'محصول با موفقیت اضافه شد.';
            $form_data = [];
        } else {
            $error = 'خطا در ایجاد محصول.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'افزودن محصول جدید';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">افزودن محصول جدید</h1>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-right me-2"></i>بازگشت به لیست
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">اطلاعات اصلی محصول</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">نام محصول <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">کد محصول <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="code" 
                                               value="<?php echo htmlspecialchars($form_data['code'] ?? ''); ?>" required>
                                        <div class="form-text">کد محصول باید منحصر به فرد باشد</div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">دسته‌بندی‌ها <span class="text-danger">*</span></label>
                                        <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php if (!empty($categories)): ?>
                                                <?php 
                                                $main_categories = [];
                                                $sub_categories = [];
                                                
                                                foreach ($categories as $cat) {
                                                    if (is_null($cat['parent_id'])) {
                                                        $main_categories[] = $cat;
                                                    } else {
                                                        $sub_categories[$cat['parent_id']][] = $cat;
                                                    }
                                                }
                                                ?>
                                                
                                                <?php foreach ($main_categories as $main_cat): ?>
                                                    <div class="form-check mb-2">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="category_ids[]" value="<?php echo $main_cat['id']; ?>"
                                                               id="cat_<?php echo $main_cat['id']; ?>"
                                                               <?php echo (isset($form_data['category_ids']) && in_array($main_cat['id'], $form_data['category_ids'])) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-bold text-primary" for="cat_<?php echo $main_cat['id']; ?>">
                                                            <i class="fas fa-folder me-1"></i>
                                                            <?php echo htmlspecialchars($main_cat['name']); ?>
                                                        </label>
                                                    </div>
                                                    
                                                    <?php if (isset($sub_categories[$main_cat['id']])): ?>
                                                        <?php foreach ($sub_categories[$main_cat['id']] as $sub_cat): ?>
                                                            <div class="form-check mb-1 ms-4">
                                                                <input class="form-check-input" type="checkbox" 
                                                                       name="category_ids[]" value="<?php echo $sub_cat['id']; ?>"
                                                                       id="cat_<?php echo $sub_cat['id']; ?>"
                                                                       <?php echo (isset($form_data['category_ids']) && in_array($sub_cat['id'], $form_data['category_ids'])) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label text-muted" for="cat_<?php echo $sub_cat['id']; ?>">
                                                                    <i class="fas fa-file-alt me-1"></i>
                                                                    <?php echo htmlspecialchars($sub_cat['name']); ?>
                                                                </label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <p class="text-muted mb-0">
                                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                                    هیچ دسته‌بندی‌ای یافت نشد. 
                                                    <a href="../categories/add.php">ابتدا دسته‌بندی اضافه کنید</a>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="form-text">می‌توانید چند دسته‌بندی انتخاب کنید</div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">توضیحات</label>
                                        <textarea class="form-control" id="description" name="description" rows="6"><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">آدرس ویدئو</label>
                                        <input type="url" class="form-control" name="video_url" 
                                               value="<?php echo htmlspecialchars($form_data['video_url'] ?? ''); ?>" 
                                               placeholder="https://youtube.com/watch?v=... یا آدرس مستقیم ویدئو">
                                        <div class="form-text">
                                            می‌تواند لینک یوتیوب، آپارات، ویمیو یا آدرس مستقیم فایل ویدئو باشد
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">قیمت‌گذاری</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت نماینده (ریال)</label>
                                        <input type="number" class="form-control" name="price_representative" 
                                               min="0" step="1000" value="<?php echo $form_data['price_representative'] ?? 0; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت همکار (ریال)</label>
                                        <input type="number" class="form-control" name="price_partner" 
                                               min="0" step="1000" value="<?php echo $form_data['price_partner'] ?? 0; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت کارشناس (ریال)</label>
                                        <input type="number" class="form-control" name="price_expert" 
                                               min="0" step="1000" value="<?php echo $form_data['price_expert'] ?? 0; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت مصرف کننده (ریال)</label>
                                        <input type="number" class="form-control" name="price_consumer" 
                                               min="0" step="1000" value="<?php echo $form_data['price_consumer'] ?? 0; ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">تصویر شاخص</h5>
                            </div>
                            <div class="card-body">
                                <label class="form-label">لینک تصویر اصلی</label>
                                <input type="url" class="form-control" name="main_image_url" 
                                       value="<?php echo htmlspecialchars($form_data['main_image_url'] ?? ''); ?>"
                                       placeholder="https://example.com/image.jpg">
                                <div class="form-text">آدرس مستقیم تصویر را وارد کنید</div>
                                
                                <div class="text-center mt-3">
                                    <img id="main_image_preview" class="image-preview" style="display: none; max-width: 100%; height: auto;">
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">گالری تصاویر</h5>
                            </div>
                            <div class="card-body">
                                <label class="form-label">لینک‌های تصاویر گالری</label>
                                <textarea class="form-control" name="gallery_urls" rows="8" 
                                          placeholder="https://example.com/image1.jpg&#10;https://example.com/image2.jpg&#10;https://example.com/image3.jpg"><?php echo htmlspecialchars($form_data['gallery_urls'] ?? ''); ?></textarea>
                                <div class="form-text">هر لینک در خط جداگانه وارد کنید</div>
                                
                                <div id="gallery_preview" class="row mt-3"></div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">راهنما</h6>
                            </div>
                            <div class="card-body">
                                <h6>دسته‌بندی:</h6>
                                <p class="small text-muted">
                                    می‌توانید محصول را در چند دسته‌بندی قرار دهید. دسته‌های اصلی با رنگ آبی نمایش داده می‌شوند.
                                </p>
                                
                                <h6>تصاویر:</h6>
                                <p class="small text-muted">
                                    لینک‌های تصاویر باید آدرس مستقیم فایل تصویر باشند و با jpg، png، gif یا webp تمام شوند.
                                </p>
                                
                                <h6>قیمت‌ها:</h6>
                                <p class="small text-muted">
                                    قیمت‌ها بر اساس نوع مشتری متفاوت است. اگر قیمتی 0 باشد، "تماس بگیرید" نمایش داده می‌شود.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-save me-2"></i>ذخیره محصول
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>انصراف
                        </a>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<script src="https://cdn.tiny.cloud/1/u91ty2sy0tkkig9umbwybvtm6yohdhras5soe40sdofnryuf/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<script>
tinymce.init({
    selector: '#description',
    height: 300,
    language: 'fa',
    directionality: 'rtl',
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | blocks | ' +
    'bold italic forecolor | alignleft aligncenter ' +
    'alignright alignjustify | bullist numlist outdent indent | ' +
    'removeformat | help',
    content_style: 'body { font-family: Vazir, Arial, sans-serif; font-size: 14px; direction: rtl; }',
    setup: function (editor) {
        editor.on('change', function () {
            editor.save();
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const mainImageInput = document.querySelector('input[name="main_image_url"]');
    const mainImagePreview = document.getElementById('main_image_preview');
    
    if (mainImageInput) {
        mainImageInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url && isValidImageUrl(url)) {
                mainImagePreview.src = url;
                mainImagePreview.style.display = 'block';
                mainImagePreview.onerror = function() {
                    this.style.display = 'none';
                };
            } else {
                mainImagePreview.style.display = 'none';
            }
        });
    }
    
    const galleryInput = document.querySelector('textarea[name="gallery_urls"]');
    const galleryPreview = document.getElementById('gallery_preview');
    
    if (galleryInput) {
        galleryInput.addEventListener('input', function() {
            const urls = this.value.split('\n').filter(url => url.trim() !== '');
            galleryPreview.innerHTML = '';
            
            urls.forEach(function(url, index) {
                url = url.trim();
                if (isValidImageUrl(url)) {
                    const col = document.createElement('div');
                    col.className = 'col-6 mb-2';
                    
                    const img = document.createElement('img');
                    img.src = url;
                    img.className = 'img-fluid rounded';
                    img.style.height = '80px';
                    img.style.objectFit = 'cover';
                    img.onerror = function() {
                        col.remove();
                    };
                    
                    col.appendChild(img);
                    galleryPreview.appendChild(col);
                }
            });
        });
    }
});

function isValidImageUrl(url) {
    return /^https?:\/\/.+\.(jpg|jpeg|png|gif|webp)(\?.*)?$/i.test(url);
}

document.querySelectorAll('input[type="number"][name^="price_"]').forEach(function(input) {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
});
</script>

<?php include '../../includes/footer.php'; ?>