<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish strings of local_slxdhelpdesk.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['antispam'] = 'Antispam';
$string['antispam_desc'] = 'A quien no ha iniciado sesión también se le aplica un campo trampa oculto. No se usa ningún servicio externo de CAPTCHA.';
$string['attachment'] = 'Captura o documento (opcional)';
$string['attachment_help'] = 'Puedes adjuntar una imagen (PNG, JPEG, GIF o WebP) o un PDF, por ejemplo una captura de pantalla del problema.';
$string['attachment_info'] = 'Imagen o PDF, hasta {$a}.';
$string['attribute'] = 'Atributo del tipo de consulta';
$string['attribute_desc'] = 'Nombre del atributo del ticket de Zammad que recibe el tipo de consulta. Déjalo vacío para no enviarlo.';
$string['backtosite'] = 'Continuar';
$string['cachedef_ticketstats'] = 'Estadísticas agregadas de los tickets de un periodo';
$string['confirmation_email'] = 'Te responderemos por correo electrónico a <strong>{$a}</strong>. Para añadir información, responde al correo que recibirás.';
$string['confirmation_heading'] = 'Hemos recibido tu consulta';
$string['confirmation_number'] = 'Número de ticket: <strong>{$a}</strong>';
$string['connection'] = 'Conexión con Zammad';
$string['description'] = 'Descripción';
$string['disabled'] = 'El formulario de soporte no está disponible en este momento.';
$string['email'] = 'Correo electrónico';
$string['email_help'] = 'Te enviaremos las respuestas a esta dirección.';
$string['enabled'] = 'Activar el formulario de soporte';
$string['enabled_desc'] = 'Muestra el formulario de soporte y envía las consultas a Zammad.';
$string['error_api'] = 'No se ha podido enviar tu consulta. Vuelve a intentarlo dentro de unos minutos.';
$string['error_attachmentsize'] = 'El archivo es demasiado grande. El tamaño máximo es {$a}.';
$string['error_attachmenttype'] = 'Solo se pueden adjuntar imágenes (PNG, JPEG, GIF o WebP) y archivos PDF.';
$string['error_ratelimit'] = 'Has enviado varias consultas en poco tiempo. Espera un rato antes de enviar otra.';
$string['error_spam'] = 'No se ha podido enviar tu consulta.';
$string['error_toofast'] = 'El formulario se ha enviado demasiado rápido. Revisa tu consulta y vuelve a enviarla.';
$string['event_ticket_created'] = 'Ticket de soporte creado';
$string['event_ticket_failed'] = 'Ticket de soporte no creado';
$string['group'] = 'Grupo';
$string['group_desc'] = 'Grupo de Zammad que recibe los tickets. Los disparadores de Zammad pueden moverlos a otro grupo.';
$string['honeypot'] = 'Deja este campo vacío';
$string['intro'] = 'Cuéntanos qué ocurre y te responderemos por correo electrónico. Los campos marcados como obligatorios deben rellenarse.';
$string['intro_loggedin'] = 'Tu consulta incluirá tu cuenta de usuario y la página desde la que vienes, para poder ayudarte antes.';
$string['maxbytes'] = 'Tamaño máximo del adjunto';
$string['maxbytes_desc'] = 'Tamaño máximo del adjunto opcional (una imagen o un PDF).';
$string['mintime'] = 'Tiempo mínimo de rellenado (segundos)';
$string['mintime_desc'] = 'Las consultas sin sesión enviadas en menos tiempo se rechazan por automáticas. Con 0 no se comprueba.';
$string['name'] = 'Nombre y apellidos';
$string['other_contact'] = 'También puedes escribir a <a href="mailto:{$a}">{$a}</a>.';
$string['pagetitle'] = 'Contacto';
$string['pluginname'] = 'Formulario de soporte (Zammad)';
$string['privacy:metadata:zammad'] = 'El formulario de soporte envía la consulta al sistema de soporte Zammad que configura la administración del sitio, que la guarda como ticket. Moodle no conserva ninguna copia.';
$string['privacy:metadata:zammad:attachment'] = 'El adjunto opcional (una imagen o un PDF).';
$string['privacy:metadata:zammad:course'] = 'El curso de la página de origen.';
$string['privacy:metadata:zammad:description'] = 'El asunto, la descripción y el tipo de consulta.';
$string['privacy:metadata:zammad:email'] = 'El correo electrónico de la persona, para responderle y asociarle el ticket.';
$string['privacy:metadata:zammad:name'] = 'El nombre y los apellidos de la persona.';
$string['privacy:metadata:zammad:pageurl'] = 'La URL de la página de origen.';
$string['privacy:metadata:zammad:profileurl'] = 'La URL del perfil de Moodle de la persona, si ha iniciado sesión.';
$string['privacy:metadata:zammad:useragent'] = 'El navegador y el sistema operativo de la persona.';
$string['privacy:metadata:zammad:userid'] = 'El identificador de usuario de Moodle, si ha iniciado sesión.';
$string['privacy:metadata:zammad:username'] = 'El nombre de usuario de Moodle, si ha iniciado sesión.';
$string['querytype'] = 'Tipo de consulta';
$string['querytype_cursos_contenidos'] = 'Cursos y contenidos';
$string['querytype_diploma'] = 'Diploma';
$string['querytype_matricula'] = 'Matrícula';
$string['querytype_no_puedo_acceder'] = 'No puedo acceder';
$string['querytype_otra'] = 'Otra';
$string['querytypes'] = 'Tipos de consulta';
$string['querytypes_desc'] = 'Uno por línea, como <code>valor</code> o <code>valor|etiqueta</code>. El valor debe coincidir con una opción del atributo de Zammad. Sin etiqueta, se usa la etiqueta traducida del plugin, si la hay.';
$string['ratelimit'] = 'Consultas por hora';
$string['ratelimit_desc'] = 'Número máximo de consultas por hora desde una misma dirección IP, sesión o usuario. Con 0 no hay límite.';
$string['send'] = 'Enviar';
$string['settings'] = 'Ajustes';
$string['settings_intro'] = 'El formulario de soporte está en <a href="{$a->formurl}">{$a->formurl}</a>. Después de guardar los ajustes, <a href="{$a->testurl}">prueba la conexión</a>.';
$string['statstoken'] = 'Token de consulta para estadísticas';
$string['statstoken_desc'] = 'Opcional. Token de un usuario de Zammad que pueda <strong>leer</strong> los tickets (permiso <code>ticket.agent</code> con acceso <code>read</code> a los grupos), para que otros plugins (por ejemplo, los informes) obtengan estadísticas agregadas: número de tickets, prioridades, estados, tiempos de respuesta y de resolución e incumplimientos del SLA. Si se deja vacío, se usa el token de API, que normalmente solo puede crear tickets.';
$string['subject'] = 'Asunto';
$string['testconnection'] = 'Probar la conexión';
$string['testconnection_failed'] = 'La conexión ha fallado (paso: {$a->stage}, estado HTTP: {$a->status}). Revisa la URL, el token y el acceso de red de Moodle a Zammad.';
$string['testconnection_ok'] = 'La conexión funciona. El token pertenece al usuario de Zammad <strong>{$a}</strong>.';
$string['tickets'] = 'Tickets';
$string['token'] = 'Token de API';
$string['token_desc'] = 'Token de un usuario de Zammad que pueda crear clientes y tickets (permiso <code>ticket.agent</code> con acceso solo de creación a los grupos).';
$string['verifytls'] = 'Verificar el certificado TLS';
$string['verifytls_desc'] = 'Desactívalo solo para pruebas locales con certificados autofirmados.';
$string['zammadurl'] = 'URL de Zammad';
$string['zammadurl_desc'] = 'URL base del servidor de Zammad, por ejemplo https://soporte.example.com.';
