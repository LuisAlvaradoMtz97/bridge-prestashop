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

use Configuration;
use Customer;
use Order;
use OrderReturn;
use OrderReturnState;
use Shop;
use Throwable;
use Validate;

class OrderReturnPayload implements PayloadInterface
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function fromOrderReturn(OrderReturn $orderReturn, string $eventName = 'order_return.created'): self
    {
        $idOrder = (int) $orderReturn->id_order;
        $order = new Order($idOrder);

        $idCustomer = (int) $orderReturn->id_customer;
        $customer = new Customer($idCustomer);

        $idLang = (int) ($order->id_lang ?: (Configuration::get('PS_LANG_DEFAULT') ?: 1));

        $returnState = new OrderReturnState((int) $orderReturn->state, $idLang);
        $stateName = is_array($returnState->name)
            ? ($returnState->name[$idLang] ?? reset($returnState->name))
            : (string) $returnState->name;

        // Tienda
        $idShop = (int) ($order->id_shop ?: (Configuration::get('PS_SHOP_DEFAULT') ?: 1));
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
            // Fallback seguro sin depender de la base de datos
        }

        // Productos a devolver
        $returnedItems = [];
        try {
            $rawDetails = OrderReturn::getOrdersReturnDetail((int) $orderReturn->id);
            if (is_array($rawDetails)) {
                foreach ($rawDetails as $item) {
                    $returnedItems[] = [
                        'id_order_detail' => (int) ($item['id_order_detail'] ?? 0),
                        'product_id' => (int) ($item['product_id'] ?? 0),
                        'product_attribute_id' => (int) ($item['product_attribute_id'] ?? 0),
                        'product_name' => (string) ($item['product_name'] ?? ''),
                        'product_quantity' => (int) ($item['product_quantity'] ?? 0),
                    ];
                }
            }
        } catch (Throwable) {
            $returnedItems = [];
        }

        $data = [
            'event' => $eventName,
            'event_id' => 'ret_' . $orderReturn->id . '_' . time(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'return' => [
                'id' => (int) $orderReturn->id,
                'state' => [
                    'id' => (int) $orderReturn->state,
                    'name' => $stateName,
                ],
                'reason' => (string) $orderReturn->question,
                'date_add' => (string) $orderReturn->date_add,
                'date_upd' => (string) $orderReturn->date_upd,
            ],
            'order' => Validate::isLoadedObject($order) ? [
                'id' => (int) $order->id,
                'reference' => (string) $order->reference,
                'total_paid' => (float) $order->total_paid,
                'date_add' => (string) $order->date_add,
            ] : null,
            'customer' => Validate::isLoadedObject($customer) ? [
                'id' => (int) $customer->id,
                'firstname' => (string) $customer->firstname,
                'lastname' => (string) $customer->lastname,
                'email' => (string) $customer->email,
            ] : null,
            'returned_items' => $returnedItems,
        ];

        return new self($data);
    }

    public static function createTestPayload(string $eventName = 'order_return.created'): self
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

        $data = [
            'event' => $eventName,
            'event_id' => 'ret_test_' . time(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'return' => [
                'id' => 99999,
                'state' => [
                    'id' => 1,
                    'name' => 'Esperando confirmación (Test)',
                ],
                'reason' => 'El producto llegó con talla incorrecta (Mensaje de prueba)',
                'date_add' => date('Y-m-d H:i:s'),
                'date_upd' => date('Y-m-d H:i:s'),
            ],
            'order' => [
                'id' => 99999,
                'reference' => 'TEST-ORDER-001',
                'total_paid' => 99.99,
                'date_add' => date('Y-m-d H:i:s'),
            ],
            'customer' => [
                'id' => 99999,
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john.doe@example.com',
            ],
            'returned_items' => [
                [
                    'id_order_detail' => 1,
                    'product_id' => 1,
                    'product_attribute_id' => 0,
                    'product_name' => 'Producto de Prueba para Devolución',
                    'product_quantity' => 1,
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
        return (string) ($this->data['event'] ?? 'order_return.created');
    }

    public function getEventId(): string
    {
        return (string) ($this->data['event_id'] ?? '');
    }
}
