<?php
/**
 * classes/Model.php
 *
 * Base (parent) class for all our database classes.
 * User, Shop, Product and Order will "extend" this class, which means they
 * inherit everything here and only need to add their own special methods.
 *
 * Example:
 *     class Product extends Model {
 *         protected $table = 'products';
 *     }
 *     $product = new Product();
 *     $item = $product->findById(3);   // inherited from Model
 */

require_once __DIR__ . '/../config/database.php';

abstract class Model
{
    // The PDO connection, available to every child class as $this->db
    protected $db;

    // The table name. Each child class sets this (e.g. 'users', 'products').
    protected $table;

    /**
     * Runs automatically when we write "new User()", "new Product()", etc.
     * It gives the object a database connection.
     */
    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Get one row by its id. Returns an array, or false if not found.
     *
     * Note on safety: the table name is put into the SQL string directly
     * because table names cannot be "?" placeholders in PDO. This is safe
     * because $this->table is written by us in the class code, never by a user.
     * The id comes from the user, so it is passed through a placeholder (?).
     */
    public function findById($id)
    {
        $sql  = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get all rows from the table, newest first. Returns an array of rows.
     */
    public function findAll()
    {
        $sql  = "SELECT * FROM {$this->table} ORDER BY id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count how many rows the table has (used for the admin dashboard numbers).
     */
    public function countAll()
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table}");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Delete one row by its id. Returns true if a row was deleted.
     * Child classes should check ownership/role BEFORE calling this.
     */
    public function deleteById($id)
    {
        $sql  = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
