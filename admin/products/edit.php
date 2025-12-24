<?php
require_once '../../config/config.php';
check_permission('admin');

$product = new Product($db);
$category = new Category($db);

$message = '';
$error = '';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$product_id) redirect('index.php');

$product_data = $product->getById($product_id);
if (!$product_data) redirect('index.php');

$form_data = $product_data;
$categories = $category->getAll(false);

// دسته‌بندی‌های محصول
$product_categories = $product->getProductCategories($product_id);
$selected_category_ids = array_column($product_categories, 'id');

// گالری تصاویر
$gallery_urls = $product->getGalleryUrls($product_id);
$gallery_urls_text = implode("\n", $gallery_urls);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = sanitize_input($_POST);
    
    $errors = [];
    
    if (empty($form_data['name'])) {
        $errors[] = 'نام محصول الزامی است.';
    }
    
    if (empty($form_data['code'])) {
        $errors[] = 'کد محصول الزامی است.';
    } elseif ($product->codeExists($form_data['code'], $product_id)) {
        $errors[] = 'این کد قبلاً استفاده شده.';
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
    
    // گالری تصاویر - با نام متغیر متفاوت
    $new_gallery_urls = [];
    if (!empty($form_data['gallery_urls'])) {
        $urls = explode("\n", $form_data['gallery_urls']);
        foreach ($urls as $url) {
            $url = trim($url);
            if (!empty($url)) {
                if (filter_var($url, FILTER_VALIDATE_URL)) {
                    $new_gallery_urls[] = $url;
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
        // آماده‌سازی داده‌ها
        $update_data = [
            'name' => $form_data['name'],
            'code' => $form_data['code'],
            'description' => html_entity_decode($form_data['description'] ?? '', ENT_QUOTES, 'UTF-8'),
            'price_representative' => (int)$form_data['price_representative'],
            'price_partner' => (int)$form_data['price_partner'],
            'price_expert' => (int)$form_data['price_expert'],
            'price_consumer' => (int)$form_data['price_consumer'],
            'main_image_url' => $form_data['main_image_url'] ?? '',
            'video_url' => $form_data['video_url'] ?? '',
            'is_active' => isset($form_data['is_active']) ? 1 : 0,
            'is_accessory' => isset($form_data['is_accessory']) ? 1 : 0,
            'category_ids' => $form_data['category_ids'],
            'gallery_urls_json' => json_encode($new_gallery_urls)
        ];
        
        try {
            $result = $product->update($product_id, $update_data);
            
            if ($result) {
                $message = 'محصول با موفقیت بروزرسانی شد.';
                $product_data = $product->getById($product_id);
                $form_data = $product_data;
                $selected_category_ids = array_column($product->getProductCategories($product_id), 'id');
                $gallery_urls = $product->getGalleryUrls($product_id);
                $gallery_urls_text = implode("\n", $gallery_urls);
            } else {
                $error = 'خطا در بروزرسانی محصول. لطفاً دوباره تلاش کنید.';
            }
        } catch (PDOException $e) {
            $error = 'خطای دیتابیس: ' . $e->getMessage() . ' | کد: ' . $e->getCode();
        } catch (Exception $e) {
            $error = 'خطا: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
        $form_data = array_merge($product_data, $form_data);
        $selected_category_ids = $form_data['category_ids'] ?? [];
        $gallery_urls_text = $form_data['gallery_urls'] ?? '';
    }
}

$page_title = 'ویرایش محصول';
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-edit me-2"></i>ویرایش محصول</h1>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-right me-1"></i>بازگشت
    </a>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST">
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>اطلاعات محصول</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">نام محصول *</label>
                            <input type="text" class="form-control" name="name" 
                                   value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">کد محصول *</label>
                            <input type="text" class="form-control" name="code" 
                                   value="<?php echo htmlspecialchars($form_data['code'] ?? ''); ?>" required>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">دسته‌بندی‌ها *</label>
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
                                                   <?php echo in_array($main_cat['id'], $selected_category_ids) ? 'checked' : ''; ?>>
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
                                                           <?php echo in_array($sub_cat['id'], $selected_category_ids) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="cat_<?php echo $sub_cat['id']; ?>">
                                                        <?php echo htmlspecialchars($sub_cat['name']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted mb-0">دسته‌بندی موجود نیست.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <label class="form-label">توضیحات</label>
                            <textarea class="form-control" name="description" id="description" rows="6"><?php echo $form_data['description'] ?? ''; ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-tags me-2"></i>قیمت‌ها (ریال)</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">قیمت نماینده</label>
                            <input type="number" class="form-control" name="price_representative" 
                                   value="<?php echo $form_data['price_representative'] ?? 0; ?>" min="0">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">قیمت همکار</label>
                            <input type="number" class="form-control" name="price_partner" 
                                   value="<?php echo $form_data['price_partner'] ?? 0; ?>" min="0">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">قیمت کارشناس</label>
                            <input type="number" class="form-control" name="price_expert" 
                                   value="<?php echo $form_data['price_expert'] ?? 0; ?>" min="0">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">قیمت مصرف‌کننده</label>
                            <input type="number" class="form-control" name="price_consumer" 
                                   value="<?php echo $form_data['price_consumer'] ?? 0; ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-image me-2"></i>تصاویر و ویدئو</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">لینک تصویر اصلی</label>
                        <input type="url" class="form-control" name="main_image_url" 
                               value="<?php echo htmlspecialchars($form_data['main_image_url'] ?? ''); ?>" 
                               placeholder="https://example.com/image.jpg">
                        <?php if (!empty($form_data['main_image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($form_data['main_image_url']); ?>" 
                                 class="img-thumbnail mt-2" style="max-height: 150px;" id="main_image_preview">
                        <?php else: ?>
                            <img src="" class="img-thumbnail mt-2" style="max-height: 150px; display: none;" id="main_image_preview">
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">لینک‌های گالری (هر لینک در یک خط)</label>
                        <textarea class="form-control" name="gallery_urls" rows="4" 
                                  placeholder="https://example.com/image1.jpg&#10;https://example.com/image2.jpg"><?php echo htmlspecialchars($gallery_urls_text); ?></textarea>
                    </div>
                    
                    <?php if (!empty($gallery_urls)): ?>
                        <div class="mb-3">
                            <label class="form-label">تصاویر فعلی گالری:</label>
                            <div class="row">
                                <?php foreach ($gallery_urls as $url): ?>
                                    <div class="col-4 col-md-2 mb-2">
                                        <img src="<?php echo htmlspecialchars($url); ?>" 
                                             class="img-fluid rounded" style="height: 60px; object-fit: cover;">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">لینک ویدئو</label>
                        <input type="url" class="form-control" name="video_url" 
                               value="<?php echo htmlspecialchars($form_data['video_url'] ?? ''); ?>" 
                               placeholder="https://example.com/video.mp4">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>تنظیمات</h5>
                </div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                               <?php echo ($form_data['is_active'] ?? 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">محصول فعال</label>
                    </div>
                    
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_accessory" id="is_accessory" value="1"
                               <?php echo ($form_data['is_accessory'] ?? 0) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_accessory">این محصول جانبی است</label>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-info me-2"></i>اطلاعات محصول</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>شناسه:</span>
                            <strong><?php echo $product_data['id']; ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>وضعیت:</span>
                            <span class="badge <?php echo $product_data['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $product_data['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>تاریخ ایجاد:</span>
                            <small class="text-muted">
                                <?php echo date('Y/m/d H:i', strtotime($product_data['created_at'])); ?>
                            </small>
                        </div>
                        <?php if (!empty($product_data['updated_at'])): ?>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>آخرین ویرایش:</span>
                            <small class="text-muted">
                                <?php echo date('Y/m/d H:i', strtotime($product_data['updated_at'])); ?>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>ذخیره تغییرات
                    </button>
                    <a href="index.php" class="btn btn-secondary w-100">
                        <i class="fas fa-times me-2"></i>انصراف
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="https://cdn.tiny.cloud/1/u91ty2sy0tkkig9umbwybvtm6yohdhras5soe40sdofnryuf/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<script>
// تنظیم TinyMCE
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
    toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
    content_style: 'body { font-family: Vazir, Arial, sans-serif; font-size: 14px; direction: rtl; }'
});

// پیش‌نمایش تصویر اصلی
document.addEventListener('DOMContentLoaded', function() {
    const mainImageInput = document.querySelector('input[name="main_image_url"]');
    const mainImagePreview = document.getElementById('main_image_preview');
    
    if (mainImageInput) {
        mainImageInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url) {
                mainImagePreview.src = url;
                mainImagePreview.style.display = 'block';
            } else {
                mainImagePreview.style.display = 'none';
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>