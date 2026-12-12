<?php
/**
 * classes/Shop.php
 *
 * Everything to do with the "shops" table.
 * Each vendor owns at most one shop (vendor_id is UNIQUE in the database).
 */

require_once __DIR__ . '/Model.php';

class Shop extends Model
{
    protected $table = 'shops';

    /**
     * Get the shop that belongs to a vendor, or false if they have not made one yet.
     */
    public function findByVendor($vendorId)
    {
        $stmt = $this->db->prepare('SELECT * FROM shops WHERE vendor_id = ?');
        $stmt->execute([$vendorId]);
        return $stmt->fetch();
    }

    /**
     * Create a shop. New shops are 'pending' until an admin approves them
     * (the database sets this default for us).
     * $data is an array with keys: shop_name, category, description,
     * image_path, whatsapp, instagram, snapchat
     */
    public function create($vendorId, $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO shops (vendor_id, shop_name, category, description, image_path, whatsapp, instagram, snapchat)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $vendorId,
            $data['shop_name'],
            $data['category'],
            $data['description'],
            $data['image_path'],
            $data['whatsapp'],
            $data['instagram'],
            $data['snapchat'],
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update a shop. "AND vendor_id = ?" is the OWNERSHIP CHECK:
     * the update only happens if this vendor really owns this shop.
     */
    public function update($shopId, $vendorId, $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE shops
             SET shop_name = ?, category = ?, description = ?, image_path = ?,
                 whatsapp = ?, instagram = ?, snapchat = ?
             WHERE id = ? AND vendor_id = ?'
        );
        $stmt->execute([
            $data['shop_name'],
            $data['category'],
            $data['description'],
            $data['image_path'],
            $data['whatsapp'],
            $data['instagram'],
            $data['snapchat'],
            $shopId,
            $vendorId,
        ]);
    }

    /**
     * All shops with the owner's name and email, for the admin page.
     * JOIN connects each shop to the user who owns it.
     */
    public function findAllWithOwner()
    {
        $stmt = $this->db->prepare(
            'SELECT shops.*, users.full_name AS owner_name, users.email AS owner_email
             FROM shops
             JOIN users ON shops.vendor_id = users.id
             ORDER BY shops.status ASC, shops.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Admin approves a shop so its products appear on the storefront.
     */
    public function approve($shopId)
    {
        $stmt = $this->db->prepare("UPDATE shops SET status = 'approved' WHERE id = ?");
        $stmt->execute([$shopId]);
    }

    /**
     * Build the contact links for a shop, e.g.
     *   ['WhatsApp' => 'https://wa.me/233241234567', 'Instagram' => '...']
     * Only links the vendor filled in are included.
     * urlencode() makes sure the value is safe inside a URL.
     */
    public static function contactLinks($shop)
    {
        $links = [];
        if (!empty($shop['whatsapp'])) {
            $links['WhatsApp'] = 'https://wa.me/' . urlencode($shop['whatsapp']);
        }
        if (!empty($shop['instagram'])) {
            $links['Instagram'] = 'https://instagram.com/' . urlencode($shop['instagram']);
        }
        if (!empty($shop['snapchat'])) {
            $links['Snapchat'] = 'https://www.snapchat.com/add/' . urlencode($shop['snapchat']);
        }
        return $links;
    }
}
