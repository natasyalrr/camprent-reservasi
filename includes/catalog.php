<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';

/**
 * Mengambil seluruh kategori alat yang aktif.
 */
function catalog_categories(): array
{
    $sql = "
        SELECT id, name
        FROM categories
        WHERE is_active = 1
        ORDER BY name ASC
    ";

    return db()->query($sql)->fetchAll();
}

/**
 * Mengambil seluruh basecamp yang aktif.
 */
function catalog_basecamps(): array
{
    $sql = "
        SELECT id, city, branch_name, address,
               opening_hours, phone
        FROM basecamps
        WHERE is_active = 1
        ORDER BY city ASC
    ";

    return db()->query($sql)->fetchAll();
}

/**
 * Mengambil katalog alat camping.
 * Mendukung filter kategori dan pencarian.
 */
function catalog_equipment(
    ?int $categoryId = null,
    string $search = '',
    ?string $equipmentId = null
): array {
    $sql = "
        SELECT e.*, c.name AS category_name
        FROM equipment e
        INNER JOIN categories c
            ON c.id = e.category_id
        WHERE e.is_active = 1
          AND c.is_active = 1
    ";

    $params = [];

    if ($categoryId !== null) {
        $sql .= " AND e.category_id = ?";
        $params[] = $categoryId;
    }

    $search = trim($search);

    if ($search !== '') {
        $keyword = '%' . $search . '%';

        $sql .= "
            AND (
                e.name LIKE ?
                OR e.brand LIKE ?
                OR c.name LIKE ?
            )
        ";

        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
    }

    if ($equipmentId !== null) {
        $sql .= " AND e.id = ?";
        $params[] = $equipmentId;
    }

    $sql .= " ORDER BY e.name ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Mengambil detail alat berdasarkan ID.
 */
function catalog_equipment_detail(string $id): ?array
{
    $rows = catalog_equipment(null, '', $id);

    if (!$rows) {
        return null;
    }

    $equipment = $rows[0];

    $stmt = db()->prepare("
        SELECT item_text, sort_order
        FROM equipment_checklists
        WHERE equipment_id = ?
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([$id]);

    $equipment['checklists'] = $stmt->fetchAll();

    return $equipment;
}

/**
 * Mengambil katalog paket camping yang aktif.
 *
 * Paket harus memiliki isi dan seluruh alat
 * di dalamnya harus masih aktif.
 */
function catalog_packages(
    string $search = '',
    ?string $packageId = null
): array {
    $sql = "
        SELECT p.*
        FROM packages p
        WHERE p.is_active = 1

        AND EXISTS (
            SELECT 1
            FROM package_items pi
            WHERE pi.package_id = p.id
        )

        AND NOT EXISTS (
            SELECT 1
            FROM package_items pi
            INNER JOIN equipment e
                ON e.id = pi.equipment_id
            INNER JOIN categories c
                ON c.id = e.category_id
            WHERE pi.package_id = p.id
              AND (
                  e.is_active = 0
                  OR c.is_active = 0
              )
        )
    ";

    $params = [];
    $search = trim($search);

    if ($search !== '') {
        $keyword = '%' . $search . '%';

        $sql .= "
            AND (
                p.name LIKE ?
                OR p.mountain_target LIKE ?
            )
        ";

        $params[] = $keyword;
        $params[] = $keyword;
    }

    if ($packageId !== null) {
        $sql .= " AND p.id = ?";
        $params[] = $packageId;
    }

    $sql .= " ORDER BY p.name ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Mengambil detail paket beserta alat di dalamnya.
 */
function catalog_package_detail(string $id): ?array
{
    $rows = catalog_packages('', $id);

    if (!$rows) {
        return null;
    }

    $package = $rows[0];

    $stmt = db()->prepare("
        SELECT
            pi.equipment_id,
            pi.quantity,
            e.name,
            e.brand,
            e.daily_rate,
            e.image_path,
            e.weight_kg,
            c.name AS category_name
        FROM package_items pi
        INNER JOIN equipment e
            ON e.id = pi.equipment_id
        INNER JOIN categories c
            ON c.id = e.category_id
        WHERE pi.package_id = ?
        ORDER BY pi.id ASC
    ");

    $stmt->execute([$id]);

    $package['items'] = $stmt->fetchAll();

    return $package;
}
