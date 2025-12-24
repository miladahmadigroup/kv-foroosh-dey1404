<?php
// classes/Order.php

class Order {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * ایجاد سفارش جدید
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // ایجاد سفارش اصلی
            $stmt = $this->db->prepare("
                INSERT INTO orders (
                    user_id, 
                    order_number,
                    total_amount, 
                    discount_amount, 
                    wallet_used, 
                    final_amount, 
                    payment_method, 
                    check_days, 
                    accessories_value, 
                    applied_rule_id, 
                    selected_benefit, 
                    notes,
                    status,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            // تولید شماره سفارش
            $order_number = $this->generateOrderNumber();
            
            // استفاده از متغیرها برای bindParam
            $user_id = $data['user_id'];
            $total_amount = $data['total_amount'];
            $discount_amount = $data['discount_amount'] ?? 0;
            $wallet_used = $data['wallet_used'] ?? 0;
            $final_amount = $data['final_amount'];
            $payment_method = $data['payment_method'] ?? 'cash';
            $check_days = $data['check_days'] ?? 0;
            $accessories_value = $data['accessories_value'] ?? 0;
            $applied_rule_id = $data['applied_rule_id'] ?? null;
            $selected_benefit = $data['selected_benefit'] ?? null;
            $notes = $data['notes'] ?? '';
            $status = 'pending';
            
            $stmt->execute([
                $user_id,
                $order_number,
                $total_amount,
                $discount_amount,
                $wallet_used,
                $final_amount,
                $payment_method,
                $check_days,
                $accessories_value,
                $applied_rule_id,
                $selected_benefit,
                $notes,
                $status
            ]);
            
            $order_id = $this->db->lastInsertId();
            
            // اضافه کردن آیتم‌های سفارش
            if (!empty($data['items'])) {
                $stmt = $this->db->prepare("
                    INSERT INTO order_items (
                        order_id, 
                        product_id, 
                        quantity, 
                        unit_price, 
                        total_price
                    ) VALUES (?, ?, ?, ?, ?)
                ");
                
                foreach ($data['items'] as $item) {
                    $item_order_id = $order_id;
                    $item_product_id = $item['product_id'];
                    $item_quantity = $item['quantity'];
                    $item_unit_price = $item['unit_price'];
                    $item_total = $item['total'];
                    
                    $stmt->execute([
                        $item_order_id,
                        $item_product_id,
                        $item_quantity,
                        $item_unit_price,
                        $item_total
                    ]);
                }
            }
            
            // اضافه کردن اکسسوری‌ها (در صورت وجود)
            if (!empty($data['accessories'])) {
                $stmt = $this->db->prepare("
                    INSERT INTO order_accessories (
                        order_id, 
                        product_id, 
                        quantity
                    ) VALUES (?, ?, ?)
                ");
                
                foreach ($data['accessories'] as $accessory) {
                    $acc_order_id = $order_id;
                    $acc_product_id = $accessory['product_id'];
                    $acc_quantity = $accessory['quantity'];
                    
                    $stmt->execute([
                        $acc_order_id,
                        $acc_product_id,
                        $acc_quantity
                    ]);
                }
            }
            
            // کسر از کیف پول (در صورت استفاده)
            if ($wallet_used > 0) {
                $wallet = new Wallet($this->db);
                $wallet->debit(
                    $user_id,
                    $wallet_used,
                    'استفاده در سفارش #' . $order_number,
                    $order_id
                );
            }
            
            $this->db->commit();
            return $order_id;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Order creation error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * دریافت سفارش بر اساس ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT o.*, u.full_name, u.email as customer_email, u.mobile, u.customer_type
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت آیتم‌های یک سفارش
     */
    public function getOrderItems($order_id) {
        $stmt = $this->db->prepare("
            SELECT oi.*, p.name as product_name, p.code as product_code
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت اکسسوری‌های یک سفارش
     */
    public function getOrderAccessories($order_id) {
        $stmt = $this->db->prepare("
            SELECT oa.*, p.name as product_name, p.code as product_code
            FROM order_accessories oa
            LEFT JOIN products p ON oa.product_id = p.id
            WHERE oa.order_id = ?
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت سفارش‌های یک کاربر
     */
    public function getUserOrders($user_id, $limit = null, $offset = 0) {
        $sql = "
            SELECT o.*, 
                   COUNT(oi.id) as items_count,
                   COALESCE(SUM(oi.quantity), 0) as total_quantity
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = ?
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت همه سفارش‌ها (برای پنل ادمین)
     */
    public function getAllOrders($limit = 20, $offset = 0, $status = null) {
        $sql = "
            SELECT o.*, 
                   u.full_name,
                   u.mobile,
                   u.customer_type,
                   COUNT(oi.id) as items_count,
                   COALESCE(SUM(oi.quantity), 0) as total_quantity
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($status) {
            $sql .= " AND o.status = ?";
            $params[] = $status;
        }
        
        $sql .= " GROUP BY o.id ORDER BY o.created_at DESC";
        $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت همه سفارش‌ها (قدیمی)
     */
    public function getAll($filters = [], $limit = null, $offset = 0) {
        $sql = "
            SELECT o.*, 
                   u.full_name as customer_name,
                   COUNT(oi.id) as items_count,
                   COALESCE(SUM(oi.quantity), 0) as total_quantity
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND o.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND o.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(o.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(o.created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        $sql .= " GROUP BY o.id ORDER BY o.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * بروزرسانی وضعیت سفارش
     */
    public function updateStatus($order_id, $status) {
        $stmt = $this->db->prepare("
            UPDATE orders 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        return $stmt->execute([$status, $order_id]);
    }

    /**
     * تغییر وضعیت سفارش با ثبت تاریخچه
     */
    public function changeStatus($order_id, $new_status, $changed_by = null) {
        try {
            $this->db->beginTransaction();
            
            // آپدیت وضعیت
            $stmt = $this->db->prepare("
                UPDATE orders 
                SET status = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$new_status, $order_id]);
            
            // ثبت تاریخچه
            $stmt = $this->db->prepare("
                INSERT INTO order_history (order_id, status, changed_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$order_id, $new_status, $changed_by]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Change status error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * تایید سفارش توسط مدیر
     */
    public function approve($order_id, $manager_type, $approved_by) {
        try {
            $field = $manager_type . '_approved';
            $date_field = $manager_type . '_approved_at';
            $by_field = $manager_type . '_approved_by';
            
            $stmt = $this->db->prepare("
                UPDATE orders 
                SET {$field} = 1, 
                    {$date_field} = NOW(),
                    {$by_field} = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$approved_by, $order_id]);
            
            // بررسی آیا همه تایید کردن
            $order = $this->getById($order_id);
            if ($order['warehouse_approved'] && $order['sales_approved'] && $order['financial_approved']) {
                // همه تایید کردن، وضعیت رو به approved تغییر بده
                $this->changeStatus($order_id, 'approved', $approved_by);
                
                // پردازش قوانین کیف پول
                $this->processWalletRulesForUser($order['user_id']);
            }
            
            // ثبت تاریخچه
            $stmt = $this->db->prepare("
                INSERT INTO order_history (order_id, status, changed_by, notes, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $notes = "تایید توسط " . $this->translateManagerType($manager_type);
            $stmt->execute([$order_id, 'approved_' . $manager_type, $approved_by, $notes]);
            
            return true;
            
        } catch (Exception $e) {
            error_log('Approve error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * پردازش قوانین کیف پول برای کاربر
     */
    public function processWalletRulesForUser($user_id) {
        try {
            // گرفتن قوانین فعال به ترتیب اولویت
            $stmt = $this->db->query("
                SELECT * FROM wallet_rules 
                WHERE is_active = 1 
                ORDER BY priority ASC
            ");
            $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($rules)) {
                return false;
            }
            
            foreach ($rules as $rule) {
                $applied = $this->checkAndApplyWalletRule($user_id, $rule);
                if ($applied) {
                    return true; // فقط یک قانون اعمال میشه
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log('Wallet rules error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * بررسی و اعمال یک قانون کیف پول
     */
    private function checkAndApplyWalletRule($user_id, $rule) {
        $minOrders = (int)$rule['min_orders'];
        $minAmount = (float)$rule['min_amount'];
        $daysPeriod = (int)$rule['days_period'];
        $rewardAmount = (float)$rule['reward_amount'];
        
        // پیدا کردن سفارشات approved که هنوز استفاده نشدن
        $stmt = $this->db->prepare("
            SELECT id, final_amount, created_at 
            FROM orders 
            WHERE user_id = ? 
            AND wallet_rule_applied = 0
            AND status = 'approved'
            AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY created_at ASC
        ");
        $stmt->execute([$user_id, $daysPeriod]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // بررسی شرایط
        $orderCount = count($orders);
        $totalAmount = array_sum(array_column($orders, 'final_amount'));
        
        if ($orderCount >= $minOrders && $totalAmount >= $minAmount) {
            // شرایط برقراره - اعمال قانون
            
            // انتخاب سفارشاتی که باید علامت بخورن
            $ordersToMark = array_slice($orders, 0, $minOrders);
            $orderIds = array_column($ordersToMark, 'id');
            
            $this->db->beginTransaction();
            
            try {
                // علامت‌گذاری سفارشات
                $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
                $stmtMark = $this->db->prepare("
                    UPDATE orders 
                    SET wallet_rule_applied = 1, 
                        wallet_rule_id = ?
                    WHERE id IN ($placeholders)
                ");
                $stmtMark->execute(array_merge([$rule['id']], $orderIds));
                
                // اضافه کردن پاداش به کیف پول کاربر
                $stmtWallet = $this->db->prepare("
                    UPDATE users 
                    SET wallet_balance = wallet_balance + ? 
                    WHERE id = ?
                ");
                $stmtWallet->execute([$rewardAmount, $user_id]);
                
                // ثبت تراکنش کیف پول
                $stmtTransaction = $this->db->prepare("
                    INSERT INTO wallet_transactions 
                    (user_id, amount, transaction_type, description, rule_id) 
                    VALUES (?, ?, 'credit', ?, ?)
                ");
                $description = "پاداش قانون کیف پول: {$rule['name']} - {$minOrders} سفارش در {$daysPeriod} روز";
                $stmtTransaction->execute([$user_id, $rewardAmount, $description, $rule['id']]);
                
                $this->db->commit();
                return true;
                
            } catch (Exception $e) {
                $this->db->rollBack();
                error_log("Wallet rule error: " . $e->getMessage());
                return false;
            }
        }
        
        return false;
    }

    /**
     * دریافت تاریخچه سفارش
     */
    public function getOrderHistory($order_id) {
        $stmt = $this->db->prepare("
            SELECT oh.*, u.full_name as user_name
            FROM order_history oh
            LEFT JOIN users u ON oh.changed_by = u.id
            WHERE oh.order_id = ?
            ORDER BY oh.created_at DESC
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * حذف سفارش
     */
    public function delete($order_id) {
        try {
            $this->db->beginTransaction();
            
            // حذف آیتم‌های سفارش
            $stmt = $this->db->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            
            // حذف اکسسوری‌ها
            $stmt = $this->db->prepare("DELETE FROM order_accessories WHERE order_id = ?");
            $stmt->execute([$order_id]);
            
            // حذف تاریخچه
            $stmt = $this->db->prepare("DELETE FROM order_history WHERE order_id = ?");
            $stmt->execute([$order_id]);
            
            // حذف سفارش
            $stmt = $this->db->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * تعداد سفارش‌ها - پشتیبانی از string و array
     */
    public function count($status = null) {
        $sql = "SELECT COUNT(*) FROM orders WHERE 1=1";
        $params = [];
        
        // پشتیبانی از هر دو فرمت
        if (is_array($status)) {
            if (!empty($status['status'])) {
                $sql .= " AND status = ?";
                $params[] = $status['status'];
            }
            if (!empty($status['user_id'])) {
                $sql .= " AND user_id = ?";
                $params[] = $status['user_id'];
            }
        } elseif ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * تولید شماره سفارش
     */
    private function generateOrderNumber() {
        // فرمت: ORD-YYYYMMDD-XXXX
        $date = date('Ymd');
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM orders 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        $count = $stmt->fetchColumn() + 1;
        
        return 'ORD-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * دریافت آمار سفارش‌ها
     */
    public function getStats($user_id = null) {
        $stats = [];
        
        $where = $user_id ? "WHERE user_id = $user_id" : "";
        
        // تعداد کل سفارش‌ها
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders $where");
        $stmt->execute();
        $stats['total'] = $stmt->fetchColumn();
        
        // سفارش‌های در انتظار
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders $where " . ($where ? "AND" : "WHERE") . " status = 'pending'");
        $stmt->execute();
        $stats['pending'] = $stmt->fetchColumn();
        
        // سفارش‌های تایید شده
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders $where " . ($where ? "AND" : "WHERE") . " status = 'approved'");
        $stmt->execute();
        $stats['approved'] = $stmt->fetchColumn();
        
        // مجموع فروش
        $stmt = $this->db->prepare("SELECT SUM(final_amount) FROM orders $where");
        $stmt->execute();
        $stats['total_sales'] = $stmt->fetchColumn() ?? 0;
        
        return $stats;
    }

    /**
     * جستجو در سفارش‌ها
     */
    public function search($term, $limit = 20) {
        $stmt = $this->db->prepare("
            SELECT o.*, u.full_name as customer_name
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?
            ORDER BY o.created_at DESC
            LIMIT ?
        ");
        
        $searchTerm = "%$term%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ترجمه وضعیت سفارش
     */
    public static function translateStatus($status) {
        $translations = [
            'pending' => 'در انتظار تایید',
            'approved' => 'تایید شده',
            'confirmed' => 'تایید شده',
            'processing' => 'در حال پردازش',
            'preparing' => 'در حال آماده‌سازی',
            'ready' => 'آماده ارسال',
            'shipped' => 'ارسال شده',
            'delivered' => 'تحویل شده',
            'cancelled' => 'لغو شده',
            'refunded' => 'مرجوع شده'
        ];
        
        return $translations[$status] ?? $status;
    }

    /**
     * ترجمه روش پرداخت
     */
    public static function translatePaymentMethod($method) {
        $translations = [
            'cash' => 'نقدی',
            'check' => 'چک',
            'wallet' => 'کیف پول'
        ];
        
        return $translations[$method] ?? $method;
    }

    /**
     * ترجمه نوع مدیر
     */
    private function translateManagerType($type) {
        $translations = [
            'warehouse' => 'مدیر انبار',
            'sales' => 'مدیر فروش',
            'financial' => 'مدیر مالی'
        ];
        
        return $translations[$type] ?? $type;
    }

    /**
     * دریافت رنگ badge برای وضعیت
     */
    public static function getStatusColor($status) {
        $colors = [
            'pending' => 'warning',
            'approved' => 'success',
            'confirmed' => 'info',
            'processing' => 'primary',
            'preparing' => 'info',
            'ready' => 'secondary',
            'shipped' => 'dark',
            'delivered' => 'success',
            'cancelled' => 'danger',
            'refunded' => 'dark'
        ];
        
        return $colors[$status] ?? 'secondary';
    }

    /**
     * بررسی اینکه آیا این اولین سفارش کاربر است یا نه
     */
    public function isFirstOrder($user_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as order_count 
                FROM orders 
                WHERE user_id = ? AND status != 'cancelled'
            ");
            $stmt->execute([$user_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return ($result['order_count'] == 0);
        } catch (Exception $e) {
            error_log('Error checking first order: ' . $e->getMessage());
            return false;
        }
    }
}
?>
