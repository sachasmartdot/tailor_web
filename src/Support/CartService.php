<?php
declare(strict_types=1);

namespace App\Support;

class CartService
{
    private const SESSION_KEY = 'cart';
    private const MAX_QUANTITY = 20;

    public static function getItems(): array
    {
        $items = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($items)) {
            return [];
        }

        // Upgrade carts created before quantity support without losing their contents.
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                unset($items[$index]);
                continue;
            }
            $quantity = max(1, min(self::MAX_QUANTITY, (int) ($item['quantity'] ?? 1)));
            $unitPrice = (float) ($item['prix_unitaire'] ?? $item['prix'] ?? 0);
            $items[$index]['quantity'] = $quantity;
            $items[$index]['prix_unitaire'] = $unitPrice;
            $items[$index]['prix'] = $unitPrice * $quantity;
            $items[$index]['mesures'] = (string) ($item['mesures'] ?? '');
        }

        $_SESSION[self::SESSION_KEY] = $items;
        return $items;
    }

    /** Add a garment with its server-validated customization. */
    public static function add(array $model, string $couleur = '', string $taille = '', array $sizeInfo = [], string $mesures = '', int $quantity = 1): void
    {
        $quantity = max(1, min(self::MAX_QUANTITY, $quantity));
        $unitPrice = (float) ($model['prix'] ?? 0);
        $_SESSION[self::SESSION_KEY][] = [
            'model_id' => (string) ($model['id'] ?? ''),
            'title' => (string) ($model['title'] ?? ''),
            'prix' => $unitPrice * $quantity,
            'prix_unitaire' => $unitPrice,
            'quantity' => $quantity,
            'image' => (string) ($model['image'] ?? ''),
            'tailor_uid' => (string) ($model['uid'] ?? ''),
            'couleur' => $couleur,
            'taille' => $taille,
            'size_reference' => (string) ($sizeInfo['size_reference'] ?? ''),
            'size_equivalent' => (string) ($sizeInfo['size_equivalent'] ?? ''),
            'size_category' => (string) ($sizeInfo['size_category'] ?? ''),
            'garment_type' => (string) ($sizeInfo['garment_type'] ?? ''),
            'size_indicative' => (bool) ($sizeInfo['size_indicative'] ?? false),
            'size_note' => (string) ($model['size_note'] ?? ''),
            'mesures' => trim($mesures),
        ];
    }

    public static function updateQuantity(int $index, int $quantity): bool
    {
        $items = self::getItems();
        if (!isset($items[$index]) || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
            return false;
        }
        $items[$index]['quantity'] = $quantity;
        $items[$index]['prix'] = (float) $items[$index]['prix_unitaire'] * $quantity;
        $_SESSION[self::SESSION_KEY] = $items;
        return true;
    }

    public static function updateMeasurements(int $index, string $mesures): bool
    {
        $items = self::getItems();
        if (!isset($items[$index]) || mb_strlen($mesures) > 1000) {
            return false;
        }
        $items[$index]['mesures'] = trim($mesures);
        $_SESSION[self::SESSION_KEY] = $items;
        return true;
    }

    public static function remove(int $index): bool
    {
        $items = self::getItems();
        if (!isset($items[$index])) {
            return false;
        }
        unset($items[$index]);
        $_SESSION[self::SESSION_KEY] = array_values($items);
        return true;
    }

    public static function count(): int
    {
        return array_sum(array_map(static fn (array $item): int => (int) ($item['quantity'] ?? 1), self::getItems()));
    }

    public static function total(): float
    {
        return (float) array_sum(array_column(self::getItems(), 'prix'));
    }

    public static function clear(): void
    {
        $_SESSION[self::SESSION_KEY] = [];
    }
}
