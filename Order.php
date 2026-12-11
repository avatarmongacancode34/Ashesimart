<?php
/**
 * classes/Order.php
 *
 * Everything to do with the "orders" and "order_items" tables:
 * placing orders from the cart, listing orders, and updating status.
 */

require_once __DIR__ . '/Model.php';
require_once __DIR__ . '/Product.php';

class Order extends Model
{
    protected $table = 'orders';

    // Status always moves forward in this order.
    const STATUSES = ['Pending', 'Accepted', 'Ready', 'Completed'];

    /**
     * The status that comes after $current, or null if the order is already Completed.
     * Example: nextStatus('Accepted') -> 'Ready'
     */
    public static function nextStatus($current)
    {
        $position = array_search($current, self::STATUSES, true);
        if ($position === false || $position === count(self::STATUSES) - 1) {
            return null;
        }
        return self::STATUSES[$position + 1];
    }

    /**
     * Turn the cart into orders. Returns how many orders were created.
     *
     * If the cart has products from 2 shops, we create 2 orders (one per shop),
     * so each vendor manages their own order.
     *
     * We use a TRANSACTION: either everything is saved, or nothing is.
     * If any step fails (e.g. not enough stock), rollBack() undoes all of it.
     *
     * Throws an Exception with a friendly message if something is wrong.
     */
    public function createFromCart($buyerId, $cartItems)
    {
        if (empty($cartItems)) {
            throw new Exception('Your cart is empty.');
        }

        // Step 1: group the cart items by shop: [shop_id => [item, item], ...]
        $itemsByShop = [];
        foreach ($cartItems as $item) {
            $itemsByShop[$item['shop_id']][] = $item;
        }

        $this->db->beginTransaction();
        try {
            foreach ($itemsByShop as $shopId => $items) {
                // Step 2: add up this shop's total
                $total = 0;
                foreach ($items as $item) {
                    $total += $item['unit_price'] * $item['quantity'];
                }

                // Step 3: create the order row
                $stmt = $this->db->prepare(
                    'INSERT INTO orders (buyer_id, shop_id, total_amount) VALUES (?, ?, ?)'
                );
                $stmt->execute([$buyerId, $shopId, $total]);
                $orderId = $this->db->lastInsertId();

                // Step 4: save each item and reduce the stock
                foreach ($items as $item) {
                    $stmt = $this->db->prepare(
                        'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$orderId, $item['id'], $item['name'], $item['unit_price'], $item['quantity']]);

                    // "AND stock >= ?" means the update only happens if there is enough stock.
                    $stmt = $this->db->prepare(
                        'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
                    );
                    $stmt->execute([$item['quantity'], $item['id'], $item['quantity']]);

                    if ($stmt->rowCount() === 0) {
                        throw new Exception('Sorry, there is not enough stock left for "' . $item['name'] . '". Please lower the quantity.');
                    }
                }
            }

            $this->db->commit(); // everything worked: save it all
            return count($itemsByShop);
        } catch (Exception $e) {
            $this->db->rollBack(); // something failed: undo everything
            throw $e;              // pass the error on to the page
        }
    }

    /**
     * A buyer's orders, newest first, with the shop's name and contact details.
     */
    public function findByBuyer($buyerId)
    {
        $stmt = $this->db->prepare(
            'SELECT orders.*, shops.shop_name, shops.whatsapp, shops.instagram, shops.snapchat
             FROM orders
             JOIN shops ON orders.shop_id = shops.id
             WHERE orders.buyer_id = ?
             ORDER BY orders.id DESC'
        );
        $stmt->execute([$buyerId]);
        return $stmt->fetchAll();
    }

    /**
     * A shop's orders, newest first, with the buyer's name and email.
     */
    public function findByShop($shopId)
    {
        $stmt = $this->db->prepare(
            'SELECT orders.*, users.full_name AS buyer_name, users.email AS buyer_email
             FROM orders
             JOIN users ON orders.buyer_id = users.id
             WHERE orders.shop_id = ?
             ORDER BY orders.id DESC'
        );
        $stmt->execute([$shopId]);
        return $stmt->fetchAll();
    }

    /**
     * The products inside one order.
     */
    public function getItems($orderId)
    {
        $stmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    /**
     * Move an order to its next status. "AND shop_id = ?" is the ownership
     * check: a vendor can only update orders placed with their own shop.
     * Returns the new status, or null if nothing changed.
     */
    public function advanceStatus($orderId, $shopId)
    {
        $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = ? AND shop_id = ?');
        $stmt->execute([$orderId, $shopId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null; // not this vendor's order
        }

        $next = self::nextStatus($order['status']);
        if ($next === null) {
            return null; // already Completed
        }

        $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND shop_id = ?');
        $stmt->execute([$next, $orderId, $shopId]);
        return $next;
    }
}
