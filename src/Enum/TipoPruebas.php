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

namespace BridgePrestashop\Enum;

if (!defined('_PS_VERSION_')) {
    exit;
}

enum TipoPruebas: string
{
    case PEDIDO_NUEVO = 'pedido_nuevo';
    case PEDIDO_MODIFICADO = 'pedido_modificado';
    case PEDIDO_CANCELADO = 'pedido_cancelado';
    case DEVOLUCION_PEDIDO = 'devolucion_pedido';
    case CLIENTE_NUEVO = 'cliente_nuevo';
    case MENSAJE_CLIENTE = 'mensaje_cliente';

    public function label(): string
    {
        return match ($this) {
            self::PEDIDO_NUEVO => 'Nuevo Pedido (order.created)',
            self::PEDIDO_MODIFICADO => 'Modificación de Pedido (order.status_updated)',
            self::PEDIDO_CANCELADO => 'Cancelación de Pedido (order.cancelled)',
            self::DEVOLUCION_PEDIDO => 'Devolución de Pedido (order_return.created)',
            self::CLIENTE_NUEVO => 'Nuevo Cliente (customer.created)',
            self::MENSAJE_CLIENTE => 'Mensaje de Cliente (customerMessage.created)',
        };
    }
}
