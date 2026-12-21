# Verificación de Bike Broker Core 1.0.0

Se ejecutaron pruebas de integración en instalaciones aisladas de WordPress Playground CLI 3.1.56 con el plugin real de ACF gratuito 6.8.10. Los datos de prueba se crearon exclusivamente en esas instalaciones; no se incluyen en la activación del plugin.

| Entorno observado | Resultado |
| --- | --- |
| WordPress 6.2.13 · PHP 7.4.33 · ACF Free 6.8.10 | Activación sin ACF y con ACF; 247 comprobaciones aprobadas. |
| WordPress 6.8.10 · PHP 8.3.33 · ACF Free 6.8.10 | Suite ampliada; 255 comprobaciones aprobadas. |

Las cifras incluyen 206 comprobaciones de claves únicas y tipos de campos para los 103 elementos ACF (incluidos tabs, mensajes y subcampos). El resto verifica el comportamiento del modelo, las reglas de validación y las consultas.

## Comprobaciones de comportamiento

- Activación sin ACF: CPT disponibles, aviso de dependencia y ausencia de ofertas precargadas.
- CPT de ofertas público, editor de bloques disponible; referencias y FAQs sin ruta pública ni contenido REST.
- Siete grupos ACF; ningún tipo de campo exclusivo de Pro; los grupos aparecen para su pantalla de edición correspondiente.
- Términos iniciales idempotentes; no duplican ubicaciones ni pisan los estados ya editados; cobertura nueva planificada.
- Campos de taxonomía ACF guardan relaciones nativas. Las búsquedas de zona incluyen descendientes.
- Referencias válidas generan la diferencia esperada; no se calculan porcentajes al mezclar monedas, referencias vencidas o datos ilustrativos con una oferta real.
- Se rechazan modelos, tipos de bici, nivel, antigüedad y ubicación incompatibles con la referencia elegida.
- Catálogo y archivo nativo excluyen vendidas, vencidas y ejemplos. Las consultas por precio respetan moneda y presupuesto.
- Archivo nativo de una zona conserva su término y aplica disponibilidad y moneda.
- Los ejemplos solo aparecen mediante una consulta explícita y no necesitan un enlace externo real.
- Ofertas reales exigen URL y revisión para marcarse disponibles; se rechazan precios negativos, esquemas de URL no admitidos, fechas inválidas, referencias invertidas y coordenadas incompletas.
- Una referencia de mercado requiere comparables, fecha y metodología. Los errores entre campos se entregan al manejador real de validación de ACF.
- FAQs globales y locales se reutilizan con herencia de ubicaciones; los contextos son independientes.
- Los grupos fijos de páginas guardan sus subcampos con ACF Free.
- Enlace del anuncio y permalink de WordPress usan claves diferentes; IDs vacíos no usan accidentalmente el post global.
- Rewrites disponibles después de activar. Desactivar elimina los registros del contenido del runtime y conserva posts y metadatos; reactivar restaura los registros.

Se configuró un manejador para convertir avisos y errores PHP procedentes de archivos de Bike Broker Core en fallos de prueba. No se detectaron avisos propios en la suite final.

## Alcance de la verificación

Playground usa PHP WASM y SQLite con la integración oficial de WordPress. No se ejecutó esta suite en MySQL/MariaDB ni en el servidor de producción del proyecto. Se comprobaron registro, datos, validación y consultas; no se validó visualmente un theme ni una integración de email, porque no forman parte de esta entrega. ACF Pro no se instaló para la prueba: la compatibilidad se basa en usar exclusivamente los tipos de campo incluidos también en su versión gratuita.

## Comprobación manual después de instalar

1. Activar ACF y Core; abrir Bike Broker y crear los términos iniciales si corresponde.
2. Abrir una oferta nueva: comprobar ficha, clasificaciones, precio y revisión. Guardar primero como borrador.
3. Probar una URL vacía para una oferta real o precio negativo: ACF debe marcar el campo correspondiente.
4. Cargar una URL real y fecha de revisión, marcar Disponible y publicar. Comprobar `/ofertas/` con el theme elegido.
5. Marcar Vendida o establecer una fecha de vencimiento pasada: debe salir del catálogo y conservar la ficha individual.
6. Crear una referencia publicada y vigente del mismo perfil; asignarla y comprobar el dato con `bb_core_get_offer_data`. Una referencia de otra moneda no debe aceptarse.
7. Editar una ubicación y una FAQ local; comprobar los campos de cobertura y su reutilización en el theme.

El contenido y precios usados en pruebas son ficticios. No constituyen observaciones del mercado.
