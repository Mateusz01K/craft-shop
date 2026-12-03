<?php

declare(strict_types=1);

namespace CraftShop\Shop;

/**
 * XML file with offers for price comparison sites. The format is simplified but has what they
 * usually require: id, URL, price, availability, category, image and description.
 */
final class ProductFeed
{
    /** @param list<array<string, mixed>> $products */
    public static function xml(array $products, string $baseUrl): string
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('offers');
        $xml->writeAttribute('generated', date(DATE_ATOM));

        foreach ($products as $product) {
            if (!$product['active']) {
                continue;
            }
            $xml->startElement('offer');
            $xml->writeAttribute('id', (string) $product['id']);
            $xml->writeAttribute('price', number_format($product['price'] / 100, 2, '.', ''));
            $xml->writeAttribute('avail', $product['stock'] > 0 ? '1' : '0');
            $xml->writeAttribute('stock', (string) $product['stock']);
            $xml->writeElement('url', $baseUrl . '/product/' . $product['slug']);
            $xml->writeElement('name', $product['name']);
            $xml->writeElement('cat', $product['category_name']);
            $xml->writeElement('img', $baseUrl . '/img/product/' . $product['id'] . '.svg');
            $xml->startElement('desc');
            $xml->writeCdata($product['description']);
            $xml->endElement();
            if ($product['old_price']) {
                $xml->writeElement('old_price', number_format($product['old_price'] / 100, 2, '.', ''));
            }
            $xml->endElement();
        }

        $xml->endElement();
        $xml->endDocument();
        return $xml->outputMemory();
    }
}
