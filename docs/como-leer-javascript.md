# Cómo leer el JavaScript de TatamiHub

Esta guía acompaña los comentarios dentro de **todos los archivos `.js` del proyecto**. El código es JavaScript con módulos nativos: el navegador carga `src/main.js` desde `index.html`, y Node ejecuta las pruebas de `tests/`. Los datos y permisos son de demostración; no hay servidor ni base de datos.

## Orden recomendado de lectura

1. `src/services/mockData.js`: mirá qué forma tienen alumnos, clases, reservas y asistencias.
2. `src/services/storage.js`: mirá cómo se lee y guarda ese estado en el navegador.
3. `src/utils/date.js`: entendé fechas, plazo de cancelación y cruce de horarios.
4. `src/services/api.js`: seguí las operaciones y validaciones. Empezá por `snapshot()`, `bookClass()` y `cancelBooking()`.
5. `src/components/ui.js`: identificá los fragmentos visuales compartidos.
6. `src/pages/public.js`, `student.js`, `instructor.js` y `admin.js`: cada función arma el HTML de una pantalla; no guarda datos.
7. `src/main.js`: une rutas, pantallas, eventos y operaciones.
8. `tests/business-rules.test.js`: mirá cómo se demuestra que las reglas funcionan o rechazan casos inválidos.

## El estado y sus relaciones

`createSeed()` devuelve un objeto con `currentUser` y seis listas: `students`, `instructors`, `disciplines`, `sessions`, `bookings` y `attendance`. Los objetos se vinculan con identificadores, por ejemplo:

```text
disciplines.d1 ← sessions.c9 → instructors.i1
                       ↑
                bookings.b13 → students.s1
                       ↑
                  attendance.a1
```

Una `session` es una clase en una fecha y horario concretos. Una `booking` une esa clase con un alumno. Un registro de `attendance` apunta a la reserva. Las reservas canceladas no se borran: se conservan para el historial y dejan de contar para los cupos.

El estado guardado no incluye `available` ni `enrolled`. `api.snapshot()` los calcula cada vez a partir de la capacidad y de las reservas `confirmada`. También presenta como `finalizada` una clase cuyo horario ya terminó.

## Seguir una reserva de principio a fin

1. `studentClasses(state, ui)` en `pages/student.js` dibuja el botón `data-action="book"` con el ID de la clase.
2. El listener de clics de `main.js` reconoce esa acción, obtiene el ID de `target.dataset` y abre un diálogo de confirmación.
3. Al confirmar, `perform()` llama a `api.bookClass(id)`.
4. `bookClass()` lee el estado, verifica rol y actividad del alumno, horario, duplicados, cupo y superposiciones. Si falla, `fail()` lanza un `Error` y `perform()` muestra el mensaje.
5. Si pasa las reglas, agrega una reserva confirmada, llama a `save()`, y `storage.js` la guarda.
6. `main.js` renderiza otra vez. Las pantallas reciben un `snapshot()` nuevo con el cupo actualizado.

Este recorrido también explica otras acciones: los formularios y botones se definen en `pages/`, `main.js` recibe el evento y `api.js` decide si la operación es válida.

## Expresiones de JavaScript que aparecen mucho

| Expresión | Significado en este proyecto |
| --- | --- |
| `import` / `export` | Permiten separar funciones entre archivos. `main.js` importa pantallas y operaciones. |
| `` `Hola, ${nombre}` `` | Template literal: arma texto o HTML insertando un valor. Los textos variables para HTML pasan por `esc()`. |
| `array.map(fn)` | Transforma objetos en tarjetas o filas HTML. |
| `array.filter(fn)` | Selecciona clases o reservas que cumplen una condición. |
| `array.find(fn)` | Busca un objeto por ID; devuelve `undefined` si no aparece. |
| `array.some(fn)` | Responde si existe al menos un conflicto o duplicado. |
| `array.reduce(fn, 0)` | Suma capacidades o inscriptos para un indicador. |
| `?.` | Accede a una propiedad solo si el valor existe. |
| `??` | Usa un valor alternativo cuando el original es `null` o `undefined`. |
| `{ ...state }` / `[...sessions]` | Crea una copia superficial; en las pantallas se usa para ordenar sin alterar la lista original. |
| `data-action` / `dataset` | Enlazan un botón generado en HTML con el listener de clics de `main.js`. |
| `FormData(form)` | Lee los campos de un formulario; `api.js` valida los valores recibidos. |

## Qué hace cada capa y qué no hace

- **Páginas y componentes:** presentan información y generan botones y formularios. Pueden deshabilitar una acción en pantalla para orientar al usuario, pero eso no reemplaza la validación del servicio.
- **`main.js`:** decide qué mostrar y cómo responder a eventos. `perform()` muestra los errores que arroja el servicio.
- **`api.js`:** decide si una operación de la demo se permite y cómo modifica el estado.
- **`storage.js`:** conoce `localStorage`, pero no decide reglas de negocio.
- **`mockData.js`:** crea el punto de partida ficticio, con fechas relativas al día de reinicio.
- **`date.js`:** concentra cálculos de horario para que la misma regla se use en varias operaciones.

En una versión con Laravel, los permisos y las validaciones definitivas deberán vivir en el servidor. Los botones y el `localStorage` pueden alterarse desde el navegador, y esta demo no resuelve reservas simultáneas de distintos dispositivos.

## Cómo leer una prueba

En `tests/business-rules.test.js`, `beforeEach()` restablece los datos antes de cada caso. `api.selectDemo()` elige el rol. `assert.throws()` significa «esta acción debe fallar con este mensaje», y `assert.equal()` comprueba un resultado exacto. Así se prueban tanto acciones válidas como rechazos.

Para ejecutarlas se necesita Node 18 o superior: `npm test`. En este entorno el `node` predeterminado sigue siendo v12; el Node v24 incluido en la aplicación sí las ejecuta con `/usr/lib/chatgpt/resources/cua_node/bin/node --test`.
