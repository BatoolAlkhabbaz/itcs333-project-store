<?php
declare(strict_types=1);

function m2_catalog_product(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'category_id' => (int) $row['category_id'],
        'name' => $row['name'],
        'price' => (float) $row['price'],
        'stock' => (int) $row['stock'],
    ];
}

$rest = $GLOBALS['__route']['rest'] ?? '';
if (http_method() !== 'GET') {
    send_error(404, 'NOT_FOUND');
}

try {
    if ($rest === '/categories') {
        $rows = db()->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
        $categories = array_map(
            static fn(array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
            $rows
        );
        send_json(200, ['data' => $categories]);
    }

    $columns = 'id, category_id, name, price, stock';
    if ($rest === '/products') {
        $conditions = [];
        $parameters = [];
        $category = $_GET['category_id'] ?? null;
        if (is_string($category) && ctype_digit($category)) {
            $conditions[] = 'category_id = ?';
            $parameters[] = (int) $category;
        }
        $search = $_GET['q'] ?? '';
        if (is_string($search) && trim($search) !== '') {
            $conditions[] = "LOWER(name) LIKE LOWER(?) ESCAPE '!'";
            $parameters[] = '%' . strtr(trim($search), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $query = db()->prepare("SELECT $columns FROM products$where ORDER BY id");
        $query->execute($parameters);
        send_json(200, ['data' => array_map('m2_catalog_product', $query->fetchAll())]);
    }

    if (preg_match('#^/products/([0-9]+)$#D', $rest, $match)) {
        $query = db()->prepare("SELECT $columns FROM products WHERE id = ?");
        $query->execute([$match[1]]);
        $product = $query->fetch();
        if ($product) {
            send_json(200, m2_catalog_product($product));
        }
    }
    send_error(404, 'NOT_FOUND');
} catch (PDOException $error) {
    error_log('Catalog database error: ' . $error->getCode());
    send_error(500, 'INTERNAL_ERROR');
}
