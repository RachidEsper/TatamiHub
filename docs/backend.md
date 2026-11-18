# Documentación técnica del backend (Laravel)

Este documento explica cómo está hecha la aplicación de `backend/`: el recorrido de una petición, las rutas, la base de datos, cada pieza del código y cómo se cumplen la seguridad y la accesibilidad. Para instalarla y usarla, ver el [README](../README.md).

## 1. Recorrido de una petición

```text
Navegador ──► routes/web.php ──► middleware (sesión, CSRF, auth, can:admin, throttle)
                                     │
                                     ▼
                              Controlador ──► Form Request (validación)
                                     │
                                     ▼
                                  Modelo (Eloquent) ──► PostgreSQL
                                     │
                                     ▼
                              Vista Blade ──► SecurityHeaders ──► Navegador
```

1. **Ruta.** `routes/web.php` decide qué controlador atiende la URL y qué middleware se aplica antes.
2. **Middleware.** Laravel verifica la sesión y el token CSRF de todos los formularios. Además, según la ruta:
   - `auth` exige haber iniciado sesión.
   - `can:admin` exige el rol de administrador.
   - `throttle:5,1` permite como máximo 5 envíos por minuto.
3. **Controlador.** Valida los datos (en el propio controlador o con un *Form Request*), aplica las reglas de negocio y usa los modelos.
4. **Vista.** Blade genera el HTML. Todo lo que se imprime con `{{ }}` se escapa automáticamente.
5. **Cabeceras.** `SecurityHeaders` agrega las cabeceras de seguridad a la respuesta.

## 2. Rutas

| Método | URL | Controlador | Acceso |
|---|---|---|---|
| GET | `/` | `LandingController` | Público |
| POST | `/contacto` | `ContactController@store` | Público, 5 por minuto |
| GET | `/login` | `AuthController@create` | Solo invitados |
| POST | `/login` | `AuthController@store` | Solo invitados, 5 por minuto |
| POST | `/logout` | `AuthController@destroy` | Con sesión |
| GET | `/clases` | `ClassSessionController@index` | Con sesión |
| POST | `/clases/{clase}/reservas` | `BookingController@store` | Con sesión |
| GET | `/mis-reservas` | `BookingController@index` | Con sesión |
| DELETE | `/reservas/{reserva}` | `BookingController@destroy` | Con sesión, solo reservas propias |
| GET, POST, PUT, DELETE | `/usuarios/...` | `UserController` (CRUD completo) | Administrador |
| GET, DELETE | `/mensajes/...` | `ContactMessageController` (listar, ver, eliminar) | Administrador |
| GET | `/up` | Laravel (chequeo de salud) | Público |

Los formularios HTML solo envían GET y POST. Para PUT y DELETE se agrega `@method('PUT')` o `@method('DELETE')`, que Laravel interpreta.

## 3. Base de datos

```text
users 1 ──── * bookings * ──── 1 class_sessions
contact_messages (independiente)
```

| Tabla | Columnas propias | Notas |
|---|---|---|
| `users` | `name`, `email` (único), `password` (hash bcrypt), `role` (`admin` / `alumno`) | Tabla estándar de Laravel más `role` |
| `class_sessions` | `discipline`, `instructor`, `starts_at` (índice), `ends_at`, `capacity` | Se llama así porque `class` es palabra reservada en PHP |
| `bookings` | `user_id`, `class_session_id` | **Índice único** `(user_id, class_session_id)`. Ambas claves foráneas borran en cascada |
| `contact_messages` | `name`, `email`, `phone` (opcional), `reason`, `message`, `read_at` (índice) | `read_at = null` significa sin leer |

Las migraciones están en `database/migrations/`. Las de `2026_11_15_*` son propias del proyecto. Las demás son las estándar de Laravel: sesiones, caché y colas, todas guardadas en PostgreSQL.

**Seeders** (`database/seeders/`):

- `UserSeeder` crea 1 administrador y 4 alumnos con la contraseña `password`. Usa `firstOrCreate`, así que se puede ejecutar varias veces.
- `ClassSessionSeeder` crea 10 clases con fechas relativas al día en que se ejecuta y llena una clase de Boxeo para mostrar el caso "Completa". Si ya hay clases, no hace nada.

## 4. Código, archivo por archivo

### Modelos (`app/Models/`)

| Modelo | Responsabilidad |
|---|---|
| `User` | Roles (`ROLE_ADMIN`, `ROLE_ALUMNO`), `isAdmin()`, `roleLabel()` y la relación `bookings()`. El cast `hashed` aplica el hash a la contraseña al guardarla. `password` y `remember_token` están ocultos al serializar |
| `ClassSession` | Lo que sabe de sí misma una clase: `hasStarted()`, `canBeCancelled()` (hasta `CANCEL_LIMIT_HOURS = 2` horas antes del inicio) y `availableSpots()`. Este último reutiliza `bookings_count` si la consulta ya lo cargó, para no repetir consultas |
| `Booking` | Une un usuario con una clase. Cancelar una reserva la elimina |
| `ContactMessage` | Motivos válidos (`REASONS`), `markAsRead()` y el filtro `unread()` |

Los campos asignables se declaran con el atributo `#[Fillable]`. Cualquier otro campo que llegue en la petición se ignora (protección contra asignación masiva).

### Controladores (`app/Http/Controllers/`)

| Controlador | Qué hace |
|---|---|
| `LandingController` | Página pública con las próximas 6 clases y sus cupos |
| `ContactController` | Normaliza (recorta espacios, pasa el correo a minúsculas), valida y guarda el mensaje. Siempre vuelve a `/#contacto` |
| `AuthController` | Ingreso con `Auth::attempt`. Ante un error muestra el mismo mensaje para correo y contraseña. Al ingresar regenera la sesión y al salir la invalida |
| `ClassSessionController` | Clases que todavía no terminaron, con la cantidad de reservas y las reservas del usuario actual |
| `BookingController` | Reservar y cancelar. Contiene las reglas de negocio importantes (sección 5) |
| `UserController` | CRUD de usuarios. Un administrador no puede eliminarse ni quitarse el rol de administrador |
| `ContactMessageController` | Bandeja de mensajes: primero los no leídos. Abrir un mensaje lo marca como leído |

### Validación (`app/Http/Requests/`)

`UserRequest` es la base común y está pensada como una segunda barrera:

- `authorize()` vuelve a exigir el rol de administrador, aunque la ruta ya lo exige.
- `prepareForValidation()` normaliza el nombre y el correo.

`StoreUserRequest` y `UpdateUserRequest` solo cambian dos reglas:

- El correo debe ser único. En la edición no cuenta el correo del propio usuario.
- La contraseña es obligatoria al crear y opcional al editar (vacía conserva la actual). Debe tener 8 caracteres o más, al menos una letra y un número, y coincidir con la confirmación.

### Otros archivos

| Archivo | Qué hace |
|---|---|
| `app/Http/Middleware/SecurityHeaders.php` | Cabeceras de seguridad en todas las respuestas (ver sección 6) |
| `app/Providers/AppServiceProvider.php` | Define el Gate `admin`, pone las fechas en español y le pasa al menú la cantidad de mensajes sin leer |
| `bootstrap/app.php` | Registra `SecurityHeaders` y redirige a `/clases` a quien ya inició sesión y abre `/login` |
| `resources/views/layouts/app.blade.php` | Plantilla de las pantallas internas: enlace para saltar al contenido, menú según el rol y mensajes de resultado |
| `resources/views/landing.blade.php` | Página pública completa (tiene su propio `<head>`) |
| `resources/views/errors/` | Páginas de error en español (403, 404, 419, 429, 500, 503) |
| `public/js/app.js` | JavaScript mínimo (sección siguiente) |
| `public/css/tatamihub.css` | Estilos. Los colores se definen como variables en `:root` |

### JavaScript (`public/js/app.js`)

El JavaScript solo mejora la experiencia. **Todas las reglas se validan en el servidor**, y la aplicación funciona igual sin JavaScript. Hace cuatro cosas:

1. Pide confirmación antes de enviar los formularios marcados con `data-confirm` (eliminar, cancelar).
2. Desactiva el botón después del primer envío, para evitar dobles clics.
3. Filtra la tabla de clases por disciplina y anuncia el resultado a los lectores de pantalla.
4. Lleva el foco al primer campo con error o, si no hay errores, al mensaje de resultado (por ejemplo, "Reserva confirmada").

## 5. Reglas de negocio de las reservas

`BookingController@store` reserva dentro de una transacción:

```php
DB::transaction(function () {
    $class = ClassSession::query()->lockForUpdate()->findOrFail($id); // bloquea la fila de la clase
    // 1. ¿Ya empezó?      → error
    // 2. ¿Ya la reservó?  → error
    // 3. ¿Cupo lleno?     → error
    // 4. Crea la reserva
});
```

`lockForUpdate()` hace que PostgreSQL ponga en fila las reservas simultáneas de la **misma** clase. La segunda reserva espera a que termine la primera y ya ve el cupo actualizado, así que el cupo no se puede superar.

Si dos peticiones del mismo usuario llegan exactamente a la vez, el índice único de `bookings` rechaza la segunda. El controlador captura ese error (`UniqueConstraintViolationException`) y muestra "Ya tenés una reserva para esta clase".

`BookingController@destroy` controla dos cosas:

- La reserva tiene que ser del usuario actual. Si no, responde 403, aunque quien la pida sea administrador.
- Tiene que faltar más de `CANCEL_LIMIT_HOURS` para el inicio de la clase.

## 6. Seguridad

Se revisó el código contra las categorías del OWASP Top 10 (2021). Además se ejecutó `composer audit`, que no encontró vulnerabilidades conocidas en las dependencias.

| Riesgo | Cómo se cubre | Dónde |
|---|---|---|
| **Control de acceso** (A01) | Las rutas privadas exigen `auth`. Usuarios y mensajes exigen además el Gate `admin`, que `UserRequest::authorize()` vuelve a verificar. Solo se cancelan reservas propias | `routes/web.php`, `BookingController@destroy` |
| **Criptografía** (A02) | Contraseñas con bcrypt (12 rondas), mediante el cast `hashed`. En producción: HTTPS, cookie `secure` y HSTS (sección 8) | `User`, `SecurityHeaders` |
| **Inyección SQL** (A03) | Solo se usan Eloquent y el Query Builder, que envían los valores como parámetros. El único SQL escrito a mano (`orderByRaw('read_at is not null')`) es fijo y no recibe datos del usuario | Controladores |
| **XSS** (A03) | Blade escapa toda la salida y no hay ningún `{!! !!}`. La CSP no permite scripts ni estilos en línea. El enlace `mailto:` codifica el correo con `rawurlencode` | Vistas, `SecurityHeaders` |
| **Diseño inseguro** (A04) | Las reglas de cupo y de duplicados no dependen del navegador: transacción con bloqueo e índice único en la base | `BookingController@store` |
| **Configuración** (A05) | Cabeceras CSP, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy` y `Permissions-Policy`. Se oculta `X-Powered-By`. Las páginas de error no muestran detalles internos con `APP_DEBUG=false` | `SecurityHeaders`, `errors/` |
| **Dependencias** (A06) | `composer audit` sin advertencias. Laravel 13 y PHP 8.5 con soporte vigente | `composer.lock` |
| **Autenticación** (A07) | Límite de 5 intentos de ingreso por minuto. Mismo mensaje de error para correo y contraseña (no revela qué cuentas existen). La sesión se regenera al ingresar y se invalida al salir. Las contraseñas exigen 8 caracteres o más, con letras y números | `AuthController`, `UserRequest` |
| **Integridad de datos** (A08) | Token CSRF en todos los formularios. Salir de la sesión es un POST, así que un enlace externo no puede cerrarla | Vistas (`@csrf`) |
| **Registro de eventos** (A09) | Los errores se registran en `storage/logs` (canal `stack`) | `config/logging.php` |
| **SSRF** (A10) | No aplica: la aplicación no pide recursos a URLs que indique el usuario | — |

Otros controles:

- **Asignación masiva.** Solo se guardan los campos de `#[Fillable]`, y siempre a partir de `$request->validated()`.
- **Clickjacking.** `frame-ancestors 'none'` y `X-Frame-Options: DENY` impiden que otro sitio muestre esta aplicación dentro de un marco.
- **Spam en contacto.** Límite de 5 envíos por minuto y largo máximo de cada campo.
- **Archivos sensibles.** `.env` y `vendor/` están en `.gitignore`. Se verificó que el repositorio no versiona credenciales.

## 7. Accesibilidad (WCAG 2.1, nivel AA)

| Criterio WCAG | Cómo se cumple |
|---|---|
| 1.1.1 Contenido no textual | Las ilustraciones informativas tienen `alt`. Las decorativas (logo junto al nombre, dibujo de cada disciplina junto a su título, el punto "●") tienen `alt=""` o `aria-hidden` |
| 1.3.1 Información y relaciones | Encabezados en orden (h1 → h2 → h3), tablas con `<th scope="col">`, `<label for>` en cada campo y listas de definición (`<dl>`) en las fichas |
| 1.3.5 Propósito de los campos | `autocomplete` en nombre, correo, teléfono y contraseñas |
| 1.4.1 Uso del color | Los estados de las clases ("Completa", "Reservada", "Nuevo", "No cancelable") también se indican con texto |
| 1.4.3 Contraste (mínimo) | Todos los pares de colores de texto superan 4.5:1. El menor es el texto secundario sobre el fondo, con 4.68:1. Medidos con la fórmula de WCAG |
| 1.4.10 Reajuste del contenido | Diseño adaptable. Las tablas anchas se desplazan dentro de su propio contenedor, que puede recibir el foco con el teclado |
| 2.1.1 Teclado | Todo funciona con teclado: son enlaces, botones y formularios nativos |
| 2.3.3 Animaciones | Se respeta `prefers-reduced-motion` |
| 2.4.1 Evitar bloques | Enlace "Saltar al contenido" al principio de cada página |
| 2.4.2 Título de página | Cada página tiene su propio `<title>` |
| 2.4.3 Orden del foco | Después de enviar un formulario, el foco va al primer campo con error o al mensaje de resultado |
| 2.4.4 Propósito de los enlaces | Los botones de cada fila ("Reservar", "Cancelar", "Editar", "Eliminar") llevan texto oculto con el contexto. Ejemplo: "Reservar Muay Thai, jueves 20/11 a las 18:00" |
| 2.4.7 Foco visible | Contorno de 3 px en todos los elementos enfocables, con un color más claro sobre fondos oscuros |
| 3.1.1 Idioma de la página | `<html lang="es">` |
| 3.3.1 y 3.3.3 Errores | Los mensajes explican cómo corregir el error. Cada campo con error lleva `aria-invalid="true"` y `aria-describedby` apuntando a su mensaje |
| 3.3.2 Etiquetas o instrucciones | Etiqueta visible en cada campo, ayuda para la contraseña y "(opcional)" en el teléfono |
| 4.1.2 Nombre, función y valor | Elementos HTML nativos. `aria-current="page"` en el menú. El contador de mensajes sin leer tiene texto para lectores de pantalla |
| 4.1.3 Mensajes de estado | Los resultados usan `role="status"` o `role="alert"`, y el filtro de clases anuncia cuántas quedan visibles |

## 8. Recomendaciones que quedan pendientes

No son fallas para un proyecto académico que corre en local, pero conviene conocerlas:

1. **Producción.** Usar `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` y HTTPS. El HSTS ya se envía automáticamente cuando la petición llega por HTTPS. No ejecutar el seeder, porque crea usuarios con la contraseña `password`.
2. **Abrir un mensaje lo marca como leído.** Es un cambio de estado hecho con un GET. El riesgo es bajo porque solo el administrador puede hacerlo, pero lo correcto sería un botón "Marcar como leído" que envíe un POST.
3. **Contraseñas filtradas.** Se podría agregar `Password::uncompromised()` para rechazar contraseñas que aparecen en filtraciones públicas. Requiere conexión a internet.
4. **Enlaces dentro de tablas.** Se distinguen por el color rojo y la negrita, sin subrayado. Como están solos en su celda, cumplen WCAG. Si alguna vez aparecen dentro de un párrafo, conviene subrayarlos.

## 9. Pruebas

```bash
cd backend
./vendor/bin/sail artisan test
```

Hay 55 pruebas en `tests/Feature/`:

| Archivo | Qué cubre |
|---|---|
| `AuthTest` | Ingreso, credenciales incorrectas y salida |
| `BookingTest` | Cupo, duplicados, clase ya iniciada, cancelación y reservas ajenas |
| `UserCrudTest` | CRUD de usuarios, validaciones y acceso solo para administradores |
| `ContactTest` / `ContactMessageAdminTest` | Formulario de contacto y bandeja de mensajes |
| `LandingTest` | Página pública, incluidas las fotos de las disciplinas |
| `SecurityAndAccessibilityTest` | Cabeceras (incluido HSTS), codificación del `mailto:`, reglas de contraseña y los puntos de accesibilidad de la sección 7 |
