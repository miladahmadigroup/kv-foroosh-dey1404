<?php
class Product {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($data) {
        try {
            $this->conn->beginTransaction();

            $query = "INSERT INTO products (name, code, description, main_image_url, video_url,
                     price_representative, price_partner, price_expert, price_consumer, is_active, is_accessory) 
                     VALUES (:name, :code, :description, :main_image_url, :video_url,
                     :price_representative, :price_partner, :price_expert, :price_consumer, :is_active, :is_accessory)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':code', $data['code']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':main_image_url', $data['main_image_url']);
            $stmt->bindParam(':video_url', $data['video_url']);
            $stmt->bindParam(':price_representative', $data['price_representative']);
            $stmt->bindParam(':price_partner', $data['price_partner']);
            $stmt->bindParam(':price_expert', $data['price_expert']);
            $stmt->bindParam(':price_consumer', $data['price_consumer']);
            $is_active = isset($data['is_active']) ? (int)$data['is_active'] : 1;
            $is_accessory = isset($data['is_accessory']) ? (int)$data['is_accessory'] : 0;
            $stmt->bindParam(':is_active', $is_active);
            $stmt->bindParam(':is_accessory', $is_accessory);
            
            $stmt->execute();
            $product_id = $this->conn->lastInsertId();

            if (!empty($data['category_ids']) && is_array($data['category_ids'])) {
                $this->addProductCategories($product_id, $data['category_ids']);
            }

            if (!empty($data['gallery_urls_json'])) {
                $gallery_urls = json_decode($data['gallery_urls_json'], true);
                if (is_array($gallery_urls)) {
                    $this->addGalleryUrls($product_id, $gallery_urls);
                }
            }

            $this->conn->commit();
            return $product_id;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT * FROM products WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($product) {
                $product['categories'] = $this->getProductCategories($id);
                $product['category_names'] = implode(', ', array_column($product['categories'], 'name'));
                $product['gallery_urls'] = $this->getGalleryUrls($id);
            }
            
            return $product;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $this->conn->beginTransaction();

            // فیلدهایی که نباید در UPDATE جدول products باشن
            $excluded_fields = ['category_ids', 'gallery_urls_json', 'categories', 'category_names', 'gallery_urls', 'id', 'created_at', 'updated_at', 'is_accessory'];
            
            $fields = [];
            $params = [':id' => $id];
            
            foreach ($data as $key => $value) {
                if (!in_array($key, $excluded_fields)) {
                    $fields[] = "`$key` = :$key";
                    $params[":$key"] = $value;
                }
            }
            
            if (!empty($fields)) {
                $query = "UPDATE products SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->execute($params);
            }

            if (isset($data['category_ids'])) {
                $this->updateProductCategories($id, $data['category_ids']);
            }

            if (isset($data['gallery_urls_json'])) {
                $gallery_urls = json_decode($data['gallery_urls_json'], true);
                $this->updateGalleryUrls($id, $gallery_urls ?: []);
            }

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function delete($id) {
        try {
            $this->conn->beginTransaction();

            $this->conn->prepare("DELETE FROM product_categories WHERE product_id = :id")->execute([':id' => $id]);
            $this->conn->prepare("DELETE FROM product_gallery WHERE product_id = :id")->execute([':id' => $id]);
            $this->conn->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $id]);

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getAll($limit = null, $offset = 0, $search = '', $category_id = null) {
        try {
            $where_conditions = ["p.is_active = 1"];
            $params = [];
            
            if (!empty($search)) {
                $where_conditions[] = "(p.name LIKE :search OR p.code LIKE :search OR p.description LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if ($category_id) {
                $where_conditions[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id = :category_id)";
                $params[':category_id'] = $category_id;
            }
            
            $where_clause = "WHERE " . implode(' AND ', $where_conditions);
            
            $limit_clause = "";
            if ($limit) {
                $limit_clause = "LIMIT :offset, :limit";
                $params[':offset'] = $offset;
                $params[':limit'] = $limit;
            }
            
            $query = "SELECT p.*, 
                        GROUP_CONCAT(c.name SEPARATOR ', ') as category_name
                     FROM products p 
                     LEFT JOIN product_categories pc ON p.id = pc.product_id
                     LEFT JOIN categories c ON pc.category_id = c.id 
                     $where_clause 
                     GROUP BY p.id
                     ORDER BY p.created_at DESC 
                     $limit_clause";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                if ($key == ':offset' || $key == ':limit') {
                    $stmt->bindValue($key, (int)$value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // متد جدید برای نمایش همه محصولات در پنل ادمین
    public function getAllAdmin($limit = null, $offset = 0, $search = '', $category_id = null) {
        try {
            $where_conditions = ["1=1"]; // بدون فیلتر وضعیت برای نمایش همه محصولات
            $params = [];
            
            if (!empty($search)) {
                $where_conditions[] = "(p.name LIKE :search OR p.code LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if ($category_id) {
                $where_conditions[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id = :category_id)";
                $params[':category_id'] = $category_id;
            }
            
            $where_clause = "WHERE " . implode(' AND ', $where_conditions);
            
            $limit_clause = "";
            if ($limit) {
                $limit_clause = "LIMIT :offset, :limit";
                $params[':offset'] = $offset;
                $params[':limit'] = $limit;
            }
            
            $query = "SELECT p.*, 
                        COALESCE(GROUP_CONCAT(c.name SEPARATOR ', '), 'بدون دسته‌بندی') as category_name
                     FROM products p 
                     LEFT JOIN product_categories pc ON p.id = pc.product_id
                     LEFT JOIN categories c ON pc.category_id = c.id 
                     $where_clause 
                     GROUP BY p.id
                     ORDER BY p.created_at DESC 
                     $limit_clause";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                if ($key == ':offset' || $key == ':limit') {
                    $stmt->bindValue($key, (int)$value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function count($search = '', $category_id = null) {
        try {
            $where_conditions = ["p.is_active = 1"];
            $params = [];
            
            if (!empty($search)) {
                $where_conditions[] = "(p.name LIKE :search OR p.code LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if ($category_id) {
                $where_conditions[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id = :category_id)";
                $params[':category_id'] = $category_id;
            }
            
            $where_clause = "WHERE " . implode(' AND ', $where_conditions);
            
            $query = "SELECT COUNT(DISTINCT p.id) as total FROM products p 
                     LEFT JOIN product_categories pc ON p.id = pc.product_id
                     $where_clause";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    // متد جدید برای شمارش همه محصولات در پنل ادمین
    public function countAdmin($search = '', $category_id = null) {
        try {
            $where_conditions = ["1=1"]; // بدون فیلتر وضعیت برای شمارش همه محصولات
            $params = [];
            
            if (!empty($search)) {
                $where_conditions[] = "(p.name LIKE :search OR p.code LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if ($category_id) {
                $where_conditions[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id = :category_id)";
                $params[':category_id'] = $category_id;
            }
            
            $where_clause = "WHERE " . implode(' AND ', $where_conditions);
            
            $query = "SELECT COUNT(DISTINCT p.id) as total FROM products p 
                     LEFT JOIN product_categories pc ON p.id = pc.product_id
                     $where_clause";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    private function addProductCategories($product_id, $category_ids) {
        try {
            foreach ($category_ids as $category_id) {
                $query = "INSERT INTO product_categories (product_id, category_id) VALUES (:product_id, :category_id)";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':product_id', $product_id);
                $stmt->bindParam(':category_id', $category_id);
                $stmt->execute();
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    private function updateProductCategories($product_id, $category_ids) {
        try {
            $delete_query = "DELETE FROM product_categories WHERE product_id = :product_id";
            $delete_stmt = $this->conn->prepare($delete_query);
            $delete_stmt->bindParam(':product_id', $product_id);
            $delete_stmt->execute();

            if (!empty($category_ids) && is_array($category_ids)) {
                return $this->addProductCategories($product_id, $category_ids);
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getProductCategories($product_id) {
        try {
            $query = "SELECT c.* FROM categories c 
                     INNER JOIN product_categories pc ON c.id = pc.category_id 
                     WHERE pc.product_id = :product_id 
                     ORDER BY c.name";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    private function addGalleryUrls($product_id, $urls) {
        try {
            foreach ($urls as $index => $url) {
                $query = "INSERT INTO product_gallery (product_id, image_url, sort_order) 
                         VALUES (:product_id, :image_url, :sort_order)";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':product_id', $product_id);
                $stmt->bindParam(':image_url', $url);
                $stmt->bindParam(':sort_order', $index);
                $stmt->execute();
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    private function updateGalleryUrls($product_id, $urls) {
        try {
            $delete_query = "DELETE FROM product_gallery WHERE product_id = :product_id";
            $delete_stmt = $this->conn->prepare($delete_query);
            $delete_stmt->bindParam(':product_id', $product_id);
            $delete_stmt->execute();

            if (!empty($urls)) {
                return $this->addGalleryUrls($product_id, $urls);
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getGalleryUrls($product_id) {
        try {
            $query = "SELECT image_url FROM product_gallery WHERE product_id = :product_id ORDER BY sort_order";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'image_url');
        } catch (PDOException $e) {
            return [];
        }
    }

    public function deleteImage($image_id) {
        try {
            $query = "DELETE FROM product_gallery WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $image_id);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function toggleStatus($id) {
        try {
            $query = "UPDATE products SET is_active = !is_active WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function codeExists($code, $exclude_id = null) {
        try {
            $query = "SELECT id FROM products WHERE code = :code";
            $params = [':code' => $code];
            
            if ($exclude_id) {
                $query .= " AND id != :id";
                $params[':id'] = $exclude_id;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getPrice($product_id, $customer_type) {
        try {
            $price_field = 'price_consumer';
            
            switch ($customer_type) {
                case 'representative':
                    $price_field = 'price_representative';
                    break;
                case 'partner':
                    $price_field = 'price_partner';
                    break;
                case 'expert':
                    $price_field = 'price_expert';
                    break;
                case 'consumer':
                default:
                    $price_field = 'price_consumer';
                    break;
            }
            
            $query = "SELECT $price_field as price FROM products WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['price'] : 0;
        } catch (PDOException $e) {
            return 0;
        }
    }
}
?>
