# Integración futura con Laravel y PostgreSQL

TatamiHub es actualmente un frontend de demostración. No hay servidor, autenticación real ni base de datos. `localStorage` conserva datos de prueba en un navegador y no sirve como persistencia productiva. Las reglas implementadas en JavaScript ayudan a demostrar los flujos, pero **la autorización, integridad y concurrencia definitivas deben implementarse en Laravel y PostgreSQL**.

## Organización actual

- `index.html`: punto de entrada.
- `src/styles/`: variables de diseño, estilos globales, componentes y páginas.
- `src/assets/`: identidad e ilustración SVG originales.
- `src/components/ui.js`: componentes HTML reutilizables (navegación, tarjetas, badges, campos, tablas y estado vacío).
- `src/pages/`: presentación por contexto público, alumno, instructor y administrador.
- `src/main.js`: rutas con hash, eventos, filtros, modales y feedback.
- `src/services/mockData.js`: datos semilla con fechas relativas.
- `src/services/storage.js`: persistencia local de demostración.
- `src/services/api.js`: interfaz de operaciones, reglas simuladas y cálculo de cupos.
- `src/utils/date.js`: fechas, solapamientos y formatos.

Las páginas y componentes son funciones que generan HTML semántico a partir de datos. La lógica de negocio está en el servicio, no en las vistas. Esto permite convertir los fragmentos de `src/pages/` a vistas Blade: landing, ingreso, registro, recuperación y las vistas de los tres paneles. Los componentes de `src/components/ui.js` pueden migrarse a componentes Blade, incluidos navbar, sidebar, tarjetas, badges, campos, confirmaciones, tablas y alertas.

## Datos necesarios por pantalla

| Pantalla | Datos |
| --- | --- |
| Landing | Academia, disciplinas activas, próximas sesiones, instructores activos y cupos calculados |
| Ingreso / registro | Usuario demo; luego, identidad y rol de la sesión Laravel |
| Alumno, inicio | Perfil, reservas próximas, historial y clases con cupos |
| Alumno, explorar | Sesiones, disciplina, instructor, reservas confirmadas y capacidad |
| Alumno, reservas | Reservas propias, estado de sesión y ventana de cancelación |
| Instructor, inicio / clases | Sesiones asignadas y cantidad de reservas confirmadas |
| Instructor, asistencia / historial | Reservas confirmadas, alumnos y registros de asistencia |
| Admin, resumen | Alumnos activos, sesiones próximas, reservas confirmadas y ocupación |
| Admin, disciplinas / instructores / alumnos | Listas, estados y datos básicos |
| Admin, clases | Sesiones, disciplinas e instructores activos, capacidad y reservas |
| Admin, reservas | Reservas, alumnos, sesiones y filtros |

## Operaciones HTTP sugeridas

Al reemplazar el servicio local, implementar un adaptador que utilice `fetch` con JSON, `AbortController`, token CSRF y tratamiento uniforme de errores. Mantener la interfaz de las páginas y sustituir las funciones de `src/services/api.js`.

| Operación actual | Endpoint Laravel sugerido |
| --- | --- |
| `snapshot` / listas | `GET /api/me`, `GET /api/disciplines`, `GET /api/class-sessions` y recursos específicos |
| `bookClass` | `POST /api/class-sessions/{id}/bookings` |
| `cancelBooking` | `DELETE /api/bookings/{id}` o `PATCH` de estado |
| `saveAttendance` | `PUT /api/class-sessions/{id}/attendance` |
| `saveClass` / `cancelClass` | `POST/PATCH /api/class-sessions`, `POST /api/class-sessions/{id}/cancel` |
| `saveDiscipline` / `toggleDiscipline` | `POST/PATCH /api/disciplines` |
| `saveInstructor` / `toggleInstructor` | `POST/PATCH /api/instructors` |
| `toggleStudent` | `PATCH /api/students/{id}` |

Estos son contratos propuestos, no endpoints implementados. La vista puede convertirse en Blade y consumir datos renderizados por controladores o mantener módulos JS que llamen a `fetch`. En ambos casos, evitar que las vistas calculen autorización o disponibilidad definitiva.

## Entidades y persistencia

- **users**: `id`, nombre, correo único, hash de contraseña, rol único (`student`, `instructor`, `admin`), `active`, timestamps. Datos de presentación de instructores pueden vivir en una tabla de perfil.
- **disciplines**: `id`, nombre, nombre corto, descripción, estado.
- **class_sessions**: `id`, `discipline_id`, `instructor_id`, fecha, inicio, fin, capacidad, estado y timestamps.
- **bookings**: `id`, `class_session_id`, `student_id`, estado, fecha de cancelación y motivo.
- **attendance**: `id`, `booking_id` único, estado y fecha de registro.

Usar claves foráneas, índices para fecha/instructor/clase/alumno y restricciones de dominio. Las clases canceladas y reservas canceladas deben conservarse para historial. Para impedir dos reservas confirmadas por alumno y clase, evaluar un índice único parcial en PostgreSQL sobre `(class_session_id, student_id)` con `status = 'confirmed'`. El modelo de permisos no debe depender del rol enviado por el navegador.

## Validaciones y autorización

Implementar políticas o gates para que solo administradores modifiquen catálogo y clases; instructores accedan solo a clases asignadas y registren asistencia desde el inicio; alumnos activos creen y cancelen solo sus reservas. Revalidar en servidor las reglas RN-01 a RN-14: cupos, duplicados, horarios superpuestos, fechas y estados, plazo de cancelación, recursos activos y relación reserva/asistencia. Normalizar zona horaria de la academia (por ejemplo `America/Argentina/Buenos_Aires`) en el servidor y almacenar instantes de forma consistente.

La autenticación debe usar las capacidades de Laravel (sesiones, hash de contraseñas, CSRF, recuperación real y limitación de intentos). El selector demo se retira antes de producción. Nunca confiar en `localStorage` como fuente de identidad o permisos.

## Reservas simultáneas

Dos alumnos pueden leer el último cupo al mismo tiempo. La comprobación en JavaScript no impide que ambos lo reserven. En Laravel, crear y cancelar reservas dentro de transacciones. Bloquear la fila de `class_sessions` con `SELECT ... FOR UPDATE` o una estrategia equivalente, contar reservas confirmadas dentro de la transacción, validar cupo y luego insertar. Combinarlo con restricciones únicas de PostgreSQL para evitar duplicados incluso ante carreras. Tratar excepciones de integridad y responder con errores de negocio claros (`409 Conflict`, `422 Unprocessable Entity`). Las operaciones de cancelación de clase y sus reservas también deben ser atómicas.

## Secuencia de migración recomendada

1. Crear migraciones, modelos Eloquent, factories y seeders.
2. Definir autenticación, roles, políticas y pruebas de autorización.
3. Implementar endpoints con Resources y Form Requests; probar reglas y concurrencia.
4. Crear un adaptador `fetch` con la misma interfaz de `api.js`.
5. Migrar vistas a Blade por pantalla o conservar módulos JS donde aporten interactividad.
6. Reemplazar datos semilla locales y retirar `storage.js` del flujo productivo.
