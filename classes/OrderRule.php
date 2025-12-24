<?php
// classes/OrderRule.php

class OrderRule {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * دریافت همه قوانین فعال
     */
    public function getAll($limit = null, $offset = 0) {
        $sql = "SELECT * FROM order_rules WHERE is_active = 1 ORDER BY sort_order ASC, min_amount ASC";
        
        if ($limit) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت قانون بر اساس ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM order_rules WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت قانون قابل اعمال بر اساس مبلغ سفارش
     */
    public function getApplicableRule($amount) {
        $stmt = $this->db->prepare("
            SELECT * FROM order_rules 
            WHERE is_active = 1 
            AND min_amount <= ? 
            AND max_amount >= ? 
            ORDER BY sort_order ASC, min_amount DESC 
            LIMIT 1
        ");
        $stmt->execute([$amount, $amount]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت قانون بعدی برای تشویق مشتری
     */
    public function getNextRule($current_amount) {
        $stmt = $this->db->prepare("
            SELECT * FROM order_rules 
            WHERE is_active = 1 
            AND min_amount > ? 
            ORDER BY min_amount ASC 
            LIMIT 1
        ");
        $stmt->execute([$current_amount]);
        $next_rule = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($next_rule) {
            // اضافه کردن توضیح امتیاز
            $next_rule['benefit_description'] = $this->getBenefitDescription($next_rule);
        }
        
        return $next_rule;
    }

    /**
     * ایجاد قانون جدید
     */
    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO order_rules (name, min_amount, max_amount, benefit_type, benefit_value, benefit_description, is_active, sort_order) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $data['name'],
            $data['min_amount'],
            $data['max_amount'],
            $data['benefit_type'],
            $data['benefit_value'],
            $data['benefit_description'] ?? null,
            $data['is_active'] ?? 1,
            $data['sort_order'] ?? 0
        ]);
    }

    /**
     * بروزرسانی قانون
     */
    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE order_rules 
            SET name = ?, min_amount = ?, max_amount = ?, benefit_type = ?, benefit_value = ?, 
                benefit_description = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        return $stmt->execute([
            $data['name'],
            $data['min_amount'],
            $data['max_amount'],
            $data['benefit_type'],
            $data['benefit_value'],
            $data['benefit_description'] ?? null,
            $data['is_active'] ?? 1,
            $data['sort_order'] ?? 0,
            $id
        ]);
    }

    /**
     * حذف قانون
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM order_rules WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * تعداد قوانین
     */
    public function count() {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM order_rules WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    /**
     * بررسی تداخل محدوده قوانین
     */
    public function checkOverlap($min_amount, $max_amount, $exclude_id = null) {
        $sql = "
            SELECT COUNT(*) FROM order_rules 
            WHERE is_active = 1 
            AND (
                (min_amount <= ? AND max_amount >= ?) OR
                (min_amount <= ? AND max_amount >= ?) OR
                (min_amount >= ? AND max_amount <= ?)
            )
        ";
        
        $params = [$min_amount, $min_amount, $max_amount, $max_amount, $min_amount, $max_amount];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    }

    /**
     * دریافت توضیح امتیاز بر اساس نوع
     */
    public function getBenefitDescription($rule) {
        switch ($rule['benefit_type']) {
            case 'discount':
                return $rule['benefit_value'] . '% تخفیف برای خرید نقدی';
                
            case 'check':
                return 'امکان پرداخت چکی ' . $rule['benefit_value'] . ' روزه';
                
            case 'accessories':
                return 'امکان دریافت اکسسوری رایگان تا ' . number_format($rule['benefit_value']) . ' ریال';
                
            default:
                return $rule['benefit_description'] ?? 'امتیاز ویژه';
        }
    }

    /**
     * دریافت آمار قوانین
     */
    public function getStats() {
        $stats = [];
        
        // تعداد کل قوانین
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM order_rules");
        $stmt->execute();
        $stats['total'] = $stmt->fetchColumn();
        
        // تعداد قوانین فعال
        $stmt = $this->db->prepare("SELECT COUNT(*) as active FROM order_rules WHERE is_active = 1");
        $stmt->execute();
        $stats['active'] = $stmt->fetchColumn();
        
        // تعداد قوانین بر اساس نوع
        $stmt = $this->db->prepare("
            SELECT benefit_type, COUNT(*) as count 
            FROM order_rules 
            WHERE is_active = 1 
            GROUP BY benefit_type
        ");
        $stmt->execute();
        $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // محدوده قیمت‌ها
        $stmt = $this->db->prepare("
            SELECT MIN(min_amount) as min_range, MAX(max_amount) as max_range 
            FROM order_rules 
            WHERE is_active = 1
        ");
        $stmt->execute();
        $range = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['price_range'] = $range;
        
        return $stats;
    }

    /**
     * بررسی اعتبار قانون
     */
    public function validateRule($data) {
        $errors = [];
        
        // بررسی فیلدهای اجباری
        if (empty($data['name'])) {
            $errors[] = 'نام قانون الزامی است';
        }
        
        if (!isset($data['min_amount']) || $data['min_amount'] < 0) {
            $errors[] = 'حداقل مبلغ باید مثبت باشد';
        }
        
        if (!isset($data['max_amount']) || $data['max_amount'] <= 0) {
            $errors[] = 'حداکثر مبلغ باید مثبت باشد';
        }
        
        if (isset($data['min_amount'], $data['max_amount']) && $data['min_amount'] >= $data['max_amount']) {
            $errors[] = 'حداقل مبلغ باید کمتر از حداکثر مبلغ باشد';
        }
        
        if (empty($data['benefit_type']) || !in_array($data['benefit_type'], ['discount', 'check', 'accessories'])) {
            $errors[] = 'نوع امتیاز نامعتبر است';
        }
        
        if (!isset($data['benefit_value']) || $data['benefit_value'] <= 0) {
            $errors[] = 'مقدار امتیاز باید مثبت باشد';
        }
        
        // بررسی محدودیت‌های خاص هر نوع امتیاز
        if (isset($data['benefit_type'], $data['benefit_value'])) {
            switch ($data['benefit_type']) {
                case 'discount':
                    if ($data['benefit_value'] > 100) {
                        $errors[] = 'درصد تخفیف نمی‌تواند بیشتر از 100 باشد';
                    }
                    break;
                    
                case 'check':
                    if ($data['benefit_value'] > 365) {
                        $errors[] = 'مدت تسویه چک نمی‌تواند بیشتر از 365 روز باشد';
                    }
                    break;
                    
                case 'accessories':
                    // بررسی محدودیت مبلغ اکسسوری در صورت نیاز
                    break;
            }
        }
        
        return $errors;
    }

    /**
     * فعال/غیرفعال کردن قانون
     */
    public function toggleStatus($id) {
        $stmt = $this->db->prepare("
            UPDATE order_rules 
            SET is_active = NOT is_active, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        return $stmt->execute([$id]);
    }

    /**
     * دریافت قوانین قابل اعمال در محدوده مشخص
     */
    public function getRulesInRange($min_amount, $max_amount) {
        $stmt = $this->db->prepare("
            SELECT * FROM order_rules 
            WHERE is_active = 1 
            AND NOT (max_amount < ? OR min_amount > ?)
            ORDER BY min_amount ASC
        ");
        $stmt->execute([$min_amount, $max_amount]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * کپی کردن قانون
     */
    public function duplicate($id) {
        $original = $this->getById($id);
        if (!$original) {
            return false;
        }
        
        $original['name'] = 'کپی از ' . $original['name'];
        $original['is_active'] = 0; // قانون کپی شده به صورت غیرفعال ایجاد می‌شود
        unset($original['id'], $original['created_at'], $original['updated_at']);
        
        return $this->create($original);
    }

    /**
     * ترجمه نوع امتیاز به فارسی
     */
    public static function translateBenefitType($type) {
        $translations = [
            'discount' => 'تخفیف نقدی',
            'check' => 'پرداخت چکی',
            'accessories' => 'اکسسوری رایگان',
            'free_shipping' => 'ارسال رایگان',
            'gift' => 'هدیه',
            'points' => 'امتیاز',
            'cashback' => 'بازگشت وجه'
        ];
        
        return $translations[$type] ?? $type;
    }

    /**
     * دریافت آیکون نوع امتیاز
     */
    public static function getBenefitIcon($type) {
        $icons = [
            'discount' => 'fa-percent',
            'check' => 'fa-money-check',
            'accessories' => 'fa-gift',
            'free_shipping' => 'fa-shipping-fast',
            'gift' => 'fa-gift',
            'points' => 'fa-star',
            'cashback' => 'fa-undo'
        ];
        
        return $icons[$type] ?? 'fa-tag';
    }

    /**
     * دریافت رنگ نوع امتیاز برای نمایش
     */
    public static function getBenefitColor($type) {
        $colors = [
            'discount' => 'success',
            'check' => 'info',
            'accessories' => 'warning',
            'free_shipping' => 'primary',
            'gift' => 'danger',
            'points' => 'secondary',
            'cashback' => 'dark'
        ];
        
        return $colors[$type] ?? 'secondary';
    }

    /**
     * فرمت نمایش مقدار امتیاز
     */
    public static function formatBenefitValue($type, $value) {
        switch ($type) {
            case 'discount':
                return $value . '%';
            case 'check':
                return $value . ' روزه';
            case 'accessories':
                return number_format($value) . ' ریال';
            case 'points':
                return number_format($value) . ' امتیاز';
            case 'free_shipping':
                return 'فعال';
            case 'gift':
                return 'فعال';
            case 'cashback':
                return number_format($value) . ' ریال';
            default:
                return $value;
        }
    }

    /**
     * دریافت تمام انواع امتیاز ممکن
     */
    public static function getAllBenefitTypes() {
        return [
            'discount' => 'تخفیف نقدی',
            'check' => 'پرداخت چکی',
            'accessories' => 'اکسسوری رایگان'
        ];
    }

    /**
     * محاسبه امتیاز برای یک سفارش
     */
    public function calculateBenefit($order_amount) {
        $rule = $this->getApplicableRule($order_amount);
        
        if (!$rule) {
            return null;
        }
        
        $benefit = [
            'rule_id' => $rule['id'],
            'rule_name' => $rule['name'],
            'benefit_type' => $rule['benefit_type'],
            'benefit_type_fa' => $this->translateBenefitType($rule['benefit_type']),
            'benefit_value' => $rule['benefit_value'],
            'benefit_value_formatted' => $this->formatBenefitValue($rule['benefit_type'], $rule['benefit_value']),
            'benefit_description' => $this->getBenefitDescription($rule)
        ];
        
        // محاسبه مقدار واقعی تخفیف
        if ($rule['benefit_type'] === 'discount') {
            $benefit['calculated_discount'] = ($order_amount * $rule['benefit_value']) / 100;
        }
        
        return $benefit;
    }

    /**
     * محاسبه مبلغ باقیمانده تا قانون بعدی
     */
    public function getRemainingToNextRule($current_amount) {
        $next_rule = $this->getNextRule($current_amount);
        
        if (!$next_rule) {
            return null;
        }
        
        return [
            'next_rule' => $next_rule,
            'remaining_amount' => $next_rule['min_amount'] - $current_amount,
            'remaining_formatted' => number_format($next_rule['min_amount'] - $current_amount) . ' ریال'
        ];
    }

    /**
     * جستجو در قوانین
     */
    public function search($term, $limit = 20) {
        $stmt = $this->db->prepare("
            SELECT * FROM order_rules
            WHERE (name LIKE ? OR benefit_description LIKE ?)
            ORDER BY min_amount ASC
            LIMIT ?
        ");
        
        $searchTerm = "%$term%";
        $stmt->execute([$searchTerm, $searchTerm, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>