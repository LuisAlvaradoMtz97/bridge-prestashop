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
use Configuration;
use Customer;
use Group;
use Shop;
use Throwable;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomerPayload implements PayloadInterface
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function fromCustomer(\Customer $customer, string $eventName = 'customer.created'): self
    {
        $idLang = (int) ($customer->id_lang ?: (\Configuration::get('PS_LANG_DEFAULT') ?: 1));
        $defaultGroup = new \Group((int) $customer->id_default_group, $idLang);
        $defaultGroupName = is_array($defaultGroup->name)
            ? ($defaultGroup->name[$idLang] ?? reset($defaultGroup->name))
            : (string) $defaultGroup->name;
        // Tienda
        $idShop = (int) ($customer->id_shop ?: (\Configuration::get('PS_SHOP_DEFAULT') ?: 1));
        $shop = new Shop($idShop);
        $shopUrl = (string) $shop->getBaseURL(true);
        $shopName = (string) $shop->name;
        // Grupos a los que pertenece
        $rawGroups = $customer->getGroups();
        if (empty($rawGroups)) {
            $rawGroups = [(int) $customer->id_default_group];
        }
        $groups = array_values(array_map('intval', $rawGroups));
        $data = [
            'event' => $eventName,
            'event_id' => self::generateUuidV4(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'customer' => [
                'id' => (int) $customer->id,
                'id_gender' => (int) $customer->id_gender,
                'firstname' => (string) $customer->firstname,
                'lastname' => (string) $customer->lastname,
                'email' => (string) $customer->email,
                'company' => (string) $customer->company,
                'siret' => (string) $customer->siret,
                'ape' => (string) $customer->ape,
                'website' => (string) $customer->website,
                'birthday' => (string) $customer->birthday,
                'newsletter' => (bool) $customer->newsletter,
                'optin' => (bool) $customer->optin,
                'active' => (bool) $customer->active,
                'is_guest' => (bool) $customer->is_guest,
                'default_group' => [
                    'id' => (int) $customer->id_default_group,
                    'name' => (string) $defaultGroupName,
                ],
                'groups' => $groups,
                'date_add' => (string) $customer->date_add,
                'date_upd' => (string) $customer->date_upd,
            ],
        ];

        return new self($data);
    }

    public static function createTestPayload(string $eventName = 'customer.created'): self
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
            'event_id' => self::generateUuidV4(),
            'timestamp' => date('c'),
            'shop' => [
                'id' => $idShop,
                'name' => $shopName,
                'url' => $shopUrl,
            ],
            'customer' => [
                'id' => 99999,
                'id_gender' => 1,
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john.doe@example.com',
                'company' => 'Empresa Test',
                'siret' => '12345678900012',
                'ape' => '6201Z',
                'website' => 'https://example.com',
                'birthday' => '1990-01-01',
                'newsletter' => true,
                'optin' => false,
                'active' => true,
                'is_guest' => false,
                'default_group' => [
                    'id' => 3,
                    'name' => 'Cliente',
                ],
                'groups' => [3],
                'date_add' => date('Y-m-d H:i:s'),
                'date_upd' => date('Y-m-d H:i:s'),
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
        return (string) ($this->data['event'] ?? 'customer.created');
    }

    public function getEventId(): string
    {
        return (string) ($this->data['event_id'] ?? '');
    }

    private static function generateUuidV4(): string
    {
        try {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        } catch (\Throwable $e) {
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
