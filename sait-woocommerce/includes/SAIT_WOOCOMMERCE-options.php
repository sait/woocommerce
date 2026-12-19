<?php
class SAITSettingsPage
{
    /**
     * Retiene los valores para ser usados en los callbacks
     */
    private $options;

	/** @var SAIT_WOOCOMMERCE_Settings */
	private $settings;

    /**
     * Inicializacion.
     */
    public function __construct(SAIT_WOOCOMMERCE_Settings $settings)
    {
		$this->settings = $settings;
        add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
        add_action( 'admin_init', array( $this, 'page_init' ) );
		add_action('add_option_' . SAIT_WOOCOMMERCE_Settings::OPTION_NAME, array($this, 'on_options_added'), 10, 2);
		add_action('update_option_' . SAIT_WOOCOMMERCE_Settings::OPTION_NAME, array($this, 'on_options_updated'), 10, 2);
    }

	/**
	 * Atiende el primer guardado de la configuracion.
	 *
	 * @param string $option Nombre de la opcion.
	 * @param mixed  $value  Valor guardado.
	 * @return void
	 */
	public function on_options_added($option, $value)
	{
		$this->on_options_updated(array(), $value);
	}

	/**
	 * Cambia WooCommerce a kg y cm solo cuando se activan las medidas.
	 *
	 * @param mixed $old_value Configuracion anterior.
	 * @param mixed $value     Configuracion guardada.
	 * @return void
	 */
	public function on_options_updated($old_value, $value)
	{
		$key = SAIT_WOOCOMMERCE_Settings::SYNC_MEASUREMENTS_KEY;
		$was_enabled = is_array($old_value) && isset($old_value[$key]) && $old_value[$key] === '1';
		$is_enabled = is_array($value) && isset($value[$key]) && $value[$key] === '1';
		if ($is_enabled && !$was_enabled) {
			update_option('woocommerce_weight_unit', 'kg');
			update_option('woocommerce_dimension_unit', 'cm');
		}
	}

    /**
     * Add options page
     */
    public function add_plugin_page()
    {
        // Las configuracion se mostrara en el submenu de opciones de administracion.
        add_options_page(
            'Settings Admin', 
            'Configuración SAIT', 
            'manage_options', 
            'opciones_sait_page', 
            array( $this, 'create_admin_page' )
        );
    }

    /**
     * Options page callback
     */
    public function create_admin_page()
    {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html('No tienes permisos para administrar esta configuracion.'));
		}

        // Se trae las opciones de SAIT
		$this->options = $this->settings->all();
        ?>
        <div class="wrap">
            <h1>Configuración SAIT</h1>
            <form method="post" action="options.php">
            <?php
                // Muestra los campos del grupo de opciones de SAIT
                settings_fields( 'opciones_sait_group' );
                do_settings_sections( 'opciones_sait_page' );
                submit_button();
            ?>
            </form>
            <?php
                if (class_exists('SAIT_WOOCOMMERCE_ArtSync')) {
                    SAIT_WOOCOMMERCE_ArtSync::render_admin_section();
                }
            ?>
        </div>
        <?php
    }

    /**
     * Definimos el grupo de opciones
     */
    public function page_init()
    {        
        // Registramos las opciones de SAIT
        register_setting(
            'opciones_sait_group', // Option group
			SAIT_WOOCOMMERCE_Settings::OPTION_NAME, // Option name
			array(
				'type'              => 'array',
				'sanitize_callback' => array($this, 'sanitize'),
				'default'           => $this->settings->defaults(),
			)
        );
        // Se define la seccion de configuracion de SAIT Nube
        add_settings_section(
            'SAITNube', // ID
            'Configuración SAITNube', // Title
            array( $this, 'print_section_info' ), // Callback
            'opciones_sait_page' // Page
        );  
        // Campo ApiKey
        add_settings_field(
            'SAITNube_APIKey',  
            'Apikey',  
            array( $this, 'SAITNube_APIKey_callback' ),  
            'opciones_sait_page',  
            'SAITNube'  
        );      
        // Campo URL
        add_settings_field(
            'SAITNube_URL', 
            'URL', 
            array( $this, 'SAITNube_URL_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        );  
        
        // Campo PrecioLista
        add_settings_field(
            'SAITNube_AccessToken', 
            'Token de acceso a plugin', 
            array( $this, 'SAITNube_AccessToken_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
        // Campo TipoDoc
        add_settings_field(
            'SAITNube_TipoDoc', 
            'TipoDoc: P=pedidos Q=Cotizaciones', 
            array( $this, 'SAITNube_TipoDoc_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 

		add_settings_field(
			SAIT_WOOCOMMERCE_Settings::CATEGORY_SOURCE_KEY,
			'Categoria de productos desde SAIT',
			array($this, 'SAITNube_CategoriaFuente_callback'),
			'opciones_sait_page',
			'SAITNube'
		);

		add_settings_field(
			SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY,
			'¿Agregar modelo a la descripción corta?',
			array($this, 'SAITNube_ModeloDescripcionCorta_enabled_callback'),
			'opciones_sait_page',
			'SAITNube'
		);

		add_settings_field(
			SAIT_WOOCOMMERCE_Settings::SYNC_MEASUREMENTS_KEY,
			'¿Tomar peso y medidas de los artículos?',
			array($this, 'SAITNube_MedidasArticulo_enabled_callback'),
			'opciones_sait_page',
			'SAITNube'
		);

		// Campo para activar o desactivar el modal de Sucursal
		add_settings_field(
			'SAITNube_Sucursal_enabled',
			'¿Seleccionar sucursal?',
			array( $this, 'SAITNube_Sucursal_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
		
        // Campo NumAlm
        add_settings_field(
            'SAITNube_NumAlm', 
            'NumAlm', 
            array( $this, 'SAITNube_NumAlm_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
		

		// Campo para activar o desactivar ocultar productos con precio en 0
		add_settings_field(
			'SAITNube_OcultarSinPrecio_enabled',
			'¿Ocultar Productos con Precio en 0?',
			array( $this, 'SAITNube_OcultarSinPrecio_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);

		// Campo para activar o desactivar la opción ExistAlm
		add_settings_field(
			'SAITNube_ExistAlm_enabled',
			'¿Mostrar existencia de multiples almacenes?',
			array( $this, 'SAITNube_ExistAlm_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
		
		// Campo ExistAlm
        add_settings_field(
            'SAITNube_ExistAlm', 
            'Mostrar existencia de estos almacenes', 
            array( $this, 'SAITNube_ExistAlm_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
		// Campo para activar el monto minimo de compra
		add_settings_field(
			'SAITNube_MinimoCarrito_Enabled',
			'Activar Monto minimo de compra',
			array( $this, 'SAITNube_MinimoCarrito_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
		// Campo MinimoCarrito
        add_settings_field(
            'SAITNube_MinimoCarrito', 
            'Monto minimo de compra', 
            array( $this, 'SAITNube_MinimoCarrito_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
				
        // Campo TipoCambio
        add_settings_field(
            'SAITNube_TipoCambio', 
            'TipoCambio', 
            array( $this, 'SAITNube_TipoCambio_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
		// Campo para activar o desactivar las promociones en el carrito
		add_settings_field(
			'SAITNube_Promo_enabled',
			'Calculo de precios y promociones en el carrito',
			array( $this, 'SAITNube_Promo_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);

        // Campo para activar o desactivar las promociones globales
		add_settings_field(
			'SAITNube_PromoGlobal_enabled',
			'Calculo de precios y promociones en la tienda',
			array( $this, 'SAITNube_PromoGlobal_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);

        // Campo PrecioLista
        add_settings_field(
            'SAITNube_PrecioLista', 
            'PrecioLista: vacio=preciopub', 
            array( $this, 'SAITNube_PrecioLista_callback' ), 
            'opciones_sait_page', 
            'SAITNube'
        ); 
		// Campo para activar o desactivar enviar las observaciones del pedido a SAIT
		add_settings_field(
			'SAITNube_PedidoObs_enabled',
			'Enviar a SAIT las observaciones del pedido',
			array( $this, 'SAITNube_PedidoObs_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
		
		// Campo para activar o desactivar enviar la direccion de envio en el pedido
		add_settings_field(
			'SAITNube_PedidoDirenvio_enabled',
			'Enviar a SAIT la direccion de envio',
			array( $this, 'SAITNube_PedidoDirenvio_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
		
		// Campo para activar o desactivar las funciones personalizadas de la empresa
		add_settings_field(
			'SAITNube_FuncionPersonalizadaPedido_enabled',
			'Usar funcion personalizada de pedido',
			array( $this, 'SAITNube_FuncionPersonalizadaPedido_enabled_callback' ),
			'opciones_sait_page',
			'SAITNube'
		);
    }

    /**
     * Sanitize each setting field as needed
     *
     * @param array $input Contains all settings fields as array keys
     */
    public function sanitize( $input )
    {
		return $this->settings->sanitize($input);
    }
	

    /** 
     * Imprime el texto de la seccion
     */
    public function print_section_info()
    {
        print 'Llena los campos debajo:';
    }

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_APIKey_callback()
    {
        printf(
            '<input type="text" id="SAITNube_APIKey" name="opciones_sait[SAITNube_APIKey]" value="%s" />',
            isset( $this->options['SAITNube_APIKey'] ) ? esc_attr( $this->options['SAITNube_APIKey']) : ''
        );
    }

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_URL_callback()
    {
        printf(
            '<input type="text" id="SAITNube_URL" name="opciones_sait[SAITNube_URL]" value="%s" />',
            isset( $this->options['SAITNube_URL'] ) ? esc_attr( $this->options['SAITNube_URL']) : ''
        );
    }

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_AccessToken_callback()
    {
        printf(
            '<input type="text" id="SAITNube_AccessToken" name="opciones_sait[SAITNube_AccessToken]" value="%s" />',
            isset( $this->options['SAITNube_AccessToken'] ) ? esc_attr( $this->options['SAITNube_AccessToken']) : ''
        );
    }

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_TipoDoc_callback()
    {
        printf(
            '<input type="text" id="SAITNube_TipoDoc" name="opciones_sait[SAITNube_TipoDoc]" value="%s" />',
            isset( $this->options['SAITNube_TipoDoc'] ) ? esc_attr( $this->options['SAITNube_TipoDoc']) : ''
        );
    }

	/**
	 * Muestra la clasificacion SAIT usada como categoria WooCommerce.
	 *
	 * @return void
	 */
	public function SAITNube_CategoriaFuente_callback()
	{
		$current = $this->settings->category_source();
		?>
		<select
			id="SAITNube_CategoriaFuente"
			name="opciones_sait[SAITNube_CategoriaFuente]"
		>
			<?php foreach ($this->settings->category_sources() as $value => $source): ?>
				<option value="<?php echo esc_attr($value); ?>" <?php selected($current, $value); ?>>
					<?php echo esc_html($source['label']); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			Si no se configura, se conserva Línea por compatibilidad con la versión 1.2.3.
		</p>
		<?php
	}

	/**
	 * Permite conservar o desactivar el comportamiento historico de MODART.
	 *
	 * @return void
	 */
	public function SAITNube_ModeloDescripcionCorta_enabled_callback()
	{
		$value = isset($this->options[SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY])
			? $this->options[SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY]
			: '1';
		?>
		<label>
			<input type="radio" name="opciones_sait[<?php echo esc_attr(SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY); ?>]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[<?php echo esc_attr(SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY); ?>]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<p class="description">
			Al activarlo, MODART escribe &quot;Modelo: ...&quot; en la descripción corta.
		</p>
		<?php
	}

	/**
	 * Permite que MODART asigne peso y dimensiones.
	 *
	 * @return void
	 */
	public function SAITNube_MedidasArticulo_enabled_callback()
	{
		$key = SAIT_WOOCOMMERCE_Settings::SYNC_MEASUREMENTS_KEY;
		$value = isset($this->options[$key]) ? $this->options[$key] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[<?php echo esc_attr($key); ?>]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[<?php echo esc_attr($key); ?>]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<p class="description">
			Al activarlo, MODART actualiza peso, largo, ancho y altura, y las unidades de WooCommerce cambian a kg y cm.
			Las medidas que ya tengan los productos no se convierten.
		</p>
		<?php
	}

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_TipoCambio_callback()
    {
        
        printf(
            '<input type="text" id="SAITNube_TipoCambio" name="opciones_sait[SAITNube_TipoCambio]" value="%s" readonly/>',
            isset( $this->options['SAITNube_TipoCambio'] ) ? esc_attr( $this->options['SAITNube_TipoCambio']) : ''
        );
        
    }

    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_NumAlm_callback()
    {
        printf(
            '<input type="text" id="SAITNube_NumAlm" name="opciones_sait[SAITNube_NumAlm]" value="%s" />',
            isset( $this->options['SAITNube_NumAlm'] ) ? esc_attr( $this->options['SAITNube_NumAlm']) : ''
        );
    }
	
    /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_PrecioLista_callback()
    {
        printf(
            '<input type="text" id="SAITNube_PrecioLista" name="opciones_sait[SAITNube_PrecioLista]" value="%s" />',
            isset( $this->options['SAITNube_PrecioLista'] ) ? esc_attr( $this->options['SAITNube_PrecioLista']) : ''
        );
    }
	
	public function SAITNube_Promo_enabled_callback()
	{
		$value = isset($this->options['SAITNube_Promo_enabled']) ? $this->options['SAITNube_Promo_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_Promo_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_Promo_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
	}


	public function SAITNube_PromoGlobal_enabled_callback()
	{
		$value = isset($this->options['SAITNube_PromoGlobal_enabled']) ? $this->options['SAITNube_PromoGlobal_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PromoGlobal_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PromoGlobal_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
	}
	
	public function SAITNube_Sucursal_enabled_callback()
	{
		$value = isset($this->options['SAITNube_Sucursal_enabled']) ? $this->options['SAITNube_Sucursal_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_Sucursal_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_Sucursal_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
		//$existAlm_activo = !empty($options['SAITNube_ExistAlm_enabled']) && $options['SAITNube_ExistAlm_enabled'] === '1';
	}
	

	public function SAITNube_OcultarSinPrecio_enabled_callback()
	{
		$value = isset($this->options['SAITNube_OcultarSinPrecio_enabled']) ? $this->options['SAITNube_OcultarSinPrecio_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_OcultarSinPrecio_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_OcultarSinPrecio_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
		//$existAlm_activo = !empty($options['SAITNube_ExistAlm_enabled']) && $options['SAITNube_ExistAlm_enabled'] === '1';
	}

	public function SAITNube_ExistAlm_enabled_callback()
	{
		$value = isset($this->options['SAITNube_ExistAlm_enabled']) ? $this->options['SAITNube_ExistAlm_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_ExistAlm_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_ExistAlm_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
		//$existAlm_activo = !empty($options['SAITNube_ExistAlm_enabled']) && $options['SAITNube_ExistAlm_enabled'] === '1';
	}
	
	 /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_ExistAlm_callback()
    {
        printf(
            '<input type="text" id="SAITNube_ExistAlm" name="opciones_sait[SAITNube_ExistAlm]" value="%s" />',
            isset( $this->options['SAITNube_ExistAlm'] ) ? esc_attr( $this->options['SAITNube_ExistAlm']) : ''
        );
    }
	
	public function SAITNube_MinimoCarrito_enabled_callback()
	{
		$value = isset($this->options['SAITNube_MinimoCarrito_Enabled']) ? $this->options['SAITNube_MinimoCarrito_Enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_MinimoCarrito_Enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_MinimoCarrito_Enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
	}
	
	 /** 
     * Obtiene el valor de la opcion y lo imprime
     */
    public function SAITNube_MinimoCarrito_callback()
    {
        printf(
            '<input type="text" id="SAITNube_MinimoCarrito" name="opciones_sait[SAITNube_MinimoCarrito]" value="%s" />',
            isset( $this->options['SAITNube_MinimoCarrito'] ) ? esc_attr( $this->options['SAITNube_MinimoCarrito']) : ''
        );
    }
	
	public function SAITNube_PedidoObs_enabled_callback()
	{
		$value = isset($this->options['SAITNube_PedidoObs_enabled']) ? $this->options['SAITNube_PedidoObs_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PedidoObs_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PedidoObs_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php

	}
	
	public function SAITNube_PedidoDirenvio_enabled_callback()
	{
		$value = isset($this->options['SAITNube_PedidoDirenvio_enabled']) ? $this->options['SAITNube_PedidoDirenvio_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PedidoDirenvio_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_PedidoDirenvio_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<?php
	}
	
	public function SAITNube_FuncionPersonalizadaPedido_enabled_callback()
	{
		$value = isset($this->options['SAITNube_FuncionPersonalizadaPedido_enabled']) ? $this->options['SAITNube_FuncionPersonalizadaPedido_enabled'] : '0';
		?>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_FuncionPersonalizadaPedido_enabled]" value="1" <?php checked('1', $value); ?> />
			Activado
		</label><br>
		<label>
			<input type="radio" name="opciones_sait[SAITNube_FuncionPersonalizadaPedido_enabled]" value="0" <?php checked('0', $value); ?> />
			Desactivado
		</label>
		<p class="description">
			<?php echo esc_html__('Compatibilidad heredada. Para personalizaciones nuevas usa un plugin complementario; este adaptador no se retirará antes de la versión 3.0.0.', 'sait-woocommerce'); ?>
		</p>
		<?php
	}

}
