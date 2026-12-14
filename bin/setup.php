<?php
declare(strict_types=1);
// AI contribution: Codex implemented idempotent setup and created all synthetic records.
require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

function writeAccessFile(string $path, array $accounts): void
{
    $parent = realpath(dirname($path));
    if (!str_starts_with($path, '/') || $parent === false || !is_dir($parent) ||
        str_starts_with($parent . '/', ROOT . '/') ||
        in_array(basename($path), ['', '.', '..'], true) || (fileperms($parent) & 0077) !== 0) {
        throw new RuntimeException('Choose a new absolute file path inside a private directory (0700) outside the project.');
    }
    $payload = json_encode(['accounts' => $accounts], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
    $mode = umask(0077);
    try {
        // Exclusive creation rejects existing files and symlinks.
        $file = @fopen($parent . '/' . basename($path), 'xb');
    } finally {
        umask($mode);
    }
    if (!$file) throw new RuntimeException('Evaluator access file already exists or cannot be created.');
    try {
        if (fwrite($file, $payload) !== strlen($payload) || !fflush($file)) {
            throw new RuntimeException('Evaluator access file could not be saved.');
        }
    } catch (Throwable $error) {
        fclose($file);
        unlink($parent . '/' . basename($path));
        throw $error;
    }
    fclose($file);
}

function installSchema(PDO $db, bool $mysql): void
{
    $contents = file_get_contents(ROOT . '/database/' . ($mysql ? 'schema.mysql.sql' : 'schema.sql'));
    if ($contents === false) throw new RuntimeException('Database schema could not be read.');
    $schema = $mysql ? $contents : strtr($contents, ['{{id}}' => 'INTEGER PRIMARY KEY', '{{fk}}' => 'INTEGER']);
    foreach (explode(';', $schema) as $statement) {
        if (trim($statement) !== '') $db->exec($statement);
    }
}

// Associate the generated sample photography once; subsequent product edits
// preserve its identity. Do not infer photography for new inventory.
function seedSampleMedia(PDO $db): void
{
    $assets = [
        'Nitrile examination gloves' => 'nitrile-gloves',
        '3-ply procedure masks' => 'procedure-masks',
        'Sterile gauze swabs' => 'gauze',
        'Elastic support bandage' => 'support-bandage',
        'Disposable 5 mL syringes' => 'needleless-syringe',
        'Digital BP monitor' => 'bp-monitor',
        'Classic teal scrub set' => 'teal-scrubs',
        'Digital thermometer' => 'thermometer',
    ];
    $insert = $db->prepare('INSERT INTO ms_product_media (product_id,asset_key) SELECT p.id, ?
        FROM ms_products p WHERE p.name=? AND NOT EXISTS
        (SELECT 1 FROM ms_product_media m WHERE m.product_id=p.id)');
    foreach ($assets as $name => $key) $insert->execute([$key, $name]);
}

function seedDatabase(PDO $db, bool $school, string $accessPath): void
{
    $fixtureAccounts = [
        ['MedSupply Operations', 'admin', 'admin', null, null, 'none'],
        ['Ama Mensah', 'shopper', 'customer', null, null, 'none'],
        ['Yaw Asante', 'clinic', 'customer', 'Ridge Family Clinic', 'CL-104', 'approved'],
        ['Esi Owusu', 'pharmacy', 'customer', 'Coast Community Pharmacy', 'PH-208', 'pending'],
    ];
    $db->beginTransaction();
    $accessWritten = false;
    $commitAttempted = false;
    try {
        $addUser = $db->prepare('INSERT INTO ms_users (name,email,password_hash,role,business_name,licence,business_status) VALUES (?,?,?,?,?,?,?)');
        $accounts = [];
        foreach ($fixtureAccounts as [$name, $label, $role, $business, $licence, $status]) {
            $email = $school ? $label . '-' . bin2hex(random_bytes(5)) . '@example.com' : $label . '@medsupply.test';
            $password = $school ? bin2hex(random_bytes(24)) : 'MedSupplyDemo!24';
            $addUser->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $business, $licence, $status]);
            if ($school) $accounts[$label] = ['email' => $email, 'password' => $password];
        }
        $addProduct = $db->prepare('INSERT INTO ms_products (name,category,description,pack,price,bulk_price,bulk_min,stock,expiry) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ([
            ['Nitrile examination gloves', 'Protective wear', 'Powder-free blue examination gloves, size medium.', 'Box of 100', 7800, 6500, 5, 84, '+15 months'],
            ['3-ply procedure masks', 'Protective wear', 'Pleated disposable masks with soft ear loops.', 'Box of 50', 3200, 2700, 5, 140, '+18 months'],
            ['Sterile gauze swabs', 'Wound care', 'Individually wrapped, 10 × 10 cm cotton gauze.', 'Pack of 25', 4200, 3600, 5, 42, '+18 days'],
            ['Elastic support bandage', 'Wound care', 'Reusable 10 cm elastic wrap with fastening clips.', 'Single roll', 1600, 1300, 10, 57, null],
            ['Disposable 5 mL syringes', 'Clinical supplies', 'Sterile, individually packaged Luer-slip syringes without needles.', 'Box of 100', 9500, 8000, 5, 8, '+11 months'],
            ['Digital BP monitor', 'Diagnostics', 'Upper-arm monitor with adjustable cuff and reading memory.', 'Single unit', 38500, 34000, 3, 18, null],
            ['Classic teal scrub set', 'Workwear', 'V-neck top and drawstring trousers in size medium.', 'One set', 14500, 12500, 5, 31, null],
            ['Digital thermometer', 'Diagnostics', 'Compact thermometer with a clear LCD display.', 'Single unit', 5200, 4500, 5, 25, null],
        ] as [$name, $category, $description, $pack, $price, $bulk, $minimum, $stock, $expiry]) {
            $addProduct->execute([$name, $category, $description, $pack, $price, $bulk, $minimum, $stock, $expiry ? gmdate('Y-m-d', strtotime($expiry)) : null]);
        }
        seedSampleMedia($db);
        if ($school) {
            writeAccessFile($accessPath, $accounts);
            $accessWritten = true;
        }
        $commitAttempted = true;
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        if ($accessWritten && !$commitAttempted) unlink($accessPath);
        if ($accessWritten && $commitAttempted) {
            throw new RuntimeException('Setup commit could not be confirmed. Access file was retained. Check the database before retrying.');
        }
        throw $error;
    }
}

$school = ($argv[1] ?? '') === '--school';
$accessPath = $argv[2] ?? '';
if ($argc !== ($school ? 3 : 1) || $school !== isSchoolEnvironment()) {
    fwrite(STDERR, "Usage: php bin/setup.php (local) or MEDSUPPLY_ENV=school php bin/setup.php --school /private/directory/evaluator-access.json\n");
    exit(1);
}

try {
    $dsn = getenv('MEDSUPPLY_DSN') ?: '';
    // Local practice credentials must never be provisioned on a remote MySQL server.
    if (!$school && str_starts_with($dsn, 'mysql:') &&
        !preg_match('/(?:^|;)host=(?:127\.0\.0\.1|localhost)(?:;|$)/D', substr($dsn, 6))) {
        throw new RuntimeException('Local sample accounts require a loopback MySQL connection. Use school setup for an assessment host.');
    }
    if ($dsn === '' && !is_dir(ROOT . '/var')) mkdir(ROOT . '/var', 0700);
    $db = database();
    $mysql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $lock = null;
    if ($mysql) {
        $name = $db->query('SELECT DATABASE()')->fetchColumn();
        if (!is_string($name) || $name === '') throw new RuntimeException('Select a dedicated MySQL database before setup.');
        $lock = 'medsupply:setup:' . substr(hash('sha256', $name), 0, 40);
        $statement = $db->prepare('SELECT GET_LOCK(?, 10)');
        $statement->execute([$lock]);
        if ((int) $statement->fetchColumn() !== 1) throw new RuntimeException('Another setup is using this database.');
    }
    try {
        installSchema($db, $mysql);
        if ($school) {
            foreach (['ms_users', 'ms_products', 'ms_orders', 'ms_order_items', 'ms_order_events', 'ms_product_media'] as $table) {
                if ($db->query("SELECT 1 FROM $table LIMIT 1")->fetchColumn() !== false) {
                    throw new RuntimeException('School bootstrap requires an empty MedSupply database; existing records were not changed.');
                }
            }
        } elseif ((int) $db->query('SELECT COUNT(*) FROM ms_users')->fetchColumn() > 0) {
            seedSampleMedia($db);
            echo "Database is already initialized. Existing records were preserved.\n";
            exit;
        }
        seedDatabase($db, $school, $accessPath);
        echo $school ? "School database initialized. Evaluator access was written to the private file.\n" :
            "MedSupply demo initialized. See README.md for demo sign-ins.\n";
    } finally {
        if ($lock !== null) {
            $statement = $db->prepare('SELECT RELEASE_LOCK(?)');
            $statement->execute([$lock]);
        }
    }
} catch (Throwable $error) {
    // PDO failures may include deployment connection details. Do not echo them.
    $message = $error instanceof PDOException ? 'Database setup failed. Check the dedicated database, credentials and privileges.' : $error->getMessage();
    fwrite(STDERR, $message . "\n");
    exit(1);
}
