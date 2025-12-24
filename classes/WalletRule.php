<?php
// classes/WalletRule.php
class WalletRule {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ایجاد قانون جدید
    public function create($data) {
        try {
            $query = "INSERT INTO wallet_rules (name, min_orders, min_amount, days_period, 
                     reward_amount, priority) 
                     VALUES (:name, :min_orders, :min_amount, :days_period, 
                     :reward_amount, :priority)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':min_orders', $data['min_orders']);
            $stmt->bindParam(':min_amount', $data['min_amount']);
            $stmt->bindParam(':days_period', $data['days_period']);
            $stmt->bindParam(':reward_amount', $data['reward_amount']);
            $stmt->bindParam(':priority', $data['priority'] ?? 0);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // دریافت همه قوانین
    public function getAll($active_only = false) {
        try {
            $where_clause = $active_only ? "WHERE is_active = 1" : "";
            
            $query = "SELECT * FROM wallet_rules $where_clause ORDER BY priority DESC, reward_amount DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت قانون بر اساس ID
    public function getById($id) {
        try {
            $query = "SELECT * FROM wallet_rules WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // بروزرسانی قانون
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            foreach ($data as $key => $value) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            
            if (empty($fields)) return false;
            
            $query = "UPDATE wallet_rules SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            return false;
        }
    }

    // حذف قانون
    public function delete($id) {
        try {
            $query = "DELETE FROM wallet_rules WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // اعمال قوانین کیف پول برای کاربر
    public function applyRules($user_id) {
        try {
            $rules = $this->getAll(true); // فقط قوانین فعال
            
            foreach ($rules as $rule) {
                if ($this->checkRuleConditions($user_id, $rule)) {
                    // بررسی اینکه این قانون قبلاً اعمال نشده باشد
                    if (!$this->isRuleAlreadyApplied($user_id, $rule['id'], $rule['days_period'])) {
                        $this->applyRule($user_id, $rule);
                        // فقط یک قانون (با بالاترین اولویت) اعمال می‌شود
                        break;
                    }
                }
            }
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // بررسی شرایط قانون
    private function checkRuleConditions($user_id, $rule) {
        try {
            $query = "SELECT COUNT(*) as order_count, 
                            COALESCE(SUM(final_amount), 0) as total_amount
                     FROM orders 
                     WHERE user_id = :user_id 
                     AND status = 'approved' 
                     AND created_at >= DATE_SUB(NOW(), INTERVAL :days_period DAY)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':days_period', $rule['days_period']);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return ($result['order_count'] >= $rule['min_orders'] && 
                   $result['total_amount'] >= $rule['min_amount']);
        } catch (PDOException $e) {
            return false;
        }
    }

    // بررسی اینکه قانون قبلاً اعمال شده یا نه
    private function isRuleAlreadyApplied($user_id, $rule_id, $days_period) {
        try {
            $query = "SELECT COUNT(*) as count
                     FROM wallet_transactions 
                     WHERE user_id = :user_id 
                     AND rule_id = :rule_id 
                     AND transaction_type = 'credit'
                     AND created_at >= DATE_SUB(NOW(), INTERVAL :days_period DAY)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':rule_id', $rule_id);
            $stmt->bindParam(':days_period', $days_period);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['count'] > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    // اعمال قانون و شارژ کیف پول
    private function applyRule($user_id, $rule) {
        try {
            $wallet = new Wallet($this->conn);
            $description = "اعمال قانون: {$rule['name']} - پاداش وفاداری";
            
            return $wallet->credit($user_id, $rule['reward_amount'], $description, $rule['id']);
        } catch (Exception $e) {
            return false;
        }
    }

    // دریافت قوانین قابل اعمال برای کاربر
    public function getApplicableRulesForUser($user_id) {
        try {
            $applicable_rules = [];
            $rules = $this->getAll(true);
            
            foreach ($rules as $rule) {
                $user_stats = $this->getUserStatsForRule($user_id, $rule['days_period']);
                
                $rule['user_progress'] = [
                    'current_orders' => $user_stats['order_count'],
                    'current_amount' => $user_stats['total_amount'],
                    'orders_needed' => max(0, $rule['min_orders'] - $user_stats['order_count']),
                    'amount_needed' => max(0, $rule['min_amount'] - $user_stats['total_amount']),
                    'is_qualified' => ($user_stats['order_count'] >= $rule['min_orders'] && 
                                     $user_stats['total_amount'] >= $rule['min_amount']),
                    'already_applied' => $this->isRuleAlreadyApplied($user_id, $rule['id'], $rule['days_period'])
                ];
                
                $applicable_rules[] = $rule;
            }
            
            return $applicable_rules;
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت آمار کاربر برای قانون خاص
    private function getUserStatsForRule($user_id, $days_period) {
        try {
            $query = "SELECT COUNT(*) as order_count, 
                            COALESCE(SUM(final_amount), 0) as total_amount
                     FROM orders 
                     WHERE user_id = :user_id 
                     AND status = 'approved' 
                     AND created_at >= DATE_SUB(NOW(), INTERVAL :days_period DAY)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':days_period', $days_period);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['order_count' => 0, 'total_amount' => 0];
        } catch (PDOException $e) {
            return ['order_count' => 0, 'total_amount' => 0];
        }
    }

    // تغییر وضعیت فعال/غیرفعال
    public function toggleStatus($id) {
        try {
            $query = "UPDATE wallet_rules SET is_active = !is_active WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // دریافت آمار اعمال قوانین
    public function getRuleApplicationStats($rule_id = null) {
        try {
            $where_clause = "";
            $params = [];
            
            if ($rule_id) {
                $where_clause = "WHERE wt.rule_id = :rule_id";
                $params[':rule_id'] = $rule_id;
            } else {
                $where_clause = "WHERE wt.rule_id IS NOT NULL";
            }
            
            $query = "SELECT wr.name, wr.reward_amount,
                            COUNT(wt.id) as applications_count,
                            SUM(wt.amount) as total_rewarded,
                            COUNT(DISTINCT wt.user_id) as unique_users
                     FROM wallet_transactions wt
                     INNER JOIN wallet_rules wr ON wt.rule_id = wr.id
                     $where_clause
                     AND wt.transaction_type = 'credit'
                     GROUP BY wt.rule_id, wr.name, wr.reward_amount
                     ORDER BY total_rewarded DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}
?>