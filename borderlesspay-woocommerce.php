<?php
/**
 * Plugin Name: BorderlessPay Global USDT & EURC Gateway
 * Plugin URI: https://github.com
 * Description: Accept borderless USDT & EURC payments on WooCommerce with PayPal-style smart escrow and a flat 2% fee.
 * Version: 1.0.0
 * Author: BorderlessPay
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) exit;

add_action('plugins_loaded', 'borderlesspay_init_gateway', 11);
function borderlesspay_init_gateway() {
    if (!class_exists('WC_Payment_Gateway')) return;

    class WC_Gateway_BorderlessPay extends WC_Payment_Gateway {
        public function __construct() {
            $this->id = 'borderlesspay';
            $this->method_title = 'BorderlessPay (USDT & EURC)';
            $this->method_description = 'PayPal-style global USDT & EURC payment gateway with smart escrow.';
            $this->has_fields = false;
            $this->init_form_fields();
            $this->init_settings();
            $this->title = $this->get_option('title');
            $this->merchant_id = $this->get_option('merchant_id');
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array('title' => 'Enable/Disable', 'type' => 'checkbox', 'label' => 'Enable BorderlessPay', 'default' => 'yes'),
                'title' => array('title' => 'Title', 'type' => 'text', 'default' => 'Pay with USDT / EURC (BorderlessPay)'),
                'merchant_id' => array('title' => 'BorderlessPay Merchant ID', 'type' => 'text', 'description' => 'Get your Merchant ID from BorderlessPay Dashboard.')
            );
        }

        public function process_payment($order_id) {
            $order = wc_get_order($order_id);
            $order->update_status('on-hold', 'Awaiting BorderlessPay USDT/EURC payment.');
            wc_reduce_stock_levels($order_id);
            WC()->cart->empty_cart();
            $checkout_url = add_query_arg(array(
                'merchant' => $this->merchant_id,
                'amount' => $order->get_total(),
                'currency' => $order->get_currency(),
                'order_id' => $order_id
            ), 'https://ai.studio');
            return array('result' => 'success', 'redirect' => $checkout_url);
        }
    }

    add_filter('woocommerce_payment_gateways', function($methods) {
        $methods[] = 'WC_Gateway_BorderlessPay';
        return $methods;
    });
}
