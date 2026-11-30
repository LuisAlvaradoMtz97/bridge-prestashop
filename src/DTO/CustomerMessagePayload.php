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
use CustomerMessage;
use CustomerThread;
use Order;
use Shop;
use Throwable;
use Validate;

class CustomerMessagePayload implements PayloadInterface
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function fromCustomerMessagePayload(CustomerMessage $message, string $eventName = 'customerMessage.created'): self
    {
        // 1. Obtener el hilo de cliente para relacionar datos
        $customerThread = new CustomerThread((int) $message->id_customer_thread);

        $customer = null;
        $order = null;

        if (Validate::isLoadedObject($customerThread)) {
            // Si el hilo tiene un cliente asociado
            if (!empty($customerThread->id_customer)) {
                $customer = new Customer((int) $customerThread->id_customer);
            }
            // Si el hilo está vinculado a una orden específica
            if (!empty($customerThread->id_order)) {
                $order = new Order((int) $customerThread->id_order);
            }
        }

        // Determinar tienda asociada
        $idShop = 0;
        if (Validate::isLoadedObject($customerThread) && !empty($customerThread->id_shop)) {
            $idShop = (int) $customerThread->id_shop;
        } elseif ($order && Validate::isLoadedObject($order) && !empty($order->id_shop)) {
            $idShop = (int) $order->id_shop;
        } elseif ($customer && Validate::isLoadedObject($customer) && !empty($customer->id_shop)) {
            $idShop = (int) $customer->id_shop;
        } else {
            $idShop = (int) (Configuration::get('PS_SHOP_DEFAULT') ?: 1);
        }

        // 2. Extraer datos básicos y de valor
        $data = [
            'event' => $eventName,
            'event_id' => 'msg_' . $message->id . '_' . time(),
            'timestamp' => date('c'),
            'message' => [
                'id' => (int) $message->id,
                'content' => $message->message,
                'date_add' => $message->date_add,
                'ip_address' => $message->ip_address,
            ],
            'customer' => [
                'id' => $customer && Validate::isLoadedObject($customer) ? (int) $customer->id : null,
                'firstname' => $customer && Validate::isLoadedObject($customer) ? $customer->firstname : null,
                'lastname' => $customer && Validate::isLoadedObject($customer) ? $customer->lastname : null,
                'email' => $customer && Validate::isLoadedObject($customer) ? $customer->email : null,
            ],
            'order' => $order && Validate::isLoadedObject($order) ? [
                'id' => (int) $order->id,
                'reference' => $order->reference,
                'total_paid' => (float) $order->total_paid,
                'date_add' => $order->date_add,
                'current_state' => (int) $order->getCurrentState(),
            ] : null,
            'metadata' => [
                'thread_id' => (int) $message->id_customer_thread,
                'shop_id'   => $idShop,
            ],
        ];

        return new self($data);
    }

    public static function createTestPayload(string $eventName = 'customerMessage.created'): self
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
            'event_id' => 'msg_test_' . time(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'message' => [
                'id' => 99999,
                'content' => 'Este es un mensaje de prueba emitido por el módulo Bridge PrestaShop.',
                'date_add' => date('Y-m-d H:i:s'),
                'ip_address' => '127.0.0.1',
            ],
            'customer' => [
                'id' => 99999,
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john.doe@example.com',
            ],
            'order' => [
                'id' => 99999,
                'reference' => 'TEST-ORDER-001',
                'total_paid' => 99.99,
                'date_add' => date('Y-m-d H:i:s'),
                'current_state' => 2,
            ],
            'metadata' => [
                'thread_id' => 99999,
                'shop_id' => $idShop,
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
        return (string) ($this->data['event'] ?? 'customerMessage.created');
    }

    public function getEventId(): string
    {
        return (string) ($this->data['event_id'] ?? '');
    }
}
