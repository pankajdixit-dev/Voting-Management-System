<?php
/**
 * Auto-Initializes Database (Cloudflare D1 SQLite or MySQL) on demand
 * Ensures all 5 tables and complete default dataset exist automatically
 */

function auto_init_database($conn, $force = false) {
    if (!$conn || !empty($conn->connect_error)) {
        return false;
    }

    $isD1 = ($conn instanceof D1Connection);

    if (!$force) {
        // Quick check: if admin table exists and has rows, schema is already initialized
        $chk = @$conn->query("SELECT id FROM `admin` LIMIT 1");
        if ($chk && is_object($chk) && method_exists($chk, 'fetch_assoc') && $chk->num_rows > 0) {
            return true;
        }
    }

    if (!$isD1) {
        @$conn->query("SET FOREIGN_KEY_CHECKS = 0;");
    }

    if ($isD1) {
        // SQLite / Cloudflare D1 DDL
        @$conn->query("CREATE TABLE IF NOT EXISTS `admin` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `username` TEXT NOT NULL UNIQUE,
            `password` TEXT NOT NULL,
            `firstname` TEXT NOT NULL DEFAULT 'Admin',
            `lastname` TEXT NOT NULL DEFAULT 'User',
            `photo` TEXT NOT NULL DEFAULT 'avatar.png',
            `created_on` TEXT NOT NULL
        );");

        @$conn->query("CREATE TABLE IF NOT EXISTS `positions` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `description` TEXT NOT NULL,
            `max_vote` INTEGER NOT NULL,
            `priority` INTEGER NOT NULL
        );");

        @$conn->query("CREATE TABLE IF NOT EXISTS `candidates` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `position_id` INTEGER NOT NULL,
            `firstname` TEXT NOT NULL,
            `lastname` TEXT NOT NULL,
            `photo` TEXT NOT NULL DEFAULT 'profile.jpg',
            `platform` TEXT NOT NULL
        );");

        @$conn->query("CREATE TABLE IF NOT EXISTS `voters` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `voters_id` TEXT NOT NULL UNIQUE,
            `password` TEXT NOT NULL,
            `firstname` TEXT NOT NULL,
            `lastname` TEXT NOT NULL,
            `photo` TEXT NOT NULL DEFAULT 'profile.jpg'
        );");

        @$conn->query("CREATE TABLE IF NOT EXISTS `votes` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `voters_id` INTEGER NOT NULL,
            `candidate_id` INTEGER NOT NULL,
            `position_id` INTEGER NOT NULL
        );");
    } else {
        // MySQL DDL
        @$conn->query("CREATE TABLE IF NOT EXISTS `admin` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `username` varchar(50) NOT NULL,
            `password` varchar(255) NOT NULL,
            `firstname` varchar(50) NOT NULL DEFAULT 'Admin',
            `lastname` varchar(50) NOT NULL DEFAULT 'User',
            `photo` varchar(150) NOT NULL DEFAULT 'avatar.png',
            `created_on` date NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `idx_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        @$conn->query("CREATE TABLE IF NOT EXISTS `positions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `description` varchar(50) NOT NULL,
            `max_vote` int(11) NOT NULL,
            `priority` int(11) NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        @$conn->query("CREATE TABLE IF NOT EXISTS `candidates` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `position_id` int(11) NOT NULL,
            `firstname` varchar(30) NOT NULL,
            `lastname` varchar(30) NOT NULL,
            `photo` varchar(150) NOT NULL DEFAULT 'profile.jpg',
            `platform` text NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        @$conn->query("CREATE TABLE IF NOT EXISTS `voters` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `voters_id` varchar(15) NOT NULL,
            `password` varchar(255) NOT NULL,
            `firstname` varchar(30) NOT NULL,
            `lastname` varchar(30) NOT NULL,
            `photo` varchar(150) NOT NULL DEFAULT 'profile.jpg',
            PRIMARY KEY (`id`),
            UNIQUE KEY `idx_voters_id` (`voters_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        @$conn->query("CREATE TABLE IF NOT EXISTS `votes` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `voters_id` int(11) NOT NULL,
            `candidate_id` int(11) NOT NULL,
            `position_id` int(11) NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    $insertIgnore = $isD1 ? 'INSERT OR IGNORE INTO' : 'INSERT IGNORE INTO';
    $today = date('Y-m-d');

    // 1. Seed Default Admin (username: admin, password: admin)
    $adminHash = password_hash('admin', PASSWORD_DEFAULT);
    $chkAdmin = @$conn->query("SELECT id FROM `admin` WHERE username = 'admin' LIMIT 1");
    if (!$chkAdmin || !is_object($chkAdmin) || $chkAdmin->num_rows == 0) {
        @$conn->query("INSERT INTO `admin` (`id`, `username`, `password`, `firstname`, `lastname`, `photo`, `created_on`) 
                       VALUES (1, 'admin', '$adminHash', 'Source', 'Code', 'avatar.png', '$today')");
    } elseif ($force) {
        @$conn->query("UPDATE `admin` SET `password` = '$adminHash' WHERE `username` = 'admin'");
    }

    // 2. Seed Positions
    $chkPos = @$conn->query("SELECT id FROM `positions` LIMIT 1");
    if (!$chkPos || !is_object($chkPos) || $chkPos->num_rows == 0) {
        @$conn->query("$insertIgnore `positions` (`id`, `description`, `max_vote`, `priority`) VALUES
            (8, 'Sample', 5, 2),
            (9, 'Best Villian - MCU Actors', 5, 1);");
    }

    // 3. Seed Candidates
    $chkCan = @$conn->query("SELECT id FROM `candidates` LIMIT 1");
    if (!$chkCan || !is_object($chkCan) || $chkCan->num_rows == 0) {
        @$conn->query("$insertIgnore `candidates` (`id`, `position_id`, `firstname`, `lastname`, `photo`, `platform`) VALUES
            (18, 9, 'Josh ', 'Brolin', 'thanossmile.jpg', 'Marvel Cinematic Universe'),
            (19, 9, 'Tom', 'Hiddleston', 'AvengerIW4 (2).jpg', 'Marvel Cinematic Universe'),
            (20, 9, 'James', 'Spader', 'ultron.jpg', 'Marvel Cinematic Universe'),
            (21, 9, 'Cate', 'Blanchett', 'hela.jpg', 'Marvel Cinematic Universe'),
            (22, 9, 'Michael B', 'Jordan', 'killmongr.jpg', 'Marvel Cinematic Universe'),
            (23, 9, 'Hugo', 'Weaving', 'reddd.jpg', 'Marvel Cinematic Universe'),
            (24, 9, 'Tom', 'Vaughan', 'ebony.jpg', 'Marvel Cinematic Universe'),
            (25, 8, 'Mark', 'Doe', 'mask.jpg', 'Sample ...............'),
            (26, 8, 'Bruno', 'Jr', 'Opi51c74ead38850.png', 'Sample ..');");
    }

    // 4. Seed All 14 Voters from votesystem.sql
    $chkVoters = @$conn->query("SELECT id FROM `voters` LIMIT 1");
    if (!$chkVoters || !is_object($chkVoters) || $chkVoters->num_rows == 0) {
        @$conn->query("$insertIgnore `voters` (`id`, `voters_id`, `password`, `firstname`, `lastname`, `photo`) VALUES
            (5, 'pSMQYCjWk5dnmaD', '\$2y\$10\$BhnhcZfQ40Bufse7yKqjoOu0/G4BuqZu2z8It5XpSUcKuTPhMcPxa', 'Harry', 'Den', 'dealer-logo.jpg'),
            (6, 'Is92CPnGcvOy4ue', '\$2y\$10\$2eF0UGUbOcH8L1ny0qXE0uw8pMJMNUUozoYSJw0ZXKGlZx8rYDuea', 'Tony', 'Jr', 'favicon.png'),
            (7, 'gwvIniKqT5xsWJc', '\$2y\$10\$wY1VSzxdR1X9RpSo3oKodumhkFihorsT2K1zausafYiNnnqYqscje', 'Danny', 'Hill', 'TROLLFACE-DEAL-WITH-IT.png'),
            (8, 'IpqGblR7m6tQFhz', '\$2y\$10\$3ov.kMMWqHBO8KBtjix6p.hw642C7Y5w/.r.OGU4VQRiG3qtvRji2', 'Tom', 'Lee', 'e360bc98dbb4441f73d253f90723d9a4.jpg'),
            (9, 'fxdNBZ5hoi87rqI', '\$2y\$10\$zrjd/OWccwoGfGA1Uh2moOSEfraxe7ozQt30thOGoYWupwmliVyDC', 'Logan', 'Paul', 'male2.png'),
            (10, 'fpivPIEFjTL3qZ5', '\$2y\$10\$SOTAHllEO.CrqSewCSHK4.g9w1xbmbOkiCsbulmrzXn/XlPSMjtlG', 'Angelina', 'Stone', 'female3.jpg'),
            (11, 'KkMWRcTZPf7xNgU', '\$2y\$10\$ZYpT8rgNn/ohBX1xx2DU6.QMCSjasqJNTRHpkJ/mFUPCGTk6wLOzW', 'James', 'Cooper', 'male.png'),
            (12, 'syG6zQqTNDChdZ1', '\$2y\$10\$iqhdKLw3VAopiEprzWM4letKheG23V.MYrAa330SmfdYE7bbuNFuO', 'Christine', 'Taylor', 'female4.jpg'),
            (13, 'KPCDpH5TltFIkAB', '\$2y\$10\$eMVtYY6tGlrhZuSQl7CYXebiS66gT8nuo6pLCk1DMKWI9M0iwABJm', 'Sophia', 'Turner', 'female.jpg'),
            (14, 'pCPEeQjhu4KD6MO', '\$2y\$10\$7kUrF.nydR2FZqxaTi1Qze.H.Ef7mSaWbJrH3VZ1FJoCqhKPEv7ZS', 'Martin', 'Gray', 'mask.jpg'),
            (15, 'lAk28ZYIDhc1Knx', '\$2y\$10\$jBJ7LbyEXa7E/bwW0lBmHu38Pa8o.bX2WyFxk3Zn3Gk5LbvSe1XMO', 'Thom', 'Yorke', 'profile.jpg'),
            (16, 'lqyvXeC1ZIkbJHN', '\$2y\$10\$fO.V4DyY7biwZYWUmHnN0.k1uZa40qdiosGeeOOjXAjdXkwzGNxFC', 'William', 'Carter', 'profile.jpg'),
            (17, '8MGHvWJAI2CfeuU', '\$2y\$10\$y1OqYFUHAbkCgWl/vTHoh.dcLyPInG0rXBiN3XXpT5fEBx215sf8.', 'Wilson', 'Cooper', 'profile.jpg'),
            (18, 'xr9bWB7XtkldpRY', '\$2y\$10\$uPTyfVQBu63y0OWHlwM6KOrF9CnrHlMywaZHA2Iy9GFseAqdtzW0.', 'test', 'test', 'avatar.png');");
    }

    // 5. Seed All 48 Votes from votesystem.sql
    $chkVotes = @$conn->query("SELECT id FROM `votes` LIMIT 1");
    if (!$chkVotes || !is_object($chkVotes) || $chkVotes->num_rows == 0) {
        @$conn->query("$insertIgnore `votes` (`id`, `voters_id`, `candidate_id`, `position_id`) VALUES
            (81, 5, 26, 8), (82, 5, 18, 9), (83, 5, 19, 9), (84, 5, 21, 9), (85, 5, 24, 9),
            (86, 6, 26, 8), (87, 6, 18, 9), (88, 6, 19, 9),
            (89, 7, 26, 8), (90, 7, 18, 9), (91, 7, 19, 9), (92, 7, 22, 9),
            (93, 8, 25, 8), (94, 8, 18, 9), (95, 8, 19, 9),
            (96, 9, 26, 8), (97, 9, 18, 9), (98, 9, 19, 9), (99, 9, 23, 9),
            (100, 10, 26, 8), (101, 10, 18, 9), (102, 10, 22, 9),
            (103, 11, 26, 8), (104, 11, 18, 9), (105, 11, 22, 9),
            (106, 12, 25, 8), (107, 12, 26, 8), (108, 12, 18, 9), (109, 12, 21, 9), (110, 12, 23, 9),
            (111, 13, 25, 8), (112, 13, 26, 8), (113, 13, 18, 9), (114, 13, 20, 9), (115, 13, 22, 9),
            (116, 14, 26, 8), (117, 14, 18, 9), (118, 14, 19, 9), (119, 14, 24, 9),
            (120, 15, 25, 8), (121, 15, 18, 9),
            (122, 16, 25, 8), (123, 16, 18, 9),
            (124, 17, 25, 8), (125, 17, 18, 9),
            (126, 18, 25, 8), (127, 18, 18, 9), (128, 18, 19, 9);");
    }

    if (!$isD1) {
        @$conn->query("SET FOREIGN_KEY_CHECKS = 1;");
    }
    return true;
}
?>
