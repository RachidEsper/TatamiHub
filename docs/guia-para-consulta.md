# Guía para explicar TatamiHub

Para organizar el trabajo previo y las preguntas de la reunión, seguí el [plan para la consulta del 15 de octubre](plan-consulta-2026-10-15.md).
Para estudiar los módulos y las expresiones del código, seguí [cómo leer el JavaScript](como-leer-javascript.md).

## Dónde está parado el proyecto

TatamiHub es **un prototipo funcional de frontend** para la academia ficticia Academia Norte. Permite recorrer la página pública y probar los perfiles de alumno, instructor y administrador. Las operaciones de reserva, asistencia y gestión tienen validaciones reales dentro de la demostración, pero se ejecutan en el navegador: **todavía no hay Laravel, PostgreSQL, API HTTP ni autenticación real**.

Los datos iniciales son ficticios. `localStorage` conserva los cambios en el mismo navegador y **Restablecer demo** vuelve a crear los datos iniciales. La guía de la siguiente etapa está en [laravel-integration.md](laravel-integration.md).

### Resumen oral de 30 segundos

> Implementé una demo navegable de TatamiHub con JavaScript, HTML y CSS. Hay una página pública y tres paneles: alumno, instructor y administrador. Separé las pantallas de las reglas de negocio: al reservar, el servicio comprueba cupos, duplicados y cruces de horarios antes de guardar. Los datos son ficticios y se conservan en el navegador. La próxima etapa es llevar esas reglas y la autenticación a Laravel y PostgreSQL para que funcionen con usuarios reales y reservas simultáneas.

## Mapa del código

| Archivo | Responsabilidad | Cómo explicarlo |
| --- | --- | --- |
| `index.html` | Carga las cuatro hojas de estilo, el módulo principal y los contenedores de pantalla, avisos y modales. | Es el único HTML de entrada. |
| `src/main.js` | Lee la ruta `#/...`, elige la pantalla, escucha clics y formularios, muestra modales y errores. | Coordina la interfaz. |
| `src/pages/public.js` | Página de inicio e ingreso, registro y recuperación de demostración. | Genera HTML público a partir de datos. |
| `src/pages/student.js` | Inicio, exploración, reservas y perfil del alumno. | Muestra lo que corresponde al alumno actual. |
| `src/pages/instructor.js` | Clases asignadas, detalle, asistencia e historial. | Filtra por instructor asignado. |
| `src/pages/admin.js` | Resumen, listados y formularios de gestión. | Presenta y recoge datos para las operaciones administrativas. |
| `src/components/ui.js` | Cabecera de los paneles, tarjetas, campos, indicadores y funciones de escape HTML. | Evita repetir fragmentos visuales. |
| `src/services/api.js` | Operaciones y reglas de negocio de la demo. | Valida antes de guardar; es el punto a sustituir por un servicio HTTP. |
| `src/services/storage.js` | Lectura, escritura y reinicio del estado. | Usa `localStorage` y, si falla, memoria temporal. |
| `src/services/mockData.js` | Academia, alumnos, instructores, disciplinas, clases y reservas ficticias. | Genera fechas relativas para que la demo siga teniendo clases futuras. |
| `src/utils/date.js` | Fechas, formatos, duración, plazo de cancelación y cruce de horarios. | Centraliza cálculos compartidos. |
| `src/styles/` | Variables visuales, reglas generales, componentes y reglas de cada página. | `pages.css` contiene los diseños de landing, autenticación y paneles, además de los cortes para pantallas pequeñas. |
| `tests/business-rules.test.js` | Pruebas de las validaciones principales. | Comprueba resultados y rechazos del servicio, sin navegador. |

## Cómo circula una acción

```text
index.html → src/main.js → pantalla de src/pages/
                         ↓
                   src/services/api.js
                         ↓
                  src/services/storage.js
                         ↓
                    localStorage
```

Ejemplo de una reserva:

1. `studentClasses()` genera una tarjeta con un botón `data-action="book"` y el identificador de la clase.
2. El listener de clics de `main.js` detecta esa acción y abre una confirmación.
3. Al confirmar, `api.bookClass(id)` lee el estado, valida alumno activo, clase futura, duplicados, cupos y horarios superpuestos.
4. Si todo es válido, agrega una reserva confirmada y `storage.js` guarda el estado.
5. `main.js` vuelve a renderizar. `snapshot()` recalcula `enrolled` y `available`, por eso el cupo cambia en las pantallas.

Las páginas **no escriben directamente en `localStorage`**. Los botones deshabilitados ayudan a la experiencia, pero las validaciones decisivas de esta demo se vuelven a hacer en `api.js`.

## Datos y estados que conviene conocer

- `disciplines`: disciplinas activas o inactivas.
- `instructors` y `students`: personas con un identificador y estado activo.
- `sessions`: una clase concreta, con disciplina, instructor, fecha, inicio, fin, capacidad y estado guardado. Una clase pasada se muestra como `finalizada` mediante `snapshot()`; no se reescribe el dato almacenado.
- `bookings`: reservas `confirmada` o `cancelada`. Una cancelación conserva el registro para el historial; solo las confirmadas consumen cupo.
- `attendance`: estado `pendiente`, `presente` o `ausente` asociado a una reserva confirmada.
- `currentUser`: perfil elegido en la demo (`student`, `instructor` o `admin`). Es solo una simulación de sesión.

`snapshot()` prepara una copia de lectura con el estado visible de cada clase y los campos calculados `enrolled` y `available`. Por ejemplo, una clase con capacidad 8 y 3 reservas confirmadas tiene 5 cupos disponibles.

## Reglas implementadas

| Operación | Validaciones principales |
| --- | --- |
| Reservar | Alumno activo; clase que no comenzó ni está cancelada; sin reserva confirmada duplicada; cupo disponible; sin otra reserva en horario superpuesto. |
| Cancelar reserva | La reserva pertenece al alumno, está confirmada y faltan al menos dos horas para el inicio. Se libera el cupo y se conserva el historial. |
| Guardar asistencia | El instructor está asignado, la clase comenzó y cada registro corresponde a una reserva confirmada de esa clase. |
| Crear o editar clase | Solo administrador; disciplina e instructor activos; fecha futura, horario y capacidad válidos; sin choque de horario del instructor. Una edición tampoco puede bajar la capacidad por debajo de las reservas ni generar conflictos a alumnos inscriptos. |
| Cancelar clase | Solo administrador y clase vigente; cambia a cancelada y cancela sus reservas confirmadas sin borrarlas. |
| Gestionar catálogo | Solo administrador; se validan campos y correos, y se puede activar o desactivar disciplinas, instructores y alumnos. |

El cruce de horarios se calcula en `date.js` con intervalos semiabiertos: hay conflicto si `a.start < b.end` **y** `b.start < a.end` el mismo día. Dos clases consecutivas, donde una termina justo cuando comienza la otra, no se superponen. Las horas se interpretan en la zona local del navegador; la futura integración deberá fijar la zona de la academia en el servidor.

## Recorrido corto para mostrarle al profesor

1. Ejecutá `python3 -m http.server 5173` y abrí `http://localhost:5173`. Usá **Restablecer demo** si los datos del navegador ya fueron modificados.
2. Mostrá la landing, el filtro de disciplinas y las clases con cupos. Explicá que las rutas `#/...` permiten navegar sin un servidor de páginas.
3. Entrá como alumno demo. En **Explorar clases**, reservá la clase BJJ `c1` (dos días después de inicializar la demo). Mostrá el cupo actualizado y la reserva en **Mis reservas**. Cancelala y mostrá que vuelve el cupo y queda en historial.
4. Como instructor demo, abrí la clase BJJ `c9` (dos días antes de inicializar la demo), registrá asistencia y mostrá el historial.
5. Como administrador demo, creá una clase futura con un instructor libre. Mostrá el rechazo al intentar asignarle un horario ya ocupado y la gestión de disciplinas, instructores, alumnos y reservas.
6. Corré `npm test` para enseñar los casos automatizados de duplicados, cupos, horarios, cancelación, asistencia y permisos simulados.

Las fechas exactas dependen del día en que se restablecen los datos. Los identificadores `c1` y `c9` son datos semilla útiles para ubicar los ejemplos en el código; no hace falta mencionarlos durante la demostración visual.

## Preguntas probables

**¿Por qué no hay framework de frontend?** El alcance actual se resolvió con módulos nativos de JavaScript y una sola página HTML. Así se puede mostrar el flujo completo sin dependencias de interfaz. La separación en páginas, componentes y servicio facilita una migración posterior.

**¿La ruta o el botón protegen una operación?** No. La ruta restringe qué pantalla se muestra y el servicio vuelve a verificar el rol y las condiciones antes de guardar. En producción esas verificaciones deben ocurrir también en el servidor; un usuario puede modificar JavaScript y `localStorage` desde su navegador.

**¿Qué pasa si dos personas reservan el último cupo a la vez?** Esta demo no sincroniza navegadores. Laravel y PostgreSQL deberán verificar el cupo dentro de una transacción y aplicar restricciones de base de datos.

**¿El ingreso, el registro y la recuperación son reales?** El ingreso selecciona uno de tres perfiles de prueba. El registro agrega un alumno local sin contraseña. Recuperación y contacto solo muestran mensajes; no envían correos.

**¿Qué sigue?** Implementar modelos y migraciones, autenticación, autorización por rol, endpoints, pruebas de concurrencia y un adaptador HTTP que sustituya el servicio local. Ver [laravel-integration.md](laravel-integration.md) para el plan técnico.
