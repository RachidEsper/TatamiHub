# TatamiHub

Aplicación web para **Academia Norte**, una academia de artes marciales ficticia. Proyecto académico de Entornos Web.

Permite:

1. **Gestionar usuarios** (alta, consulta, edición y baja), solo para administradores.
2. **Consultar los horarios** de las clases precargadas, con los cupos disponibles.
3. **Reservar y cancelar** clases.
4. **Validar los cupos e impedir reservas duplicadas**, también ante reservas simultáneas.

Además tiene una página de inicio pública con las próximas clases y un formulario de contacto. Los mensajes del formulario los lee el administrador desde la sección **Mensajes**.

## Tecnologías

- **PHP 8.5 con Laravel 13**, con vistas **Blade**.
- **HTML, CSS y JavaScript** sencillos, sin frameworks de interfaz ni build.
- **PostgreSQL 18**.
- **Docker** mediante **Laravel Sail**: un contenedor para la aplicación y otro para la base de datos.

## Estructura del repositorio

```text
backend/                 Aplicación Laravel (lo que se entrega y se ejecuta)
  app/Http/Controllers/  Lógica de cada pantalla (usuarios, clases, reservas, contacto)
  app/Http/Middleware/   Cabeceras de seguridad
  app/Http/Requests/     Validación de usuarios
  app/Models/            User, ClassSession, Booking, ContactMessage
  database/migrations/   Tablas de PostgreSQL
  database/seeders/      Usuarios y horarios de demostración
  resources/views/       Vistas Blade
  public/css, public/js  Estilos y JavaScript
  tests/Feature/         Pruebas automatizadas
  compose.yaml           Contenedores de Docker (Sail)
src/, index.html         Demo original del frontend (ver "Demo del frontend original")
docs/                    Guías de estudio de la demo del frontend
```

## Cómo levantar el proyecto

Solo se necesitan **Docker** (con Docker Compose) y **Git**. No hace falta instalar PHP, Composer ni PostgreSQL en la máquina.

```bash
git clone git@github.com:RachidEsper/TatamiHub.git
cd TatamiHub/backend

# 1. Configuración local
cp .env.example .env

# 2. Dependencias de PHP (usa un contenedor temporal con Composer)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs

# 3. Levantar los contenedores (la primera vez construye la imagen y tarda unos minutos)
./vendor/bin/sail up -d

# 4. Clave de la aplicación, tablas y datos de demostración
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

Abrir **http://localhost:8080**.

Si el paso 4 falla con un error de conexión, PostgreSQL todavía está arrancando: esperá unos segundos y repetilo. Si los puertos 8080 o 55432 están ocupados, cambiá `APP_PORT` o `FORWARD_DB_PORT` en `.env` y volvé a ejecutar `./vendor/bin/sail up -d`.

### Uso diario

```bash
cd TatamiHub/backend
./vendor/bin/sail up -d      # encender
./vendor/bin/sail stop       # apagar (los datos se conservan)
./vendor/bin/sail ps         # ver el estado de los contenedores
./vendor/bin/sail psql       # consola de PostgreSQL
```

Para no escribir `./vendor/bin/sail` cada vez: `alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'`.

## Usuarios de demostración

Los crea el seeder. Todos usan la contraseña **`password`**.

| Rol | Correo | Puede |
|---|---|---|
| Administrador | `admin@tatamihub.test` | Todo lo del alumno, más gestionar usuarios y leer los mensajes de contacto |
| Alumna | `lucia.fernandez@example.com` | Consultar horarios, reservar y cancelar |
| Alumnos | `mateo.torres@example.com`, `valentina.silva@example.com`, `tomas.gomez@example.com` | Igual que la alumna. Ocupan los 3 cupos de una clase de Boxeo para mostrar el caso de clase completa |

Las fechas de las clases se calculan desde el día en que se ejecuta el seeder. Si ya hay clases cargadas, el seeder no agrega más. Los datos son ficticios.

## Recorrido sugerido

1. En la **página de inicio**, ver las próximas clases y enviar un mensaje desde **Contacto**.
2. **Ingresar como Lucía.** En **Clases**:
   - Reservar una clase: los cupos bajan.
   - Intentar reservar la misma clase otra vez: aparece "Reservada".
   - Ver la clase de Boxeo **Completa**.
3. En **Mis reservas**, cancelar: el cupo vuelve a estar libre.
4. **Salir e ingresar como administrador.**
   - En **Usuarios**: crear, editar y eliminar. Probar un correo repetido o una contraseña sin números para ver las validaciones.
   - En **Mensajes**: leer el mensaje enviado en el paso 1.

## Reglas de negocio

| Regla | Dónde está |
|---|---|
| No se puede reservar una clase que ya comenzó | `BookingController@store` |
| No se puede reservar dos veces la misma clase | `BookingController@store` y el índice único `bookings(user_id, class_session_id)` |
| No se puede superar el cupo, aun con reservas simultáneas | `BookingController@store`: transacción con `lockForUpdate()` sobre la clase |
| Solo se cancela hasta 2 horas antes del inicio; al cancelar se libera el cupo | `ClassSession::canBeCancelled()` y `BookingController@destroy` |
| Cada alumno solo cancela sus propias reservas | `BookingController@destroy` |
| Solo el administrador gestiona usuarios y mensajes | Gate `admin` en `AppServiceProvider` y rutas con `can:admin` |
| Un administrador no puede eliminarse ni quitarse el rol de administrador | `UserController` |

## Seguridad y accesibilidad

- **Seguridad:**
  - Protección CSRF en todos los formularios y salida escapada en Blade (sin `{!! !!}`).
  - Validación en el servidor y contraseñas con hash.
  - La sesión se regenera al ingresar.
  - Límite de 5 intentos por minuto en el login y en el formulario de contacto.
  - Cabeceras de seguridad (CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` y HSTS bajo HTTPS) en `app/Http/Middleware/SecurityHeaders.php`.
- **Accesibilidad (WCAG 2.1 AA):**
  - Enlace "Saltar al contenido" y foco visible.
  - Contraste suficiente.
  - Errores de formulario asociados a cada campo.
  - Textos para lectores de pantalla en las acciones de cada fila.
  - Páginas de error en español.
  - Se respeta la preferencia del sistema de reducir animaciones.

La documentación técnica completa (rutas, base de datos, cada archivo del código y la auditoría de seguridad y accesibilidad criterio por criterio) está en [docs/backend.md](docs/backend.md).

### Si se publica en un servidor

La configuración de `.env.example` es para desarrollo local. En producción:

```dotenv
APP_ENV=production
APP_DEBUG=false              # no mostrar detalles internos ante un error
APP_URL=https://tu-dominio
SESSION_SECURE_COOKIE=true   # requiere HTTPS
```

Además, usar una contraseña propia para la base de datos y **no ejecutar el seeder**, porque crea usuarios con la contraseña `password`.

## Pruebas automatizadas

```bash
cd backend
./vendor/bin/sail artisan test
```

Hay 55 pruebas que cubren login, CRUD de usuarios, reservas (cupo, duplicados, cancelación), contacto, mensajes, cabeceras de seguridad y accesibilidad. Usan una base de datos separada (`testing`), así que no modifican los datos de desarrollo.

## Demo del frontend original

`index.html` y `src/` son la primera versión de la interfaz: una demo estática que guarda los datos en el navegador (`localStorage`). **No está conectada a Laravel** y se conserva como referencia. La aplicación entregada reutiliza sus estilos, ilustraciones y la estructura de la página de inicio.

Para verla, desde la raíz del repositorio:

```bash
python3 -m http.server 5500
```

Y abrir `http://localhost:5500`. No se usa el puerto 5173 porque lo ocupa el contenedor de Laravel. Sus pruebas se ejecutan con `npm test` (Node.js 18 o superior). Las guías de `docs/` explican el código de esta demo.
