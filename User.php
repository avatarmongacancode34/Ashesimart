<?php
/**
 * classes/User.php
 *
 * Everything to do with the "users" table: registering, logging in,
 * and listing users for the admin.
 * Inherits findById(), findAll(), deleteById() and countAll() from Model.
 */

require_once __DIR__ . '/Model.php';

class User extends Model
{
    protected $table = 'users';

    // People can only sign up as a buyer or a vendor. Admins are created in the database.
    const SIGNUP_ROLES = ['buyer', 'vendor'];

    /**
     * Check that an email is valid AND ends with @ashesi.edu.gh.
     * "static" means we can call it without creating an object: User::isAshesiEmail($email)
     */
    public static function isAshesiEmail($email)
    {
        $email = strtolower(trim($email));
        $isValidFormat = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        return $isValidFormat && str_ends_with($email, '@ashesi.edu.gh');
    }

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch();
    }

    /**
     * Create a new account. Returns the new user's id.
     * The page must validate the input before calling this.
     */
    public function register($fullName, $email, $password, $role)
    {
        // password_hash() creates a salted bcrypt hash. We never store the real password.
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([trim($fullName), strtolower(trim($email)), $hash, $role]);

        return $this->db->lastInsertId();
    }

    /**
     * Returns the user's row if the email and password are correct, otherwise false.
     */
    public function login($email, $password)
    {
        $user = $this->findByEmail($email);

        // password_verify() hashes the typed password the same way and compares.
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return false;
    }

    /**
     * All users for the admin page. We list the columns on purpose so
     * password hashes are never loaded onto the page.
     */
    public function findAllForAdmin()
    {
        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, role, created_at FROM users ORDER BY id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
