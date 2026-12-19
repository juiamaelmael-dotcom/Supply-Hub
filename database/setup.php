<?php
/**
 * SupplyHub - Database Setup & Seeding
 * Run directly with: php database/setup.php
 * Also auto-invoked by config/database.php on first run.
 */

function setup_database(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT UNIQUE,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT NOT NULL CHECK(role IN ('student','admin')),
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS books (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            subject TEXT,
            grade_level TEXT,
            author TEXT,
            isbn TEXT,
            price REAL NOT NULL DEFAULT 0,
            stock_quantity INTEGER NOT NULL DEFAULT 0,
            reserved_quantity INTEGER NOT NULL DEFAULT 0,
            description TEXT,
            image TEXT,
            status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','inactive')),
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS uniforms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            school_level TEXT NOT NULL,
            gender TEXT NOT NULL,
            type TEXT NOT NULL,
            price REAL NOT NULL DEFAULT 0,
            description TEXT,
            image TEXT,
            status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','inactive')),
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS uniform_sizes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            uniform_id INTEGER NOT NULL REFERENCES uniforms(id) ON DELETE CASCADE,
            size TEXT NOT NULL,
            stock_quantity INTEGER NOT NULL DEFAULT 0,
            reserved_quantity INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','inactive')),
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reservations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reservation_code TEXT UNIQUE NOT NULL,
            user_id INTEGER NOT NULL REFERENCES users(id),
            status TEXT NOT NULL DEFAULT 'Pending' CHECK(status IN ('Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled')),
            total_amount REAL NOT NULL DEFAULT 0,
            notes TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reservation_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reservation_id INTEGER NOT NULL REFERENCES reservations(id) ON DELETE CASCADE,
            item_type TEXT NOT NULL CHECK(item_type IN ('book','uniform')),
            item_id INTEGER NOT NULL,
            uniform_size_id INTEGER,
            quantity INTEGER NOT NULL,
            unit_price REAL NOT NULL,
            subtotal REAL NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reservations_user ON reservations(user_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reservation_items_res ON reservation_items(reservation_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_uniform_sizes_uniform ON uniform_sizes(uniform_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_books_status ON books(status)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_uniforms_status ON uniforms(status)");

    // Only seed if empty
    $count = (int)$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'];
    if ($count > 0) {
        return;
    }

    seed_demo_data($pdo);
}

function seed_demo_data(PDO $pdo): void {
    $pdo->beginTransaction();
    try {
        // --- Users ---
        $adminPass = password_hash('password', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (student_id, name, email, password, role) VALUES (NULL, ?, ?, ?, 'admin')")
            ->execute(['School Supply Administrator', 'admin@supplyhub.test', $adminPass]);

        $students = [
            ['2026-0001', 'Juan Dela Cruz', 'juan.delacruz@supplyhub.test'],
            ['2026-0002', 'Maria Santos', 'maria.santos@supplyhub.test'],
            ['2026-0003', 'Pedro Reyes', 'pedro.reyes@supplyhub.test'],
        ];
        $studentPass = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (student_id, name, email, password, role) VALUES (?, ?, ?, ?, 'student')");
        foreach ($students as $s) {
            $stmt->execute([$s[0], $s[1], $s[2], $studentPass]);
        }

        // --- Books ---
        $books = [
            ['Introduction to Algebra', 'Mathematics', 'Grade 7', 'R. Fernandez', '978-971-000-001', 350.00, 40],
            ['General Biology', 'Science', 'Grade 9', 'L. Aquino', '978-971-000-002', 420.00, 25],
            ['Philippine History', 'Araling Panlipunan', 'Grade 8', 'M. Bautista', '978-971-000-003', 380.00, 30],
            ['English Grammar Essentials', 'English', 'Grade 7', 'C. Villanueva', '978-971-000-004', 320.00, 5],
            ['Basic Programming Logic', 'Computer Science', 'Senior High', 'J. Tan', '978-971-000-005', 450.00, 0],
            ['Physical Science', 'Science', 'Senior High', 'A. Dizon', '978-971-000-006', 400.00, 18],
            ['Filipino Panitikan', 'Filipino', 'Grade 10', 'R. Cruz', '978-971-000-007', 300.00, 22],
            ['Statistics and Probability', 'Mathematics', 'Senior High', 'E. Ramos', '978-971-000-008', 410.00, 12],
        ];
        $stmt = $pdo->prepare("INSERT INTO books (title, subject, grade_level, author, isbn, price, stock_quantity, reserved_quantity, description, image, status)
            VALUES (?,?,?,?,?,?,?,0,?,?, 'active')");
        foreach ($books as $b) {
            $desc = "Official textbook for {$b[1]} - {$b[2]}. Required reading material for the school year.";
            $stmt->execute([$b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $desc, 'book-placeholder.png']);
        }

        // --- Uniforms ---
        $uniforms = [
            ['College Men\'s Uniform', 'College', 'Male', 'Regular Uniform', 850.00, 'college-mens.png'],
            ['College Women\'s Uniform', 'College', 'Female', 'Regular Uniform', 850.00, 'college-womens.png'],
            ['Senior High Men\'s Uniform', 'Senior High School', 'Male', 'Regular Uniform', 780.00, 'shs-mens.png'],
            ['Senior High Women\'s Uniform', 'Senior High School', 'Female', 'Regular Uniform', 780.00, 'shs-womens.png'],
            ['Elementary Uniform', 'Elementary', 'Unisex', 'Regular Uniform', 650.00, 'elementary.png'],
            ['College PE Uniform', 'College', 'Unisex', 'PE Uniform', 550.00, 'college-pe.png'],
            ['Senior High PE Uniform', 'Senior High School', 'Unisex', 'PE Uniform', 520.00, 'shs-pe.png'],
            ['Junior High PE Uniform', 'Junior High School', 'Unisex', 'PE Uniform', 500.00, 'jhs-pe.png'],
            ['Elementary PE Uniform', 'Elementary', 'Unisex', 'PE Uniform', 450.00, 'elementary-pe.png'],
        ];
        $uStmt = $pdo->prepare("INSERT INTO uniforms (name, school_level, gender, type, price, description, image, status)
            VALUES (?,?,?,?,?,?,?, 'active')");
        $sizeStmt = $pdo->prepare("INSERT INTO uniform_sizes (uniform_id, size, stock_quantity, reserved_quantity, status)
            VALUES (?,?,?,0,'active')");

        // realistic stock per size, varies by uniform to demonstrate low/out-of-stock states
        $sizeStockTemplates = [
            ['XS' => 5,  'S' => 10, 'M' => 15, 'L' => 10, 'XL' => 5, '2XL' => 3, '3XL' => 2],
            ['XS' => 4,  'S' => 12, 'M' => 14, 'L' => 8,  'XL' => 4, '2XL' => 2, '3XL' => 0],
            ['XS' => 6,  'S' => 9,  'M' => 0,  'L' => 7,  'XL' => 3, '2XL' => 1, '3XL' => 0],
        ];

        foreach ($uniforms as $i => $u) {
            $uStmt->execute([$u[0], $u[1], $u[2], $u[3], $u[4], "Official {$u[1]} {$u[3]} - {$u[2]}.", $u[5]]);
            $uniformId = (int)$pdo->lastInsertId();
            $template = $sizeStockTemplates[$i % 3];
            foreach ($template as $size => $stock) {
                $sizeStmt->execute([$uniformId, $size, $stock]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Allow running directly: php database/setup.php
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $dbDir = __DIR__;
    $dbPath = $dbDir . '/supplyhub.sqlite';
    if (file_exists($dbPath)) {
        echo "Existing database found at $dbPath\n";
        echo "Delete it first if you want to reseed from scratch. Aborting.\n";
        exit(0);
    }
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    setup_database($pdo);
    echo "Database created and seeded successfully at $dbPath\n";
    echo "Admin login: admin@supplyhub.test / password\n";
    echo "Student login: 2026-0001 / password\n";
}
