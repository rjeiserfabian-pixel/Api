<?php
/** Preguntas frecuentes (pregunta, respuesta, tema): las usan la portada (las primeras), la pagina de preguntas y la de planes. */
$preguntas = array(
    array('¿Necesito un certificado digital?', 'Para probar, no: usamos un certificado de pruebas con el beta de SUNAT. Para emitir en producción, cada empresa registra su propio certificado digital vigente (lo sube desde su portal) y su clave SOL.', 'empezar'),
    array('¿Cómo pruebo sin riesgo?', 'Con una llave sk_test_: los documentos van al entorno beta de SUNAT, sin efectos tributarios y sin consumir su cuota. Puede integrarse y validar todo antes de pasar a producción.', 'empezar'),
    array('¿Qué pasa si SUNAT está caído o lento?', 'Si envió su petición con Idempotency-Key, el documento queda en cola y lo reintentamos automáticamente con espera creciente. Cuando llegue a un estado final le avisamos por webhook.', 'emision'),
    array('¿Puedo llevar mi propia numeración?', 'Sí. Puede enviar el número de cada comprobante, o dejar que la API asigne los correlativos de forma atómica para sus series. También puede reservar números para emitirlos más tarde.', 'emision'),
    array('¿La API genera el PDF del comprobante?', 'Sí, si lo pide: facturas, boletas y notas de crédito y débito en A4 o ticket de 80 mm, con el logo, el color y el pie de página de cada empresa, el QR de SUNAT y el enlace de verificación. Si su sistema ya tiene su propio PDF, puede seguir usándolo.', 'emision'),
    array('¿Qué documentos puedo emitir?', 'Facturas, boletas, notas de crédito y débito, comprobantes de retención, guías de remisión, resúmenes diarios, comunicaciones de baja y reversiones.', 'emision'),
    array('¿Cómo se cuenta mi consumo mensual?', 'Cuenta un documento cuando SUNAT lo acepta usando una llave de producción. Las pruebas, las consultas, los reenvíos idempotentes y los documentos rechazados no consumen cuota.', 'planes'),
    array('¿Puedo cambiar de plan?', 'Sí, cuando lo necesite, desde su portal. Algunos planes se activan al instante y otros los confirmamos con usted.', 'planes'),
    array('¿Cómo compruebo que un comprobante es auténtico?', 'Escanee su código QR o ingrese sus datos en la página “Verificar documento”. No necesita crear una cuenta.', 'empezar'),
    array('¿Son una empresa afiliada a SUNAT?', 'No. Somos un servicio independiente de facturación electrónica que se integra con los servicios oficiales de SUNAT.', 'empezar'),
);
