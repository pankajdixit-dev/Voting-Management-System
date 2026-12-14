<?php
/**
 * Cloudflare D1 HTTP REST API Driver with mysqli-compatible interface
 */

if (!class_exists('D1Result')) {
    class D1Result {
        public $num_rows = 0;
        private $rows = [];
        private $pos = 0;

        public function __construct(array $rows = []) {
            $this->rows = array_values($rows);
            $this->num_rows = count($this->rows);
            $this->pos = 0;
        }

        public function fetch_assoc() {
            if ($this->pos >= $this->num_rows) {
                return null;
            }
            return $this->rows[$this->pos++];
        }

        public function fetch_row() {
            if ($this->pos >= $this->num_rows) {
                return null;
            }
            return array_values($this->rows[$this->pos++]);
        }

        public function fetch_array($mode = MYSQLI_BOTH) {
            if ($this->pos >= $this->num_rows) {
                return null;
            }
            $assoc = $this->rows[$this->pos++];
            if ($mode === MYSQLI_ASSOC) {
                return $assoc;
            }
            $num = array_values($assoc);
            if ($mode === MYSQLI_NUM) {
                return $num;
            }
            return array_merge($num, $assoc);
        }

        public function fetch_all($mode = MYSQLI_ASSOC) {
            if ($mode === MYSQLI_ASSOC) {
                return $this->rows;
            }
            $out = [];
            foreach ($this->rows as $row) {
                $num = array_values($row);
                $out[] = ($mode === MYSQLI_NUM) ? $num : array_merge($num, $row);
            }
            return $out;
        }

        public function data_seek($offset = 0) {
            $offset = (int)$offset;
            if ($offset < 0 || ($this->num_rows > 0 && $offset >= $this->num_rows)) {
                return false;
            }
            $this->pos = $offset;
            return true;
        }

        public function free() {
            return true;
        }

        public function close() {
            return true;
        }
    }
}

if (!class_exists('D1Connection')) {
    class D1Connection {
        public $connect_error = null;
        public $connect_errno = 0;
        public $error = '';
        public $errno = 0;
        public $insert_id = 0;
        public $affected_rows = 0;
        public $server_info = 'Cloudflare D1 (SQLite)';
        public $lastMeta = [];

        private $accountId;
        private $databaseId;
        private $apiToken;
        private $endpoint;

        public function __construct($accountId, $databaseId, $apiToken) {
            $this->accountId  = trim((string)$accountId);
            $this->databaseId = trim((string)$databaseId);
            $this->apiToken   = trim((string)$apiToken);

            if ($this->accountId === '' || $this->databaseId === '' || $this->apiToken === '') {
                $this->connect_errno = 1;
                $this->connect_error = 'Missing Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
                return;
            }

            $this->endpoint = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";
        }

        public function set_charset($charset) {
            return true;
        }

        public function options($option, $value) {
            return true;
        }

        public function real_escape_string($string) {
            $str = (string)$string;
            $str = str_replace("\0", '', $str);
            return str_replace("'", "''", $str);
        }

        public function escape_string($string) {
            return $this->real_escape_string($string);
        }

        public function ping() {
            $res = $this->executeRaw("SELECT 1 AS ok;");
            return $res !== false;
        }

        /**
         * Translates common MySQL syntax to SQLite/D1 syntax
         */
        private function translateSql($sql) {
            $trimmed = trim($sql);

            // Ignore MySQL session directives
            if (preg_match('/^\s*SET\s+(FOREIGN_KEY_CHECKS|SQL_MODE|AUTOCOMMIT|time_zone|NAMES|@)/i', $trimmed)) {
                return ['noop' => true, 'sql' => $trimmed];
            }

            // SHOW TABLES LIKE 'name'
            if (preg_match("/^\s*SHOW\s+TABLES\s+LIKE\s+'([^']+)'\s*;?\s*$/i", $trimmed, $m)) {
                $tbl = $this->real_escape_string($m[1]);
                return ['noop' => false, 'is_read' => true, 'sql' => "SELECT name FROM sqlite_master WHERE type='table' AND name='{$tbl}'"];
            }

            // SHOW TABLES
            if (preg_match('/^\s*SHOW\s+TABLES\s*;?\s*$/i', $trimmed)) {
                return ['noop' => false, 'is_read' => true, 'sql' => "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE '_cf_%' ORDER BY name ASC"];
            }

            // Replace MySQL functions / clauses with SQLite equivalents
            $translated = $trimmed;
            $translated = preg_replace('/\bCURDATE\s*\(\s*\)/i', "date('now')", $translated);
            $translated = preg_replace('/\bNOW\s*\(\s*\)/i', "datetime('now')", $translated);
            $translated = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT OR IGNORE INTO', $translated);

            $isRead = (bool)preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $translated);
            return ['noop' => false, 'is_read' => $isRead, 'sql' => $translated];
        }

        public function query($sql) {
            $this->error = '';
            $this->errno = 0;

            if ($this->connect_error) {
                $this->error = $this->connect_error;
                return false;
            }

            $parsed = $this->translateSql($sql);
            if (!empty($parsed['noop'])) {
                return true;
            }

            $response = $this->executeRaw($parsed['sql']);
            if ($response === false) {
                return false;
            }

            $res0 = $response['result'][0] ?? [];
            $this->lastMeta = $res0['meta'] ?? [];
            $this->insert_id = isset($this->lastMeta['last_row_id']) ? (int)$this->lastMeta['last_row_id'] : 0;
            $this->affected_rows = isset($this->lastMeta['changes']) ? (int)$this->lastMeta['changes'] : 0;

            if (!empty($parsed['is_read'])) {
                $rows = isset($res0['results']) && is_array($res0['results']) ? $res0['results'] : [];
                return new D1Result($rows);
            }

            return true;
        }

        private function executeRaw($sql) {
            $payload = json_encode(['sql' => $sql]);

            if (function_exists('curl_init')) {
                $ch = curl_init($this->endpoint);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $payload,
                    CURLOPT_TIMEOUT        => 20,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_HTTPHEADER     => [
                        "Authorization: Bearer {$this->apiToken}",
                        "Content-Type: application/json",
                    ],
                ]);

                $raw = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr = curl_error($ch);
                curl_close($ch);

                if ($raw === false) {
                    $this->errno = 2002;
                    $this->error = "Cloudflare D1 cURL error: {$curlErr}";
                    return false;
                }
            } else {
                $ctx = stream_context_create([
                    'http' => [
                        'method'        => 'POST',
                        'header'        => "Authorization: Bearer {$this->apiToken}\r\nContent-Type: application/json\r\n",
                        'content'       => $payload,
                        'timeout'       => 20,
                        'ignore_errors' => true,
                    ],
                ]);
                $raw = @file_get_contents($this->endpoint, false, $ctx);
                $httpCode = 200;
                if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                    $httpCode = (int)$m[1];
                }
                if ($raw === false) {
                    $this->errno = 2002;
                    $this->error = "Cloudflare D1 HTTP request failed.";
                    return false;
                }
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $this->errno = 2000;
                $this->error = "Invalid JSON response from Cloudflare D1 (HTTP {$httpCode}).";
                return false;
            }

            if (empty($decoded['success'])) {
                $errs = [];
                if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                    foreach ($decoded['errors'] as $e) {
                        $errs[] = ($e['message'] ?? 'Unknown D1 error') . (isset($e['code']) ? " (code {$e['code']})" : '');
                    }
                }
                $this->errno = 1064;
                $this->error = !empty($errs) ? implode('; ', $errs) : "Cloudflare D1 query failed (HTTP {$httpCode}).";
                return false;
            }

            return $decoded;
        }
    }
}
?>
