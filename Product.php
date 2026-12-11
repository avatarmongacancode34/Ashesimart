<?php
/**
 * classes/Product.php
 *
 * Everything to do with the "products" table: searching for the
 * storefront, vendor CRUD (create, read, update, delete), and cart details.
 */

require_once __DIR__ . '/Model.php';

class Product extends Model
{
    protected $table = 'products';

    // The only categories allowed for shops and products.
    const CATEGORIES = ['Food', 'Fashion', 'Beauty', 'Electronics', 'Stationery', 'Services', 'Other'];

    /**
     * Price after discount, rounded to 2 decimal places.
     * Example: finalPrice(120, 15) -> 102.00
     */
    public static function finalPrice($price, $discountPercent)
    {
        return round($price * (100 - $discountPercent) / 100, 2);
    }

    /* ===============================================================
     * Storefront
     * =============================================================== */

    /**
     * Search products for the storefront. Only shows products that are
     * in stock AND belong to an approved shop.
     *
     * We build the SQL step by step: each filter adds a "?" and a value.
     */
    public function search($keyword, $category, $sort)
    {
        $sql = "SELECT products.*, shops.shop_name
                FROM products
                JOIN shops ON products.shop_id = shops.id
                WHERE shops.status = 'approved' AND products.stock > 0";
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (products.name LIKE ? OR products.description LIKE ? OR shops.shop_name LIKE ?)';
            $like = '%' . $keyword . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if (in_array($category, self::CATEGORIES, true)) {
            $sql .= ' AND products.category = ?';
            $params[] = $category;
        }

        // ORDER BY cannot use a "?" placeholder, so we never put user input there.
        // Instead we choose from a fixed list of our own SQL (a "whitelist").
        $finalPriceSql = 'products.price * (100 - products.discount_percent) / 100';
        if ($sort === 'price_low') {
            $sql .= " ORDER BY $finalPriceSql ASC";
        } elseif ($sort === 'price_high') {
            $sql .= " ORDER BY $finalPriceSql DESC";
        } else {
            $sql .= ' ORDER BY products.id DESC'; // newest first
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * One product that buyers are allowed to buy (its shop is approved).
     * Returns false if it does not exist or its shop is not approved.
     */
    public function findAvailableById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT products.*, shops.shop_name
             FROM products
             JOIN shops ON products.shop_id = shops.id
             WHERE products.id = ? AND shops.status = 'approved'"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Turn the session cart [product_id => quantity] into full details
     * for the cart and checkout pages.
     * Returns: ['items' => [...], 'total' => 123.45]
     * Products that are no longer available are skipped.
     */
    public function getCartItems($cart)
    {
        $items = [];
        $total = 0;

        foreach ($cart as $productId => $quantity) {
            $product = $this->findAvailableById($productId);
            if (!$product) {
                continue; // deleted or shop not approved: skip it
            }

            $unitPrice = self::finalPrice($product['price'], $product['discount_percent']);
            $lineTotal = $unitPrice * $quantity;

            $product['quantity']   = $quantity;
            $product['unit_price'] = $unitPrice;
            $product['line_total'] = $lineTotal;

            $items[] = $product;
            $total += $lineTotal;
        }

        return ['items' => $items, 'total' => $total];
    }

    /* ===============================================================
     * Vendor CRUD — every method takes $shopId and uses
     * "AND shop_id = ?" so vendors can only touch THEIR OWN products.
     * =============================================================== */

    public function findByShop($shopId)
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE shop_id = ? ORDER BY id DESC');
        $stmt->execute([$shopId]);
        return $stmt->fetchAll();
    }

    public function findByIdForShop($id, $shopId)
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? AND shop_id = ?');
        $stmt->execute([$id, $shopId]);
        return $stmt->fetch();
    }

    /**
     * $data keys: name, description, category, price, discount_percent, stock, image_path
     */
    public function create($shopId, $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (shop_id, name, description, category, price, discount_percent, stock, image_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $shopId,
            $data['name'],
            $data['description'],
            $data['category'],
            $data['price'],
            $data['discount_percent'],
            $data['stock'],
            $data['image_path'],
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $shopId, $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET name = ?, description = ?, category = ?, price = ?,
                 discount_percent = ?, stock = ?, image_path = ?
             WHERE id = ? AND shop_id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['description'],
            $data['category'],
            $data['price'],
            $data['discount_percent'],
            $data['stock'],
            $data['image_path'],
            $id,
            $shopId,
        ]);
    }

    /**
     * Returns true if a product was deleted (false if it was not this shop's product).
     */
    public function deleteForShop($id, $shopId)
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ? AND shop_id = ?');
        $stmt->execute([$id, $shopId]);
        return $stmt->rowCount() > 0;
    }

    /* ===============================================================
     * Admin
     * =============================================================== */

    public function findAllWithShop()
    {
        $stmt = $this->db->prepare(
            'SELECT products.*, shops.shop_name
             FROM products
             JOIN shops ON products.shop_id = shops.id
             ORDER BY products.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
