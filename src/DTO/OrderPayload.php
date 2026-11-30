<?php
/**
 * 2026 Bridge PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/afl-3.0.php
 *
 * @author    Luis Eduardo Alvarado Martínez <luis.alvaradomtz97@gmail.com>
 * @copyright 2026 Bridge PrestaShop
 * @license   https://opensource.org/licenses/afl-3.0.php Academic Free License (AFL 3.0)
 */

declare(strict_types=1);

namespace BridgePrestashop\DTO;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Address;
use Carrier;
use Configuration;
use Country;
use Currency;
use Customer;
use Group;
use Order;
use OrderState;
use Shop;
use State;
use Throwable;

class OrderPayload implements PayloadInterface
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function fromOrder(Order $order, string $eventName = 'order.created'): self
    {
        $idLang = (int) ($order->id_lang ?: (Configuration::get('PS_LANG_DEFAULT') ?: 1));

        // Estado del pedido
        $orderState = new OrderState((int) $order->current_state, (int) $idLang);
        $statusName = is_array($orderState->name)
            ? ($orderState->name[$idLang] ?? reset($orderState->name))
            : $orderState->name;

        // Moneda
        $currency = new Currency((int) $order->id_currency);

        // Cliente
        $customer = new Customer((int) $order->id_customer);
        $defaultGroup = new Group((int) $customer->id_default_group, (int) $idLang);
        $defaultGroupName = is_array($defaultGroup->name)
            ? ($defaultGroup->name[$idLang] ?? reset($defaultGroup->name))
            : (string) $defaultGroup->name;

        $rawGroups = $customer->getGroups();
        if (empty($rawGroups)) {
            $rawGroups = [(int) $customer->id_default_group];
        }
        $customerGroups = array_values(array_map('intval', $rawGroups));

        // Direcciones
        $shippingAddress = new Address((int) $order->id_address_delivery);
        $invoiceAddress = new Address((int) $order->id_address_invoice);

        // Transportista
        $carrier = new Carrier((int) $order->id_carrier, (int) $idLang);

        // Productos
        $products = [];
        $orderProducts = $order->getProducts();
        if (is_array($orderProducts)) {
            foreach ($orderProducts as $p) {
                $products[] = [
                    'product_id' => (int) ($p['product_id'] ?? 0),
                    'product_attribute_id' => (int) ($p['product_attribute_id'] ?? 0),
                    'reference' => (string) ($p['product_reference'] ?? ''),
                    'name' => (string) ($p['product_name'] ?? ''),
                    'quantity' => (int) ($p['product_quantity'] ?? 0),
                    'unit_price_tax_incl' => (float) ($p['unit_price_tax_incl'] ?? 0.0),
                    'unit_price_tax_excl' => (float) ($p['unit_price_tax_excl'] ?? 0.0),
                    'total_price_tax_incl' => (float) ($p['total_price_tax_incl'] ?? 0.0),
                    'total_price_tax_excl' => (float) ($p['total_price_tax_excl'] ?? 0.0),
                ];
            }
        }

        // Tienda
        $idShop = (int) ($order->id_shop ?: (Configuration::get('PS_SHOP_DEFAULT') ?: 1));
        $shop = new Shop($idShop);
        $shopUrl = (string) $shop->getBaseURL(true);
        $shopName = (string) $shop->name;

        $data = [
            'event' => $eventName,
            'event_id' => self::generateUuidV4(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'order' => [
                'id' => (int) $order->id,
                'reference' => (string) $order->reference,
                'status' => [
                    'id' => (int) $order->current_state,
                    'name' => (string) $statusName,
                ],
                'currency' => [
                    'iso_code' => (string) $currency->iso_code,
                    'sign' => (string) $currency->sign,
                ],
                'totals' => [
                    'total_paid_tax_incl' => (float) $order->total_paid_tax_incl,
                    'total_paid_tax_excl' => (float) $order->total_paid_tax_excl,
                    'total_products_tax_incl' => (float) $order->total_products_wt,
                    'total_products_tax_excl' => (float) $order->total_products,
                    'total_shipping_tax_incl' => (float) $order->total_shipping_tax_incl,
                    'total_shipping_tax_excl' => (float) $order->total_shipping_tax_excl,
                    'total_discounts_tax_incl' => (float) $order->total_discounts_tax_incl,
                    'total_discounts_tax_excl' => (float) $order->total_discounts_tax_excl,
                    'total_wrapping_tax_incl' => (float) $order->total_wrapping_tax_incl,
                    'total_wrapping_tax_excl' => (float) $order->total_wrapping_tax_excl,
                ],
                'payment_method' => (string) $order->payment,
                'module' => (string) $order->module,
                'date_add' => (string) $order->date_add,
                'date_upd' => (string) $order->date_upd,
            ],
            'customer' => [
                'id' => (int) $customer->id,
                'firstname' => (string) $customer->firstname,
                'lastname' => (string) $customer->lastname,
                'email' => (string) $customer->email,
                'company' => (string) $customer->company,
                'siret' => (string) $customer->siret,
                'ape' => (string) $customer->ape,
                'website' => (string) $customer->website,
                'is_guest' => (bool) $customer->is_guest,
                'default_group' => [
                    'id' => (int) $customer->id_default_group,
                    'name' => (string) $defaultGroupName,
                ],
                'groups' => $customerGroups,
            ],
            'shipping_address' => self::formatAddress($shippingAddress, $idLang),
            'invoice_address' => self::formatAddress($invoiceAddress, $idLang),
            'carrier' => [
                'id' => (int) $carrier->id,
                'name' => (string) $carrier->name,
            ],
            'items' => $products,
        ];

        return new self($data);
    }

    // Creacion de envio de datos pruebas
    public static function createTestPayload(string $eventName = 'order.created'): self
    {
        $idShop = (int) (Configuration::get('PS_SHOP_DEFAULT') ?: 1);
        $shopName = (string) (Configuration::get('PS_SHOP_NAME') ?: 'PrestaShop');
        $shopUrl = 'https://example.com/';

        try {
            $shop = new Shop($idShop);
            if (!empty($shop->name)) {
                $shopName = (string) $shop->name;
            }
            $baseUrl = (string) $shop->getBaseURL(true);
            if (!empty($baseUrl)) {
                $shopUrl = $baseUrl;
            }
        } catch (Throwable) {
            // Fallback seguro a datos mock sin consultar entidades
        }

        $isStatusUpdate = ($eventName === 'order.status_updated');
        $isCancelled = ($eventName === 'order.cancelled');

        if ($isCancelled) {
            $statusId = 6;
            $statusName = 'Cancelado (Test)';
        } elseif ($isStatusUpdate) {
            $statusId = 3;
            $statusName = 'Enviado (Test)';
        } else {
            $statusId = 2;
            $statusName = 'Pago aceptado (Test)';
        }

        $data = [
            'event' => $eventName,
            'event_id' => self::generateUuidV4(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'order' => [
                'id' => 99999,
                'reference' => 'TEST-ORDER-001',
                'status' => [
                    'id' => $statusId,
                    'name' => $statusName,
                ],
                'currency' => [
                    'iso_code' => 'USD',
                    'sign' => '$',
                ],
                'totals' => [
                    'total_paid_tax_incl' => 99.99,
                    'total_paid_tax_excl' => 86.20,
                    'total_products_tax_incl' => 89.99,
                    'total_products_tax_excl' => 77.58,
                    'total_shipping_tax_incl' => 10.00,
                    'total_shipping_tax_excl' => 8.62,
                    'total_discounts_tax_incl' => 0.00,
                    'total_discounts_tax_excl' => 0.00,
                    'total_wrapping_tax_incl' => 0.00,
                    'total_wrapping_tax_excl' => 0.00,
                ],
                'payment_method' => 'Test Payment Gateway',
                'module' => 'ps_wirepayment',
                'date_add' => date('Y-m-d H:i:s'),
                'date_upd' => date('Y-m-d H:i:s'),
            ],
            'customer' => [
                'id' => 99999,
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john.doe@example.com',
                'company' => 'Empresa Test',
                'siret' => '12345678900012',
                'ape' => '6201Z',
                'website' => 'https://example.com',
                'is_guest' => false,
                'default_group' => [
                    'id' => 3,
                    'name' => 'Cliente',
                ],
                'groups' => [3],
            ],
            'shipping_address' => [
                'alias' => 'Mi Dirección',
                'company' => 'Empresa Test',
                'firstname' => 'John',
                'lastname' => 'Doe',
                'address1' => 'Av. de Prueba 123',
                'address2' => '',
                'postcode' => '28001',
                'city' => 'Madrid',
                'country' => 'España',
                'country_iso' => 'ES',
                'state' => 'Madrid',
                'phone' => '123456789',
                'phone_mobile' => '987654321',
            ],
            'invoice_address' => [
                'alias' => 'Mi Dirección',
                'company' => 'Empresa Test',
                'firstname' => 'John',
                'lastname' => 'Doe',
                'address1' => 'Av. de Prueba 123',
                'address2' => '',
                'postcode' => '28001',
                'city' => 'Madrid',
                'country' => 'España',
                'country_iso' => 'ES',
                'state' => 'Madrid',
                'phone' => '123456789',
                'phone_mobile' => '987654321',
            ],
            'carrier' => [
                'id' => 1,
                'name' => 'Transportista Test',
            ],
            'items' => [
                [
                    'product_id' => 1,
                    'product_attribute_id' => 0,
                    'reference' => 'DEMO1',
                    'name' => 'Producto de Prueba',
                    'quantity' => 1,
                    'unit_price_tax_incl' => 89.99,
                    'unit_price_tax_excl' => 77.58,
                    'total_price_tax_incl' => 89.99,
                    'total_price_tax_excl' => 77.58,
                ],
            ],
        ];

        return new self($data);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function toJson(): string
    {
        $json = json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json !== false ? $json : '{}';
    }

    public function getEventName(): string
    {
        return (string) ($this->data['event'] ?? 'order.created');
    }

    public function getEventId(): string
    {
        return (string) ($this->data['event_id'] ?? '');
    }

    private static function formatAddress(Address $address, int $idLang): array
    {
        $country = new Country((int) $address->id_country, $idLang);
        $state = new State((int) $address->id_state);

        $countryName = is_array($country->name)
            ? ($country->name[$idLang] ?? reset($country->name))
            : $country->name;

        return [
            'alias' => (string) $address->alias,
            'firstname' => (string) $address->firstname,
            'lastname' => (string) $address->lastname,
            'company' => (string) $address->company,
            'address1' => (string) $address->address1,
            'address2' => (string) $address->address2,
            'postcode' => (string) $address->postcode,
            'city' => (string) $address->city,
            'state' => (string) $state->name,
            'country' => (string) $countryName,
            'country_iso' => (string) $country->iso_code,
            'phone' => (string) $address->phone,
            'phone_mobile' => (string) $address->phone_mobile,
            'vat_number' => (string) $address->vat_number,
            'dni' => (string) $address->dni,
        ];
    }

    private static function generateUuidV4(): string
    {
        try {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        } catch (Throwable $e) {
            return sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xFFFF),
                mt_rand(0, 0xFFFF),
                mt_rand(0, 0xFFFF),
                mt_rand(0, 0x0FFF) | 0x4000,
                mt_rand(0, 0x3FFF) | 0x8000,
                mt_rand(0, 0xFFFF),
                mt_rand(0, 0xFFFF),
                mt_rand(0, 0xFFFF)
            );
        }
    }
}
