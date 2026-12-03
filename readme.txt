=== Reservas Doscar ===
Contributors: grupodoscar
Tags: reservas, booking, restaurante, citas, agenda
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sistema de reservas online con tu marca: página pública de reserva, agenda, clientes y estadísticas, sin cuotas por reserva.

== Description ==

Reservas Doscar convierte tu WordPress en un sistema de reservas completo para restaurantes, peluquerías, clínicas o estudios.

El cliente reserva desde el móvil en unos segundos, sin registrarse. Tú lo gestionas todo desde el escritorio de WordPress.

**Página pública**

* Tres plantillas: Bares y restaurantes (una sola pantalla), Moderno (4 pasos con portada) y Clásico.
* Sólo muestra huecos realmente libres, cruzando horarios, cierres, capacidad y reservas existentes.
* Si eliges una opción que una zona no admite, esa zona desaparece del selector.
* Reserva sin cuenta ni contraseña, con enlace propio para consultar o cancelar.
* Logo, portada, color de marca, contacto con logos de Instagram y WhatsApp, horario y mapa.

**Panel de gestión**

* Agenda en vista de día (una columna por recurso) y de semana.
* Reservas con filtros, reagendado con comprobación de disponibilidad, cancelación y exportación a CSV.
* Clientes construidos solos a partir de las reservas, agrupando a la misma persona aunque cambie el nombre o el teléfono.
* Estadísticas: reservas por día, servicios más pedidos, franjas horarias e ingresos.
* Recursos, servicios, horarios por día y por recurso, cierres puntuales y campos propios en el formulario.

**Equipo y permisos**

Tres roles propios: Gestor, Recepcionista y Profesional. El profesional sólo ve la agenda de su recurso.

**Protección de datos**

Política de privacidad generada con tus datos legales y registro de consentimientos con fecha, IP y navegador. El mapa es de OpenStreetMap, no de Google.

== Installation ==

1. Sube la carpeta `reservasdoscar` a `/wp-content/plugins/`, o instálala desde Plugins → Añadir nuevo → Subir plugin.
2. Actívala.
3. Ve a **Reservas → Ajustes** y rellena los datos de tu negocio.
4. Crea al menos un recurso, un servicio que lo admita y un horario semanal.
5. El plugin crea sola una página llamada "Reservar" con el shortcode `[reservasdoscar]`. Si prefieres otra, pega ese shortcode donde quieras.

== Frequently Asked Questions ==

= ¿Cobra la reserva al cliente? =

No. El plugin gestiona la reserva, no el cobro. Stripe se usa sólo para la licencia anual del propio plugin.

= ¿Funciona con cualquier tema? =

Sí. Los estilos van bajo el prefijo `rd-` para no chocar con el tema, y respetan el modo oscuro del navegador.

= ¿Necesito una cuenta de Google Maps? =

No. El mapa usa OpenStreetMap y la dirección se geocodifica con Nominatim, sin clave de API.

= Uso un plugin de caché. ¿Algo que tener en cuenta? =

Sí: excluye de la caché la página que lleva el shortcode. El formulario usa un nonce de WordPress y, si se sirve cacheado, puede caducar y rechazar la reserva.

= ¿Puedo traducirlo? =

Sí, está preparado para traducción con el dominio `reservasdoscar`. Los días, meses y formatos de fecha salen del idioma de WordPress.

== Shortcodes ==

* `[reservasdoscar]` — ficha del negocio + formulario de reserva.
* `[reservasdoscar vista="reservar"]` — sólo el formulario.
* `[reservasdoscar vista="ficha"]` — sólo contacto, horario y mapa.
* `[reservasdoscar_privacidad]` — política de privacidad generada.

También hay un bloque de Gutenberg llamado "Reservas Doscar".

== Changelog ==

= 1.0.0 =
* Versión inicial. Portado del sistema reservas.doscar.com a plugin de WordPress.
