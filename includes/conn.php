<?php
/**
 * Database Connection Manager (Cloudflare D1 + Aiven/MySQL Fallback)
 * PHP 8.2 Compatible
 */

require_once __DIR__ . '/d1_driver.php';

if (!function_exists('is_db_result')) {
    function is_db_result($res) {
        return is_object($res) && (($res instanceof mysqli_result) || ($res instanceof D1Result));
    }
}

if (!function_exists('get_env_val')) {
    function get_env_val($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }
}

if (!class_exists('Database')) {
    class Database {
        private $driver = 'mysql';
        private $server;
        private $port;
        private $username;
        private $password;
        private $db;
        private $ssl;

        private $cfAccountId;
        private $cfDatabaseId;
        private $cfApiToken;

        public $conn;

        public function __construct() {
            $this->cfAccountId  = get_env_val('CF_ACCOUNT_ID');
            $this->cfDatabaseId = get_env_val('CF_D1_DATABASE_ID');
            $this->cfApiToken   = get_env_val('CF_API_TOKEN');

            if ($this->cfAccountId !== '' && $this->cfDatabaseId !== '' && $this->cfApiToken !== '') {
                $this->driver = 'd1';
                return;
            }

            // MySQL / Aiven fallback
            $this->driver   = 'mysql';
            $this->server   = get_env_val('DB_SERVER', get_env_val('DB_HOST', 'localhost'));
            $this->port     = (int)get_env_val('DB_PORT', 3306);
            $this->username = get_env_val('DB_USERNAME', get_env_val('DB_USER', 'root'));
            $pass           = get_env_val('DB_PASSWORD', get_env_val('DB_PASS', ''));
            $this->password = $pass;
            $this->db       = get_env_val('DB_NAME', 'votesystem');

            $sslEnv = get_env_val('DB_SSL');
            if ($sslEnv !== '') {
                $this->ssl = filter_var($sslEnv, FILTER_VALIDATE_BOOLEAN);
            } else {
                $this->ssl = (strpos($this->server, 'aivencloud.com') !== false || $this->port != 3306);
            }
        }

        public function connect() {
            if ($this->driver === 'd1') {
                $this->conn = new D1Connection($this->cfAccountId, $this->cfDatabaseId, $this->cfApiToken);
                return $this->conn;
            }

            if (function_exists('mysqli_report')) {
                mysqli_report(MYSQLI_REPORT_OFF);
            }

            $this->conn = mysqli_init();
            if (!$this->conn) {
                die("mysqli_init failed");
            }

            $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

            if ($this->ssl) {
                $this->conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
                $flags = MYSQLI_CLIENT_SSL;
                if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                }
                $connected = @$this->conn->real_connect(
                    $this->server,
                    $this->username,
                    $this->password,
                    $this->db,
                    $this->port,
                    NULL,
                    $flags
                );
            } else {
                $connected = @$this->conn->real_connect(
                    $this->server,
                    $this->username,
                    $this->password,
                    $this->db,
                    $this->port
                );
            }

            if (!$connected || $this->conn->connect_errno) {
                return $this->conn;
            }

            $this->conn->set_charset("utf8mb4");
            return $this->conn;
        }

        public function getDriver() { return $this->driver; }
        public function getServer() { return $this->driver === 'd1' ? 'api.cloudflare.com (D1)' : $this->server; }
        public function getPort() { return $this->driver === 'd1' ? 443 : $this->port; }
        public function getUsername() { return $this->driver === 'd1' ? $this->cfAccountId : $this->username; }
        public function getDb() { return $this->driver === 'd1' ? $this->cfDatabaseId : $this->db; }
        public function isSsl() { return $this->driver === 'd1' ? true : $this->ssl; }
    }
}

$dbInstance = new Database();
$conn = $dbInstance->connect();

if (!empty($conn->connect_error)) {
    $scriptName = basename($_SERVER['PHP_SELF'] ?? '');
    if ($scriptName !== 'db_setup.php') {
        $errorMsg = htmlspecialchars($conn->connect_error);
        $setupUrl = (strpos($_SERVER['REQUEST_URI'] ?? '', '/admin') !== false) ? '../db_setup.php' : 'db_setup.php';
        die("
        <!DOCTYPE html>
        <html>
        <head>
            <title>Database Connection Error</title>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f8fafc; color: #334155; padding: 40px 20px; text-align: center; }
                .card { max-width: 580px; margin: 40px auto; background: #fff; padding: 32px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); text-align: left; }
                h2 { color: #dc2626; margin-top: 0; }
                .err-box { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 6px; font-family: monospace; font-size: 13px; word-break: break-all; }
                .btn { display: inline-block; background: #2563eb; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-weight: 600; margin-top: 18px; }
                .btn:hover { background: #1d4ed8; }
            </style>
        </head>
        <body>
            <div class='card'>
                <h2>Database Connection Failed</h2>
                <p>Could not connect to database at <strong>".htmlspecialchars($dbInstance->getServer())."</strong>.</p>
                <div class='err-box'>".$errorMsg."</div>
                <p style='margin-top:16px; font-size: 14px; color: #64748b;'>Verify your Cloudflare D1 variables (<code>CF_API_TOKEN</code>, <code>CF_ACCOUNT_ID</code>, <code>CF_D1_DATABASE_ID</code>) in Render Dashboard.</p>
                <a href='".$setupUrl."' class='btn'>Run Database Setup Tool &rarr;</a>
            </div>
        </body>
        </html>
        ");
    }
} else {
    $initMarker = sys_get_temp_dir() . '/vms_db_init_' . md5($dbInstance->getDriver() . ':' . $dbInstance->getDb());
    if (!file_exists($initMarker) && file_exists(__DIR__ . '/auto_init.php')) {
        require_once __DIR__ . '/auto_init.php';
        if (auto_init_database($conn)) {
            @file_put_contents($initMarker, date('c'));
        }
    }
}
?>
