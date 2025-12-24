<?php
// classes/Wallet.php
class Wallet {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // دریافت موجودی کیف پول کاربر
    public function getBalance($user_id) {
        try {
            $query = "SELECT wallet_balance FROM users WHERE id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['wallet_balance'] : 0;
        } catch (PDOException $e) {
            return 0;
        }
    }

    // شارژ کیف پول (اضافه کردن مبلغ)
    public function credit($user_id, $amount, $description, $rule_id = null, $order_id = null) {
        try {
            $this->conn->beginTransaction();

            // اضافه کردن تراکنش
            $query = "INSERT INTO wallet_transactions (user_id, amount, transaction_type, description, rule_id, order_id) 
                     VALUES (:user_id, :amount, 'credit', :description, :rule_id, :order_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':rule_id', $rule_id);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();

            // بروزرسانی موجودی کاربر
            $query = "UPDATE users SET wallet_balance = wallet_balance + :amount WHERE id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    // برداشت از کیف پول
    public function debit($user_id, $amount, $description, $rule_id = null, $order_id = null) {
        try {
            // بررسی موجودی کافی
            $balance = $this->getBalance($user_id);
            if ($balance < $amount) {
                return false;
            }

            $this->conn->beginTransaction();

            // اضافه کردن تراکنش
            $query = "INSERT INTO wallet_transactions (user_id, amount, transaction_type, description, rule_id, order_id) 
                     VALUES (:user_id, :amount, 'debit', :description, :rule_id, :order_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':rule_id', $rule_id);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();

            // کم کردن از موجودی کاربر
            $query = "UPDATE users SET wallet_balance = wallet_balance - :amount WHERE id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    // دریافت تاریخچه تراکنش‌های کاربر
    public function getTransactions($user_id, $limit = 20, $offset = 0) {
        try {
            $query = "SELECT wt.*, wr.name as rule_name, o.order_number
                     FROM wallet_transactions wt
                     LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
                     LEFT JOIN orders o ON wt.order_id = o.id
                     WHERE wt.user_id = :user_id
                     ORDER BY wt.created_at DESC
                     LIMIT :offset, :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت آمار کیف پول کاربر
    public function getUserWalletStats($user_id) {
        try {
            $query = "SELECT 
                        COUNT(CASE WHEN transaction_type = 'credit' THEN 1 END) as total_credits,
                        COUNT(CASE WHEN transaction_type = 'debit' THEN 1 END) as total_debits,
                        SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credited,
                        SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debited
                     FROM wallet_transactions 
                     WHERE user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [
                'total_credits' => 0,
                'total_debits' => 0,
                'total_credited' => 0,
                'total_debited' => 0
            ];
        }
    }

    // دریافت گزارش کیف پول همه کاربران (برای مدیر سیستم)
    public function getAllUsersWalletReport($limit = 50, $offset = 0) {
        try {
            $query = "SELECT u.id, u.full_name, u.username, u.customer_type, u.wallet_balance,
                        COUNT(wt.id) as transaction_count,
                        SUM(CASE WHEN wt.transaction_type = 'credit' THEN wt.amount ELSE 0 END) as total_credited,
                        SUM(CASE WHEN wt.transaction_type = 'debit' THEN wt.amount ELSE 0 END) as total_debited,
                        MAX(wt.created_at) as last_transaction
                     FROM users u
                     LEFT JOIN wallet_transactions wt ON u.id = wt.user_id
                     WHERE u.user_role = 'customer'
                     GROUP BY u.id
                     ORDER BY u.wallet_balance DESC
                     LIMIT :offset, :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت تراکنش‌های اخیر (برای مدیر سیستم)
    public function getRecentTransactions($limit = 50) {
        try {
            $query = "SELECT wt.*, u.full_name, u.username, wr.name as rule_name, o.order_number
                     FROM wallet_transactions wt
                     INNER JOIN users u ON wt.user_id = u.id
                     LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
                     LEFT JOIN orders o ON wt.order_id = o.id
                     ORDER BY wt.created_at DESC
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // شمارش تراکنش‌های کاربر
    public function countUserTransactions($user_id) {
        try {
            $query = "SELECT COUNT(*) as total FROM wallet_transactions WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    // شمارش کل کاربران با کیف پول
    public function countUsersWithWallet() {
        try {
            $query = "SELECT COUNT(*) as total FROM users WHERE wallet_balance > 0 AND user_role = 'customer'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    // تنظیم مستقیم موجودی (برای مدیر سیستم)
    public function setBalance($user_id, $new_balance, $reason = '') {
        try {
            $current_balance = $this->getBalance($user_id);
            $difference = $new_balance - $current_balance;
            
            if ($difference == 0) {
                return true;
            }
            
            if ($difference > 0) {
                return $this->credit($user_id, $difference, $reason ?: 'تنظیم موجودی توسط مدیر سیستم');
            } else {
                return $this->debit($user_id, abs($difference), $reason ?: 'تنظیم موجودی توسط مدیر سیستم');
            }
        } catch (PDOException $e) {
            return false;
        }
    }

    // محاسبه کل موجودی همه کیف پول‌ها
    public function getTotalWalletBalance() {
        try {
            $query = "SELECT SUM(wallet_balance) as total FROM users WHERE user_role = 'customer'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'] ?: 0;
        } catch (PDOException $e) {
            return 0;
        }
    }
}
?>