# local_slxdhelpdesk — Formulario de soporte con tickets en Zammad

English: [README.md](README.md)

Plugin local de Moodle (4.5 a 5.3, versión alfa 0.3.0) de Studio LXD, genérico para cualquier plataforma que atienda
su soporte con [Zammad](https://zammad.org). Añade una página «Soporte» con un formulario que crea un ticket en Zammad por
su API REST, de servidor a servidor, y muestra el número de ticket. Las respuestas llegan por correo electrónico desde Zammad.

## Qué hace

- **Página** `/local/slxdhelpdesk/index.php`, accesible **sin iniciar sesión** (para quien no puede acceder). Formulario de
  Moodle (`moodleform`) con textos en plantillas Mustache: tipo de consulta, asunto, descripción y un adjunto opcional
  (imagen PNG, JPEG, GIF o WebP, o PDF; el tipo se comprueba por el contenido y el tamaño está limitado).
- **Con sesión**: el nombre y el correo son los de la cuenta y no se pueden cambiar. El ticket incluye el id, el nombre de
  usuario y el enlace al perfil de Moodle, la página de origen, el curso (si viene de uno) y el navegador.
- **Sin sesión**: nombre y correo obligatorios, y antispam sin servicios externos (sin reCAPTCHA):
  - campo trampa oculto (fuera de la pantalla y oculto a los lectores de pantalla);
  - tiempo mínimo de rellenado (por defecto, 5 s);
  - límite de envíos por hora por IP, por sesión y por usuario (por defecto, 5), en la caché de Moodle y con claves
    resumidas con SHA-1 (la caché no guarda IP ni ids de sesión).
- **Envío a Zammad**: crea el cliente por su correo (si ya existe, Zammad responde 422 y se sigue) y el ticket en el grupo
  configurado, con el cliente enlazado por `guess:<correo>`. **No fija la prioridad**: la ponen los disparadores de Zammad
  según el tipo de consulta (que también pueden cambiar el grupo).
- **Errores**: la persona ve un mensaje claro con el correo de soporte del sitio (`supportemail`) como alternativa y sus datos
  siguen en el formulario. En el registro de Moodle queda el evento `ticket_failed` con el paso y el estado HTTP, nunca con
  los datos de la consulta.
- **Confirmación** con el número de ticket y el correo al que llegarán las respuestas.

### Página de origen y curso

La página de origen es el parámetro `returnurl` (una URL local) o, si no lo hay, el *referer* si es del propio sitio. El curso
es el parámetro `courseid` o el de `returnurl` si es `/course/view.php?id=N`. Para enlazar el formulario desde el pie o desde
un curso:

```php
$url = new moodle_url('/local/slxdhelpdesk/index.php', ['returnurl' => $PAGE->url->out_as_local_url(false)]);
```

También se puede poner la URL del formulario en el ajuste del core `supportpage`, para que los enlaces «Contactar con el
soporte del sitio» lleven a él.

## Requisitos

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`).
- PHP 8.1 o superior (el mínimo que exija la versión de Moodle), con las extensiones `curl` y `fileinfo`.
- Un servidor Zammad (probado con 7.2) accesible desde el servidor de Moodle.
- Sin dependencias de otros plugins.

## Instalación

1. Copiar la carpeta a `local/slxdhelpdesk` (en Moodle 5.1 o superior, `public/local/slxdhelpdesk`).
2. Ejecutar `admin/cli/upgrade.php` (o *Administración del sitio → Notificaciones*).
3. Configurar el plugin y pulsar **Probar la conexión**.

## Configuración

*Administración del sitio → Plugins → Plugins locales → Formulario de soporte (Zammad) → Ajustes*:

| Ajuste | Nombre | Por defecto | Descripción |
|---|---|---|---|
| Activar el formulario | `enabled` | no | Sin activar (o sin URL y token), la página muestra que no está disponible y el correo de soporte |
| URL de Zammad | `zammadurl` | (vacío) | URL base, p. ej. `https://soporte.example.com` |
| Token de API | `token` | (vacío) | Token del usuario técnico de Zammad (ver abajo) |
| Token de consulta para estadísticas | `statstoken` | (vacío) | Opcional. Token de un usuario de Zammad con acceso de **lectura** a los tickets, para la API de estadísticas (ver abajo). Vacío: se usa `token` |
| Verificar el certificado TLS | `verifytls` | sí | Desactivar solo en pruebas locales con certificados autofirmados |
| Grupo | `group` | `Users` | Grupo de Zammad donde se crea el ticket (obligatorio al crearlo) |
| Atributo del tipo de consulta | `attribute` | `tipo_consulta` | Atributo del ticket que recibe el tipo; vacío para no enviarlo |
| Tipos de consulta | `querytypes` | `no_puedo_acceder`, `matricula`, `cursos_contenidos`, `diploma`, `otra` | Uno por línea, `valor` o `valor\|etiqueta`; el valor debe ser una opción del atributo de Zammad. Sin etiqueta se usa la traducción del plugin (`querytype_<valor>`) |
| Tamaño máximo del adjunto | `maxbytes` | 2 MB | Nunca supera el máximo del sitio |
| Consultas por hora | `ratelimit` | 5 | Por IP, sesión y usuario; 0 sin límite |
| Tiempo mínimo de rellenado | `mintime` | 5 s | Solo sin sesión; 0 sin comprobación |

La página **Probar la conexión** (`/local/slxdhelpdesk/testconnection.php`) llama a `GET /api/v1/users/me` con el token y
muestra el usuario de Zammad al que pertenece, o el paso y el estado HTTP del error.

Desde la línea de comandos:

```sh
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=zammadurl --set=https://soporte.example.com
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=token --set="$ZAMMAD_MOODLE_TOKEN"
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=enabled --set=1
```

## Zammad: usuario técnico con permisos mínimos

1. **Atributos del ticket** (Administración → Objetos → Ticket): el del tipo de consulta (selección con los mismos valores que
   el ajuste `querytypes`) y los de contexto, de tipo texto: `moodle_userid` (20), `moodle_username`, `moodle_profileurl`
   (URL, 1000), `moodle_pageurl` (URL, 1000), `moodle_course` y `user_agent` (1000). Si falta alguno, Zammad rechaza el
   ticket.
2. **Disparadores** que, al crear el ticket, asignen grupo y prioridad según el tipo de consulta.
3. **Rol** con el permiso `ticket.agent` (Zammad no deja crear clientes ni tickets a nombre de otros sin él) y acceso **solo de
   creación** (`create`) a los grupos de soporte: no puede leer ni cambiar tickets. Añade `user_preferences.access_token`
   para que el usuario pueda generar su token.
4. **Usuario técnico** con ese rol y un **token** limitado a `ticket.agent`. Guárdalo solo en la configuración de Moodle.

Peticiones que hace el plugin (cabecera `Authorization: Token token=…`):

| Paso | Petición | Respuestas aceptadas |
|---|---|---|
| Probar la conexión | `GET /api/v1/users/me` | 200 |
| Cliente | `POST /api/v1/users` con `email`, `login`, `firstname`, `lastname`, `roles: ["Customer"]` | 201, o 422 si ya existe |
| Ticket | `POST /api/v1/tickets` con `title`, `group`, `customer_id: "guess:<correo>"`, `article` (asunto, cuerpo en texto plano, tipo `web`, remitente `Customer`, adjunto en base64), el atributo del tipo y los atributos `moodle_*` y `user_agent` | 201 con `number` |

Las peticiones usan la clase `curl` de Moodle con 5 s de espera de conexión y 30 s en total, sin seguir redirecciones y
verificando el certificado TLS. Como la URL la fija la administración, no se aplica la lista de hosts bloqueados de cURL
(Zammad suele estar en el mismo servidor o en una red privada).

## API de estadísticas para otros plugins

`\local_slxdhelpdesk\api` ofrece a otros plugins (por ejemplo, un informe) estadísticas **agregadas** de los tickets
creados en un periodo, sin ningún dato de su contenido:

```php
if (\local_slxdhelpdesk\api::is_stats_configured()) {
    $stats = \local_slxdhelpdesk\api::ticket_statistics($from, $to); // Lanza api_exception si falla.
}
```

| Clave | Contenido |
|---|---|
| `total`, `open`, `closed` | Tickets creados en el periodo, abiertos y cerrados ahora (sin los fusionados ni los eliminados) |
| `bystate`, `bypriority` | Tickets por estado y por prioridad (con los tiempos y los incumplimientos de cada prioridad) |
| `firstresponse`, `resolution` | `n` y `avgminutes`: tickets medidos y media en minutos naturales (desde las fechas de creación, primera respuesta y cierre); `businessn` y `avgbusinessminutes`: media en minutos del calendario del SLA, como la calcula Zammad (`first_response_in_min`, `close_in_min`); `slan` y `breached`: tickets con SLA y cuántos se respondieron o cerraron fuera de plazo (`*_diff_in_min` negativo) |
| `overdue` | Tickets abiertos cuyo próximo vencimiento del SLA (`escalation_at`) ya ha pasado |
| `truncated` | Verdadero si se ha llegado al límite de 20 000 tickets leídos |

Cómo se obtienen: `GET /api/v1/users/me` (comprueba que el token puede leer algún grupo; si no, error `nopermission`),
`GET /api/v1/ticket_states?expand=true` (tipo de cada estado) y `GET /api/v1/tickets?expand=true&page=N&per_page=100`
(lee la base de datos de Zammad, no Elasticsearch). El resultado se guarda 15 minutos en la caché `ticketstats`; un error,
2 minutos, para que un Zammad caído no ralentice cada página.

El usuario técnico del formulario **no** puede leer tickets. Para las estadísticas crea en Zammad otro usuario con un rol de
`ticket.agent` y acceso **`read`** a los grupos (por ejemplo, el de consulta de solo lectura), genera su token y ponlo en
`statstoken`.

## Datos que se envían a Zammad

Nombre y apellidos, correo, tipo de consulta, asunto, descripción y adjunto. Con sesión, además: id y nombre de usuario de
Moodle y URL del perfil. Siempre que se conozcan: página de origen, curso y navegador (*user agent*). Moodle **no guarda
copia** de la consulta.

## Privacidad

El *provider* declara el envío a Zammad con `add_external_location_link` y no tiene datos que exportar ni borrar en Moodle:
las solicitudes de acceso o supresión se atienden en Zammad. La caché del límite de envíos solo guarda resúmenes SHA-1 y
horas de envío durante una hora.

## Eventos

- `\local_slxdhelpdesk\event\ticket_created`: número de ticket y tipo de consulta (sin datos personales). Usuario: el de la
  sesión, o 0 si no la hay.
- `\local_slxdhelpdesk\event\ticket_failed`: paso (`connection`, `customer` o `ticket`) y estado HTTP (0 si no hay conexión).

## Pruebas e integración continua

- **PHPUnit** (`tests/*_test.php`, con un transporte HTTP simulado en `tests/classes/fake_transport.php`): cuerpos de las
  peticiones con y sin sesión, cliente de la API y sus errores, estadísticas de tickets (`ticket_stats_test.php`), servicio y eventos, antispam, ajustes, adjuntos y privacidad.
- **Behat** (`tests/behat/support_form.feature`, etiqueta `@local_slxdhelpdesk`): formulario sin sesión (con comprobación de
  accesibilidad axe) y con sesión, error de Zammad, validación y tiempo mínimo, y formulario desactivado. No llama a Zammad:
  el ajuste oculto `simulate` (`success` o `error`) simula el servidor y **solo se respeta en sitios de prueba de Behat**.
- **GitHub Actions** (`.github/workflows/ci.yml`): `moodle-plugin-ci` (phplint, phpmd, phpcs, phpdoc, validate, savepoints,
  mustache, grunt, PHPUnit y Behat) sobre Moodle 4.5, 5.1, 5.2 y 5.3 (PHP 8.1 a 8.4, PostgreSQL 17 y MariaDB 11.4).

```sh
vendor/bin/phpunit --testsuite local_slxdhelpdesk_testsuite
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags @local_slxdhelpdesk
```

## Limitaciones

- Las estadísticas leen todos los tickets accesibles página a página (hasta 20 000) y filtran por fecha de creación en
  Moodle: con volúmenes mucho mayores convendría usar el buscador o los informes de Zammad.
- El token del formulario solo puede crear: «Mis consultas» dentro de Moodle necesitaría otro diseño (por ejemplo, el portal del cliente de
  Zammad).
- Un solo adjunto por consulta.

## Licencia

© 2026 Studio LXD. Este programa es software libre: puede redistribuirlo y/o modificarlo bajo los términos de la
[GNU General Public License](https://www.gnu.org/licenses/gpl-3.0.html) publicada por la Free Software Foundation, versión 3
o (a su elección) cualquier versión posterior.
