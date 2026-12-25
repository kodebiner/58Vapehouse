<?php

namespace App\Libraries;

class ProductAge
{
    /** Last confirmed purchase per variant is supplied from every outlet. */
    public static function summarize(array $variants, array $stocks, array $lastPurchases, ?\DateTimeImmutable $today = null): array
    {
        $today = $today ?? new \DateTimeImmutable('today');
        $products = [];
        $variantProducts = [];
        $quantities = [];
        foreach ($variants as $variant) {
            $variantProducts[$variant['id']] = $variant['productid'];
            $products[$variant['productid']] = ['movement' => null, 'purchase' => null];
        }
        foreach ($stocks as $stock) {
            $quantities[$stock['variantid']] = ($quantities[$stock['variantid']] ?? 0) + (int) $stock['qty'];
        }
        $productQuantities = [];
        foreach ($quantities as $id => $qty) {
            if (isset($variantProducts[$id])) {
                $productId = $variantProducts[$id];
                $productQuantities[$productId] = ($productQuantities[$productId] ?? 0) + $qty;
            }
        }
        $daysSince = static function ($date) use ($today) {
            if (!$date || strpos($date, '0000-00-00') === 0) {
                return null;
            }
            try {
                return max(0, (int) (new \DateTimeImmutable(substr($date, 0, 10)))->diff($today)->format('%r%a'));
            } catch (\Exception $error) {
                return null;
            }
        };
        foreach ($stocks as $stock) {
            $id = $stock['variantid'];
            $productId = $variantProducts[$id] ?? null;
            if ($productId === null || ($productQuantities[$productId] ?? 0) <= 0
                || ($quantities[$id] ?? 0) <= 0 || (int) $stock['qty'] <= 0) {
                continue;
            }
            $movement = $daysSince($stock['restock']);
            if ($movement !== null) {
                $current = $products[$productId]['movement'];
                $products[$productId]['movement'] = $current === null ? $movement : min($current, $movement);
            }
            $purchase = $daysSince($lastPurchases[$id] ?? null);
            if ($purchase !== null) {
                $current = $products[$productId]['purchase'];
                $products[$productId]['purchase'] = $current === null ? $purchase : max($current, $purchase);
            }
        }
        return $products;
    }
}
