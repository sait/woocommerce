# Flujos Principales

## Activacion Del Plugin

1. WordPress carga `sait-woocommerce/SAIT_WOOCOMMERCE.php`.
2. Se registra `activate_SAIT_WOOCOMMERCE()` con `register_activation_hook`.
3. En activacion se ejecuta `SAIT_WOOCOMMERCE_Activator::SAIT_create_db()`.
4. Se crea o actualiza la tabla `{prefix}sait_claves`.

La tabla `sait_claves` guarda relaciones entre claves SAIT y IDs de WooCommerce:

- `tabla`: tipo de entidad (`arts`, `clientes`, `lineas`, etc.).
- `clave`: identificador SAIT.
- `wcid`: ID en WooCommerce/WordPress.

## Endpoints REST

El plugin registra tres rutas bajo `saitplugin/v1`:

- `GET /hello`: prueba simple, regresa `hello world!`.
- `POST /saitevents`: recibe XML de eventos SAIT.
- `POST /reenviar-pedido-sait/{idpedido}`: reenvia el pedido/cotizacion usando el ID de orden indicado. Es la ruta recomendada para recuperar envios cuando SAITNube/API no estuvo disponible.
- `GET /testpedido/{idpedido}`: alias historico para compatibilidad.

Todas usan `permission_callback => __return_true`; la proteccion real de `/saitevents` depende del header `x-AccessToken`.

## Convencion De Respuestas En Webhooks

En `POST /saitevents`, varios casos operativos responden HTTP `200` aunque el mensaje parezca un error, por ejemplo `ART NO EXISTE`, `STOCK ERR ACTEXIST`, `statusweb null`, `IGNORADO (ppubv*)` o `Correo ya asignado a otro usuario`.

La intencion es distinguir entre:

- Errores de transporte/autenticacion/formato, donde si aplica un codigo HTTP de error:
  - Token invalido: `401`.
  - XML invalido: `500`.
  - Errores reales de WordPress al crear terminos/categorias: `500`.
- Eventos recibidos correctamente pero no aplicables al estado actual de WooCommerce:
  - El producto no existe o no esta ligado.
  - El evento no corresponde al almacen configurado.
  - El evento no trae datos suficientes para actualizar precio o categoria.
  - El cliente no es cliente web o su correo ya pertenece a otro usuario.

Para esos casos no aplicables se usa `200` para confirmar a SAIT que el webhook fue recibido y evaluado. El texto de respuesta queda como diagnostico operativo, pero no debe interpretarse como fallo HTTP del endpoint. Esto evita que SAIT trate el evento como entrega fallida y lo reintente cuando el plugin ya decidio ignorarlo o no puede aplicarlo con la informacion disponible.

## Evento `MODART`

Archivo: `includes/SAIT_WOOCOMMERCE-process-events.php`

1. Lee `numart` desde `keys`.
2. Lee campos como `codigo`, `desc`, `linea`, `familia`, `categoria`, `numdep`,
   `modelo`, `statusweb`, `obs`, `peso`, `largo`, `ancho`, `altura`.
3. Si `statusweb` viene vacio, responde `statusweb null`.
4. Busca categoria en `sait_claves` usando la fuente configurada; si la opcion
   no existe usa `linea` y la tabla `lineas`. Con `none`, conserva las
   categorias actuales.
5. Busca producto mapeado en `sait_claves` con tabla `arts`.
6. Si `statusweb` es `0`, manda el producto a papelera si existe.
7. Si ya existe mapeo:
   - Restaura de papelera.
   - Actualiza nombre, SKU, GTIN/codigo global, categoria, descripcion corta y descripcion.
   - Si stock actual es cero o vacio, consulta existencia SAIT y actualiza stock.
8. Si no existe mapeo, primero busca el SKU. Por omision lo relaciona y
   actualiza; un complemento puede indicar `ignore` para dejarlo intacto.
9. Si tampoco existe por SKU:
   - Crea `WC_Product_Simple`.
   - Lo deja en `draft`.
   - Activa manejo de stock.
   - Asigna precio regular `0`.
   - Guarda relacion en `sait_claves`.

Con `SAITNube_MedidasArticulo_enabled` activa, las altas y actualizaciones
asignan peso, largo, ancho y altura. Cada valor ausente, vacio o en cero se
ignora y conserva el dato actual del producto. No se convierten unidades: SAIT
debe enviar kg y cm, las unidades que WooCommerce adopta al activar la opcion.

## Evento `ACTPRECIO`

1. Toma `numart`.
2. Ignora eventos que no traen precio normal positivo en `preciopub` o `precio1` a `precio5`.
3. Busca producto por `sait_claves` o por SKU.
4. Si `preciopub` viene en XML y es positivo, actualiza precio regular.
5. Si `SAITNube_PrecioLista` o `SAITNube_TipoCambio` estan configurados, consulta `/api/v3/articulos/{numart}`.
6. Puede recalcular con impuestos desde la lista configurada.
7. Si el articulo esta en dolares (`divisa === "D"`) y hay tipo de cambio, multiplica por TC.

## Evento `ACTEXIST`

1. Lee almacen base `SAITNube_NumAlm`.
2. Revisa si esta activo `SAITNube_ExistAlm_enabled`.
3. Si no esta activo multi-almacen, solo procesa si el almacen del evento coincide con el configurado.
4. Busca producto por mapeo o SKU.
5. Si multi-almacen esta activo, consulta SAITNube y suma existencias de `SAITNube_ExistAlm`.
6. Si multi-almacen no esta activo, usa la existencia del evento.

Nota: en la rama multi-almacen el total se cachea brevemente por articulo para evitar consultar la API en cada evento repetido.

## Evento `ACTTC`

1. Lee el nuevo tipo de cambio desde XML.
2. Si no cambio, responde `same TC`.
3. Guarda `SAITNube_TipoCambio`.
4. Consulta articulos en dolares con `statusweb=1`.
5. Actualiza precio regular en WooCommerce multiplicando `preciopub * nuevo TC`.

## Eventos De Categorias

Los eventos `MODFAMILIA`, `MODDEPTO`, `MODLINEA` y `MODCATEGO` llaman a `MODCATEGORIAWC()`.

La funcion:

- Crea una categoria `product_cat` si no existe mapeo.
- Actualiza nombre si ya existe.
- Si el term mapeado ya no existe, intenta encontrarlo por nombre o recrearlo.
- Guarda relaciones en `sait_claves`.

## Evento `MODCLI`

1. Lee `emailtw`.
2. Si no hay `emailtw`, no crea cliente web.
3. Si el cliente SAIT ya esta ligado a usuario WooCommerce:
   - Si cambio el correo, valida que no pertenezca a otro usuario.
   - Actualiza email.
   - Dispara correo de nueva cuenta.
4. Si no hay liga pero ya existe usuario con ese correo:
   - Inserta relacion en `sait_claves`.
5. Si no existe usuario:
   - Activa generacion automatica de password y username.
   - Crea cliente con `wc_create_new_customer`.
   - Guarda relacion en `sait_claves`.

## Orden WooCommerce -> SAIT

Archivo: `includes/SAIT_WOOCOMMERCE-orders.php`

1. `SAIT_sendOrder($id_pedido, $formapago)` carga la orden.
2. Si la orden ya tiene `_sait_envio_disparado = yes`, omite el envio automatico para evitar duplicados.
3. Lee `SAITNube_TipoDoc`.
4. Marca la orden con metadata de envio automatico disparado:
   - `_sait_envio_disparado`
   - `_sait_envio_disparado_at`
   - `_sait_envio_formapago`
   - `_sait_envio_tipodoc`
5. Genera pedido o cotizacion.
6. Para cada item:
   - Obtiene SKU como `numart`.
   - Consulta unidad en `/api/v3/articulos/{sku}`.
   - Si la partida guarda `_sait_promo_base_price` y `_sait_pjedesc`, usa esos
     valores históricos sin consultar el producto actual y envía ambos campos
     `pjedesc` (contrato Go) y `pjedesc1` (alias legacy, Go lo ignora).
     Para órdenes legacy con `base` pero sin `pjedesc` histórico, calcula
     el porcentaje contra `get_total()/qty`.
   - Sin metadata promocional, usa el precio unitario final histórico
     (`get_total()/qty`) y `pjedesc=0`.
7. Busca cliente SAIT por mapeo o por email.
8. Si no hay cliente, agrega objeto de cliente eventual.
9. Aplica funcion personalizada si la bandera esta activa.
10. Envia a SAITNube.

## Cliente HTTP SAIT

Todas las llamadas salientes pasan por `SAIT_WOOCOMMERCE_SaitClient`.

- GET usa timeout de 5 segundos y puede reintentar una vez ante `WP_Error` o
  JSON invalido.
- Los estados HTTP no exitosos no se reintentan automaticamente.
- POST usa timeout de 45 segundos y no se reintenta para evitar documentos
  duplicados.
- `SAIT_GetNube()` y `SAIT_PostNube()` permanecen como adaptadores temporales
  para el codigo legado.
- Las pruebas sustituyen el cliente o interceptan `https://sait-api.invalid`;
  no requieren endpoints ni credenciales reales.

## Logging Operativo

Los registros se consultan en `WooCommerce -> Estado -> Registros` usando la
fuente `sait-woocommerce`.

El contexto puede incluir evento, ID de orden, SKU, intento, operacion y estado
HTTP. No se registran API keys, tokens, correos, nombres, direcciones, partidas
completas ni cuerpos HTTP.

La metadata indica que WooCommerce disparo el envio automatico; no confirma que SAITNube lo haya recibido, porque el POST se hace sin esperar respuesta.

El endpoint manual `reenviar-pedido-sait/{idpedido}` no usa este bloqueo, para permitir recuperacion cuando SAITNube/API no estuvo disponible. Ese reenvio espera respuesta de SAITNube y guarda metadata del ultimo resultado:

- `_sait_ultimo_envio_estado`: `enviado`, `error` o `reintento_requerido`.
- `_sait_ultimo_status_code`: status HTTP recibido. `201` significa aceptado por SAIT.
- `_sait_ultimo_envio_at`
- `_sait_ultimo_envio_formapago`
- `_sait_ultimo_envio_tipodoc`
- `_sait_ultimo_envio_modo`
- `_sait_ultimo_error`, solo cuando el resultado no fue exitoso.

En la pantalla de edicion del pedido tambien se muestra el boton `Reenviar pedido a SAIT`. Ese boton ejecuta `admin-post.php?action=sait_reenviar_pedido_admin&order_id={id}`, valida permisos/nonce y llama el mismo flujo manual `SAIT_reenviarPedido()`.

## Sincronizacion Manual De Articulos

Archivo: `includes/SAIT_WOOCOMMERCE-art-sync.php`

Desde `Ajustes -> Configuracion SAIT`, el administrador puede:

- Sincronizar el precio y existencia de un SKU puntual.
- Programar una sincronizacion masiva por lotes.

Desde el listado de productos, cada fila tiene la accion `Sincronizar SAIT`, que ejecuta el mismo flujo puntual usando el SKU del producto.

Flujo por SKU:

1. El formulario envia `admin-post.php?action=sait_sync_articulo_sku`.
2. El handler valida permisos `manage_options` y nonce.
3. Consulta `/api/v3/articulos/{sku}` y `/api/v3/existencias/{sku}`.
4. Busca el producto por `sait_claves` o por SKU.
5. Calcula precio igual que `ACTPRECIO`: `preciopub`, luego `precio{lista}` con impuestos si hay lista configurada, y conversion por `SAITNube_TipoCambio` desde `preciopub` si `divisa = D`.
6. Calcula existencia desde `/api/v3/existencias/{sku}` usando almacen base o multi-almacen configurado. Si la API responde `result: null`, no actualiza stock, pero continua con el resultado de precio.
7. Actualiza precio regular, stock y metadata `_sait_precio_*` / `_sait_existencia_*`.

Flujo desde listado de productos:

1. El enlace envia `admin-post.php?action=sait_sync_articulo_product&product_id={id}`.
2. El handler valida permisos `edit_post` y nonce.
3. Lee el SKU del producto.
4. Ejecuta el mismo flujo de sincronizacion por SKU.
5. Regresa al listado de productos con un aviso administrativo. El aviso distingue entre actualizacion aplicada, sin cambios, producto/SKU no encontrado, errores HTTP, JSON invalido o existencia no encontrada para los almacenes configurados.

Flujo masivo:

1. El formulario envia `admin-post.php?action=sait_sync_articulos_start`.
2. Se inicializa el estado en `sait_art_sync_status`.
3. Se agenda `sait_sync_articulos_batch` con Action Scheduler o WP-Cron.
4. Cada lote consulta `/api/v3/articulos?statusweb=1&order=id&limit=200&offset={offset}`.
5. Se procesa cada articulo con la misma funcion que el SKU puntual.
6. Si el lote viene lleno, agenda el siguiente offset.
7. Si el lote viene incompleto o vacio, marca el proceso como finalizado.

Nota operativa: el proceso masivo usa la lista JSON directa que devuelve SAITNube y asume que respeta `limit` y `offset`. Tiene un limite de seguridad de lotes para evitar ejecuciones indefinidas si alguna API ignora `offset`.

El avance visible usa `procesados / total_estimado`. El total estimado se calcula desde productos WooCommerce con SKU; si el proceso supera esa cifra, se ajusta al numero procesado para evitar mostrar avances mayores al 100%.

## Sucursales En Frontend

Si `SAITNube_Sucursal_enabled === "1"`:

- Se agregan CSS/JS del modal.
- Se agrega boton en menu `primary`.
- Se imprime modal en `wp_footer`.
- Para usuarios autenticados, la selección se guarda en user meta
  `sucursal_seleccionada` por AJAX.
- Para visitantes, se guarda en la sesión de WooCommerce y se solicita su
  cookie de sesión; nunca se escribe el user ID `0`.

Promociones de catálogo y carrito leen la sucursal desde la misma fuente.

## Precios Promocionales Y Carrito

`SAIT_WOOCOMMERCE_Promotions` recalcula precios en el hook
`woocommerce_before_calculate_totals` si `SAITNube_Promo_enabled === "1"`.

El mismo módulo cambia el HTML de precios en catálogo/producto si
`SAITNube_PromoGlobal_enabled === "1"`.

Ambas rutas consultan SAITNube para obtener unidad y calcular precios.
