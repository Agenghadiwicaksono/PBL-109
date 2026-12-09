<?php

function catalog_products(): array
{
    return [
        ['id' => 1, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'furniture'],
        ['id' => 2, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'furniture'],
        ['id' => 3, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'furniture'],
        ['id' => 4, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'furniture'],
        ['id' => 5, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'elektronik'],
        ['id' => 6, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'peralatan'],
        ['id' => 7, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'lainnya'],
        ['id' => 8, 'name' => 'Meja Kayu Jati Bekas', 'category' => 'lainnya'],
    ];
}

function find_product(int $id): ?array
{
    foreach (catalog_products() as $product) {
        if ((int) $product['id'] === $id) {
            return $product;
        }
    }

    return null;
}
