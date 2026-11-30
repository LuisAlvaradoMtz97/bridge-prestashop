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

namespace BridgePrestashop\Config;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Configuration;
use Throwable;

class ModuleConfig
{
    public const KEY_ENABLED = 'BRIDGEPRESTASHOP_ENABLED';
    public const KEY_WEBHOOK_URL = 'BRIDGEPRESTASHOP_WEBHOOK_URL';
    public const KEY_SECRET_TOKEN = 'BRIDGEPRESTASHOP_SECRET_TOKEN';
    public const KEY_TIMEOUT = 'BRIDGEPRESTASHOP_TIMEOUT';
    public const KEY_VERIFY_SSL = 'BRIDGEPRESTASHOP_VERIFY_SSL';
    public const KEY_NOTIFY_ORDERS = 'BRIDGEPRESTASHOP_NOTIFY_ORDERS';
    public const KEY_NOTIFY_STATUS_CHANGE = 'BRIDGEPRESTASHOP_NOTIFY_STATUS';
    public const KEY_NOTIFY_CUSTOMER_REGISTRATION = 'BRIDGEPRESTASHOP_NOTIFY_CUSTOMER';
    public const KEY_LOG_REQUESTS = 'BRIDGEPRESTASHOP_LOG_REQUESTS';
    public const KEY_NOTIFY_CUSTOMER_MESSAGE = 'BRIDGEPRESTASHOP_NOTIFY_CUSTOMER_MESSAGE';
    public const KEY_NOTIFY_CANCELLATIONS = 'BRIDGEPRESTASHOP_NOTIFY_CANCELLATIONS';
    public const KEY_NOTIFY_RETURNS = 'BRIDGEPRESTASHOP_NOTIFY_RETURNS';

    public const DEFAULT_TIMEOUT = 5;
    public const DEFAULT_VERIFY_SSL = true;
    public const DEFAULT_ENABLED = true;
    public const DEFAULT_NOTIFY_ORDERS = true;
    public const DEFAULT_NOTIFY_STATUS = true;
    public const DEFAULT_NOTIFY_CUSTOMER_REGISTRATION = true;
    public const DEFAULT_LOG_REQUESTS = true;
    public const DEFAULT_NOTIFY_CUSTOMER_MESSAGE = true;
    public const DEFAULT_NOTIFY_CANCELLATIONS = true;
    public const DEFAULT_NOTIFY_RETURNS = true;

    /**
     * Instala los valores por defecto en la configuración de PrestaShop.
     */
    public static function installDefaults(): bool
    {
        return Configuration::updateValue(self::KEY_ENABLED, '1')
            && Configuration::updateValue(self::KEY_WEBHOOK_URL, '')
            && Configuration::updateValue(self::KEY_SECRET_TOKEN, self::generateRandomToken())
            && Configuration::updateValue(self::KEY_TIMEOUT, (string) self::DEFAULT_TIMEOUT)
            && Configuration::updateValue(self::KEY_VERIFY_SSL, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_ORDERS, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_STATUS_CHANGE, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_CUSTOMER_REGISTRATION, '1')
            && Configuration::updateValue(self::KEY_LOG_REQUESTS, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_CUSTOMER_MESSAGE, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_CANCELLATIONS, '1')
            && Configuration::updateValue(self::KEY_NOTIFY_RETURNS, '1');
    }

    /**
     * Limpia la configuración al desinstalar.
     */
    public static function uninstall(): bool
    {
        $keys = [
            self::KEY_ENABLED,
            self::KEY_WEBHOOK_URL,
            self::KEY_SECRET_TOKEN,
            self::KEY_TIMEOUT,
            self::KEY_VERIFY_SSL,
            self::KEY_NOTIFY_ORDERS,
            self::KEY_NOTIFY_STATUS_CHANGE,
            self::KEY_NOTIFY_CUSTOMER_REGISTRATION,
            self::KEY_LOG_REQUESTS,
            self::KEY_NOTIFY_CUSTOMER_MESSAGE,
            self::KEY_NOTIFY_CANCELLATIONS,
            self::KEY_NOTIFY_RETURNS,
        ];

        $res = true;
        foreach ($keys as $key) {
            if (!Configuration::deleteByName($key)) {
                $res = false;
            }
        }

        return $res;
    }

    public static function isEnabled(): bool
    {
        return (bool) Configuration::get(self::KEY_ENABLED);
    }

    public static function getWebhookUrl(): string
    {
        return (string) Configuration::get(self::KEY_WEBHOOK_URL);
    }

    public static function getSecretToken(): string
    {
        return (string) Configuration::get(self::KEY_SECRET_TOKEN);
    }

    public static function getTimeout(): int
    {
        $timeout = (int) Configuration::get(self::KEY_TIMEOUT);

        return $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
    }

    public static function isVerifySsl(): bool
    {
        $val = Configuration::get(self::KEY_VERIFY_SSL);

        return $val === false ? self::DEFAULT_VERIFY_SSL : (bool) $val;
    }

    public static function shouldNotifyOrders(): bool
    {
        $val = Configuration::get(self::KEY_NOTIFY_ORDERS);

        return $val === false ? self::DEFAULT_NOTIFY_ORDERS : (bool) $val;
    }

    public static function shouldNotifyStatusChange(): bool
    {
        return (bool) Configuration::get(self::KEY_NOTIFY_STATUS_CHANGE);
    }

    public static function shouldNotifyCustomerRegistration(): bool
    {
        $val = Configuration::get(self::KEY_NOTIFY_CUSTOMER_REGISTRATION);

        return $val === false ? self::DEFAULT_NOTIFY_CUSTOMER_REGISTRATION : (bool) $val;
    }

    public static function shouldLogRequests(): bool
    {
        $val = Configuration::get(self::KEY_LOG_REQUESTS);

        return $val === false ? self::DEFAULT_LOG_REQUESTS : (bool) $val;
    }

    // Retorna el valor de las notificaciones de los mensajes
    public static function shouldNotifyCustomerMessage(): bool
    {
        return (bool) Configuration::get(self::KEY_NOTIFY_CUSTOMER_MESSAGE);
    }

    public static function shouldNotifyCancellations(): bool
    {
        $val = Configuration::get(self::KEY_NOTIFY_CANCELLATIONS);

        return $val === false ? self::DEFAULT_NOTIFY_CANCELLATIONS : (bool) $val;
    }

    public static function shouldNotifyReturns(): bool
    {
        $val = Configuration::get(self::KEY_NOTIFY_RETURNS);

        return $val === false ? self::DEFAULT_NOTIFY_RETURNS : (bool) $val;
    }

    /**
     * Genera un token secreto criptográficamente seguro por defecto.
     */
    public static function generateRandomToken(int $bytes = 32): string
    {
        try {
            return bin2hex(random_bytes($bytes));
        } catch (Throwable $e) {
            return md5(uniqid((string) mt_rand(), true));
        }
    }
}
