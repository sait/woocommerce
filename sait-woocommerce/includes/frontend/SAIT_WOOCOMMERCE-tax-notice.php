<?php

/**
 * Leyendas para tiendas que muestran el precio de lista sin IVA.
 *
 * WooCommerce no calcula impuestos en este modo: SAIT agrega el IVA al recibir
 * el pedido, por lo que solo se informa al cliente.
 */
class SAIT_WOOCOMMERCE_TaxNotice
{
	/** @var SAIT_WOOCOMMERCE_Settings */
	private $settings;

	public function __construct($settings)
	{
		$this->settings = $settings;
	}

	/** @return void */
	public function register_hooks()
	{
		if (!$this->settings->is_enabled(SAIT_WOOCOMMERCE_Settings::PRICES_WITHOUT_TAX_KEY)) {
			return;
		}

		add_filter('woocommerce_get_price_suffix', array($this, 'price_suffix'), 10, 2);
		add_action('woocommerce_cart_totals_after_order_total', array($this, 'render_totals_notice'));
		add_action('woocommerce_review_order_after_order_total', array($this, 'render_totals_notice'));
	}

	/**
	 * El sufijo nativo de WooCommerce solo aparece con impuestos activos; este
	 * filtro se ejecuta siempre.
	 *
	 * @param string     $suffix Sufijo calculado por WooCommerce.
	 * @param WC_Product $product Producto mostrado.
	 * @return string
	 */
	public function price_suffix($suffix, $product)
	{
		return $suffix . ' <small class="woocommerce-price-suffix">+ IVA</small>';
	}

	/** @return void */
	public function render_totals_notice()
	{
		echo '<tr class="sait-precios-sin-iva"><td colspan="2"><small>Precios no incluyen IVA.</small></td></tr>';
	}
}
