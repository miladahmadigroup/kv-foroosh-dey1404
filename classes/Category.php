<?php
// classes/Category.php

class Category {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * دریافت همه دسته‌بندی‌ها
     * @param bool $include_inactive اگر true باشد، دسته‌های غیرفعال هم برگردانده می‌شوند
     */
    public function getAll($include_inactive = false, $limit = null, $offset = 0) {
        $sql = "SELECT c.*, p.name as parent_name,
                       (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count
                FROM categories c
                LEFT JOIN categories p ON c.parent_id = p.id";
        
        if (!$include_inactive) {
            $sql .= " WHERE c.is_active = 1";
        }
        
        $sql .= " ORDER BY c.parent_id ASC, c.name ASC";
        
        if ($limit) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت دسته‌بندی بر اساس ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT c.*, p.name as parent_name
            FROM categories c
            LEFT JOIN categories p ON c.parent_id = p.id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * ایجاد دسته‌بندی جدید
     */
    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO categories (name, description, parent_id, is_active) 
            VALUES (?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['is_active'] ?? 1
        ]);
    }

    /**
     * بروزرسانی دسته‌بندی
     */
    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE categories 
            SET name = ?, description = ?, parent_id = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['parent_id'] ?? null,
            $data['is_active'] ?? 1,
            $id
        ]);
    }

    /**
     * حذف دسته‌بندی
     */
    public function delete($id) {
        try {
            $this->db->beginTransaction();
            
            // حذف ارتباط با محصولات
            $stmt = $this->db->prepare("DELETE FROM product_categories WHERE category_id = ?");
            $stmt->execute([$id]);
            
            // حذف دسته‌بندی
            $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * تعداد دسته‌بندی‌ها
     */
    public function count() {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    /**
     * دریافت دسته‌بندی بر اساس نام
     */
    public function getByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE name = ? AND is_active = 1");
        $stmt->execute([$name]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت دسته‌بندی‌های اصلی (بدون والد)
     */
    public function getMainCategories() {
        $stmt = $this->db->prepare("
            SELECT c.*, 
                   (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count
            FROM categories c 
            WHERE c.parent_id IS NULL AND c.is_active = 1 
            ORDER BY c.name ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت زیردسته‌های یک دسته‌بندی
     */
    public function getSubCategories($parent_id) {
        $stmt = $this->db->prepare("
            SELECT c.*,
                   (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count
            FROM categories c 
            WHERE c.parent_id = ? AND c.is_active = 1 
            ORDER BY c.name ASC
        ");
        $stmt->execute([$parent_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت مسیر کامل دسته‌بندی (breadcrumb)
     */
    public function getCategoryPath($category_id) {
        $path = [];
        $current_id = $category_id;
        
        while ($current_id) {
            $stmt = $this->db->prepare("SELECT id, name, parent_id FROM categories WHERE id = ?");
            $stmt->execute([$current_id]);
            $category = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$category) {
                break;
            }
            
            array_unshift($path, $category);
            $current_id = $category['parent_id'];
        }
        
        return $path;
    }

    /**
     * بررسی وجود دسته‌بندی با نام مشخص
     */
    public function nameExists($name, $exclude_id = null) {
        $sql = "SELECT COUNT(*) FROM categories WHERE name = ?";
        $params = [$name];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    }

    /**
     * دریافت همه دسته‌بندی‌ها با ساختار درختی
     */
    public function getTreeStructure() {
        // دریافت همه دسته‌بندی‌ها
        $stmt = $this->db->prepare("
            SELECT c.*, 
                   (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count,
                   p.name as parent_name
            FROM categories c 
            LEFT JOIN categories p ON c.parent_id = p.id
            WHERE c.is_active = 1 
            ORDER BY c.parent_id ASC, c.name ASC
        ");
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // ساختاردهی به صورت درخت
        $tree = [];
        $indexed = [];
        
        // ایندکس کردن دسته‌بندی‌ها
        foreach ($categories as $category) {
            $category['children'] = [];
            $indexed[$category['id']] = $category;
        }
        
        // ساخت درخت
        foreach ($indexed as $id => $category) {
            if ($category['parent_id']) {
                if (isset($indexed[$category['parent_id']])) {
                    $indexed[$category['parent_id']]['children'][] = &$indexed[$id];
                }
            } else {
                $tree[] = &$indexed[$id];
            }
        }
        
        return $tree;
    }

    /**
     * حذف دسته‌بندی و تمام زیردسته‌ها
     */
    public function deleteRecursive($id) {
        try {
            $this->db->beginTransaction();
            
            // دریافت زیردسته‌ها
            $children = $this->getSubCategories($id);
            
            // حذف زیردسته‌ها
            foreach ($children as $child) {
                $this->deleteRecursive($child['id']);
            }
            
            // حذف ارتباط با محصولات
            $stmt = $this->db->prepare("DELETE FROM product_categories WHERE category_id = ?");
            $stmt->execute([$id]);
            
            // حذف دسته‌بندی
            $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * انتقال دسته‌بندی به والد جدید
     */
    public function moveToParent($id, $new_parent_id = null) {
        // بررسی عدم ایجاد حلقه
        if ($new_parent_id && $this->wouldCreateLoop($id, $new_parent_id)) {
            return false;
        }
        
        $stmt = $this->db->prepare("UPDATE categories SET parent_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$new_parent_id, $id]);
    }

    /**
     * بررسی ایجاد حلقه در ساختار درختی
     */
    private function wouldCreateLoop($category_id, $new_parent_id) {
        $current_id = $new_parent_id;
        
        while ($current_id) {
            if ($current_id == $category_id) {
                return true;
            }
            
            $stmt = $this->db->prepare("SELECT parent_id FROM categories WHERE id = ?");
            $stmt->execute([$current_id]);
            $parent = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $current_id = $parent ? $parent['parent_id'] : null;
        }
        
        return false;
    }

    /**
     * دریافت آمار دسته‌بندی‌ها
     */
    public function getStats() {
        $stats = [];
        
        // تعداد کل دسته‌بندی‌ها
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE is_active = 1");
        $stmt->execute();
        $stats['total'] = $stmt->fetchColumn();
        
        // تعداد دسته‌بندی‌های اصلی
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE parent_id IS NULL AND is_active = 1");
        $stmt->execute();
        $stats['main_categories'] = $stmt->fetchColumn();
        
        // تعداد زیردسته‌ها
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL AND is_active = 1");
        $stmt->execute();
        $stats['sub_categories'] = $stmt->fetchColumn();
        
        // دسته‌بندی‌های پربازدید (بر اساس تعداد محصول)
        $stmt = $this->db->prepare("
            SELECT c.name, COUNT(pc.product_id) as product_count
            FROM categories c
            LEFT JOIN product_categories pc ON c.id = pc.category_id
            WHERE c.is_active = 1
            GROUP BY c.id, c.name
            ORDER BY product_count DESC
            LIMIT 5
        ");
        $stmt->execute();
        $stats['top_categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }

    /**
     * جستجو در دسته‌بندی‌ها
     */
    public function search($term, $limit = 20) {
        $stmt = $this->db->prepare("
            SELECT c.*, p.name as parent_name,
                   (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count
            FROM categories c
            LEFT JOIN categories p ON c.parent_id = p.id
            WHERE c.is_active = 1 
            AND (c.name LIKE ? OR c.description LIKE ?)
            ORDER BY c.name ASC
            LIMIT ?
        ");
        
        $searchTerm = "%$term%";
        $stmt->execute([$searchTerm, $searchTerm, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت دسته‌بندی‌های خالی (بدون محصول)
     */
    public function getEmptyCategories() {
        $stmt = $this->db->prepare("
            SELECT c.*, p.name as parent_name
            FROM categories c
            LEFT JOIN categories p ON c.parent_id = p.id
            LEFT JOIN product_categories pc ON c.id = pc.category_id
            WHERE c.is_active = 1 AND pc.category_id IS NULL
            ORDER BY c.name ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * فعال/غیرفعال کردن دسته‌بندی
     */
    public function toggleStatus($id) {
        $stmt = $this->db->prepare("
            UPDATE categories 
            SET is_active = NOT is_active, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        return $stmt->execute([$id]);
    }

    /**
     * دریافت محصولات یک دسته‌بندی
     */
    public function getProducts($category_id, $include_subcategories = true) {
        if ($include_subcategories) {
            // دریافت تمام زیردسته‌ها
            $category_ids = [$category_id];
            $this->collectSubcategoryIds($category_id, $category_ids);
            
            $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
            $sql = "
                SELECT DISTINCT p.* 
                FROM products p
                INNER JOIN product_categories pc ON p.id = pc.product_id
                WHERE pc.category_id IN ($placeholders)
                AND p.is_active = 1
                ORDER BY p.name ASC
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($category_ids);
        } else {
            $stmt = $this->db->prepare("
                SELECT p.* 
                FROM products p
                INNER JOIN product_categories pc ON p.id = pc.product_id
                WHERE pc.category_id = ? AND p.is_active = 1
                ORDER BY p.name ASC
            ");
            $stmt->execute([$category_id]);
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * جمع‌آوری ID های زیردسته‌ها به صورت بازگشتی
     */
    private function collectSubcategoryIds($parent_id, &$category_ids) {
        $subcategories = $this->getSubCategories($parent_id);
        
        foreach ($subcategories as $sub) {
            $category_ids[] = $sub['id'];
            $this->collectSubcategoryIds($sub['id'], $category_ids);
        }
    }

    /**
     * دریافت تعداد محصولات یک دسته‌بندی
     */
    public function getProductCount($category_id, $include_subcategories = false) {
        if ($include_subcategories) {
            // دریافت تمام زیردسته‌ها
            $category_ids = [$category_id];
            $this->collectSubcategoryIds($category_id, $category_ids);
            
            $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
            $sql = "SELECT COUNT(DISTINCT product_id) FROM product_categories WHERE category_id IN ($placeholders)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($category_ids);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM product_categories WHERE category_id = ?");
            $stmt->execute([$category_id]);
        }
        
        return (int)$stmt->fetchColumn();
    }
}
?>