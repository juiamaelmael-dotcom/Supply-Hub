<?php
/**
 * SupplyHub - Shared helper functions
 */

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money(float $amount): string {
    return '₱' . number_format($amount, 2);
}

function availableStock(int $stock, int $reserved): int {
    $avail = $stock - $reserved;
    return $avail > 0 ? $avail : 0;
}

function stockStatusLabel(int $available, int $lowThreshold = 5): array {
    if ($available <= 0) {
        return ['label' => 'Out of Stock', 'class' => 'bg-danger'];
    }
    if ($available <= $lowThreshold) {
        return ['label' => 'Low Stock', 'class' => 'bg-warning text-dark'];
    }
    return ['label' => 'Available', 'class' => 'bg-success'];
}

function reservationStatusClass(string $status): string {
    return match ($status) {
        'Pending' => 'bg-secondary',
        'Approved' => 'bg-info text-dark',
        'Ready for Pickup' => 'bg-primary',
        'Completed' => 'bg-success',
        'Rejected' => 'bg-danger',
        'Cancelled' => 'bg-dark',
        default => 'bg-secondary',
    };
}

function generateReservationCode(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM reservations WHERE reservation_code LIKE ?");
    $stmt->execute(["SUP-$year-%"]);
    $count = (int)$stmt->fetch()['c'] + 1;
    do {
        $code = sprintf('SUP-%s-%04d', $year, $count);
        $check = $pdo->prepare("SELECT COUNT(*) c FROM reservations WHERE reservation_code = ?");
        $check->execute([$code]);
        $exists = (int)$check->fetch()['c'] > 0;
        $count++;
    } while ($exists);
    return $code;
}

function schoolLogoUrl(): string {
    $path = __DIR__ . '/../uploads/school/logo.png';
    if (file_exists($path)) {
        return basePath() . '/uploads/school/logo.png';
    }
    return basePath() . '/assets/images/logo-placeholder.svg';
}

function uniformImageUrl(?string $filename): string {
    if ($filename) {
        $path = __DIR__ . '/../uploads/uniforms/' . $filename;
        if (file_exists($path)) {
            return basePath() . '/uploads/uniforms/' . $filename;
        }
    }
    return basePath() . '/assets/images/uniform-placeholder.svg';
}

function bookImageUrl(?string $filename): string {
    if ($filename) {
        $path = __DIR__ . '/../uploads/books/' . $filename;
        if (file_exists($path)) {
            return basePath() . '/uploads/books/' . $filename;
        }
    }
    return basePath() . '/assets/images/book-placeholder.svg';
}
