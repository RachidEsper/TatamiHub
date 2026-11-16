# Plan para la consulta del 15 de octubre de 2026

## Objetivo

Llegar con una demostración breve que funcione, poder explicar cómo circulan los datos y salir de la consulta con **una decisión sobre el alcance de la siguiente etapa**. El estado actual es un frontend de demostración; Laravel, PostgreSQL y la autenticación real todavía no están implementados.

## Antes de la consulta: avanzar en este orden

### 1. Preparar la demo (15 minutos)

- [ ] Desde la raíz del proyecto, ejecutar `python3 -m http.server 5173` y abrir `http://localhost:5173`.
- [ ] Entrar a cualquier panel y usar **Restablecer demo** para partir de datos conocidos.
- [ ] Verificar que se ven la landing, el ingreso y los tres perfiles.
- [ ] Mantener el servidor abierto durante el ensayo y llevar el proyecto disponible localmente; la demo no necesita internet.

**Resultado esperado:** la aplicación abre y podés cambiar de perfil sin improvisar durante la reunión.

### 2. Ensayar tres acciones de negocio (25 minutos)

- [ ] **Alumno:** reservar una clase BJJ con cupos, mostrar que baja la disponibilidad, cancelar y mostrar que vuelve el cupo y queda el historial.
- [ ] **Instructor:** abrir una clase ya iniciada, guardar la asistencia de alumnos con reservas confirmadas y mostrar el historial.
- [ ] **Administrador:** crear una clase futura con instructor libre y probar que se rechaza una clase que se superpone con otra del mismo instructor.

Los pasos de pantalla están en la [guía para explicar TatamiHub](guia-para-consulta.md#recorrido-corto-para-mostrarle-al-profesor). Si las fechas de los datos de prueba quedaron viejas, usar **Restablecer demo** antes de empezar.

**Resultado esperado:** una demostración de unos 5 minutos con un caso exitoso y una validación rechazada.

### 3. Practicar la explicación técnica (20 minutos)

- [ ] Decir el [resumen oral de 30 segundos](guia-para-consulta.md#resumen-oral-de-30-segundos) con tus palabras.
- [ ] Abrir `src/main.js` y explicar: la ruta con `#` decide qué pantalla se muestra; los listeners reciben clics y formularios; después de cada cambio se vuelve a renderizar.
- [ ] Abrir `src/services/api.js` y seguir `bookClass()`: alumno activo → clase vigente → sin duplicado → cupo → sin superposición → guardar reserva.
- [ ] Abrir `src/services/storage.js` y explicar que la demo guarda en `localStorage`, mientras `src/services/mockData.js` crea datos ficticios.
- [ ] Abrir `src/utils/date.js` y explicar por qué dos clases con horarios cruzados no se pueden reservar a la vez.

**Resultado esperado:** poder responder «¿dónde está esta regla?» señalando un archivo y una función concretos.

### 4. Verificar pruebas y anotar el límite del entorno (10 minutos)

- [ ] Ejecutar `node --version`. Con Node 18 o superior, correr `npm test`.
- [ ] En este entorno, el comando `node` predeterminado apunta a v12.22.9. Si sigue así, ejecutar `/usr/lib/chatgpt/resources/cua_node/bin/node --test` desde la raíz: esa versión v24.21.0 ejecutó las pruebas correctamente.
- [ ] Anotar el resultado y no presentar el problema de la instalación local como una falla de la lógica de negocio.

**Resultado esperado:** saber mostrar las pruebas o explicar con precisión por qué `npm test` no se ejecuta con el Node predeterminado.

### 5. Llevar una propuesta y preguntas (15 minutos)

Propuesta de siguiente etapa, en orden: **modelo de datos y migraciones → autenticación y permisos → operaciones de clases y reservas en Laravel → transacciones para cupos → conexión del frontend con la API**. Está desarrollada en [laravel-integration.md](laravel-integration.md).

Anotá las respuestas del profesor a estas preguntas:

1. ¿Para la próxima entrega se espera solo el frontend funcional o también un backend en Laravel con PostgreSQL?
2. ¿Conviene conservar las pantallas en JavaScript y conectar una API, o migrarlas a Blade?
3. ¿Qué reglas de negocio son obligatorias para la evaluación: cupos, cancelación con dos horas, cruces de horario, asistencia y roles?
4. ¿Qué evidencia quiere ver en la entrega: pruebas, diagrama de datos, capturas, video o despliegue?
5. ¿Hay requisitos de autenticación, accesibilidad o diseño que todavía no estén explicitados?

**Resultado esperado:** volver de la consulta con un alcance y un orden de trabajo acordados.

## Durante la consulta: guion breve

1. **Estado (30 segundos):** «Tenemos un frontend funcional con tres perfiles y datos ficticios guardados en el navegador».
2. **Demo (5 minutos):** reserva y cancelación del alumno, asistencia del instructor y una validación del administrador.
3. **Código (2 minutos):** mostrar `main.js`, `api.js` y `storage.js` siguiendo una reserva.
4. **Límite y siguiente etapa (1 minuto):** explicar que permisos y cupos deben validarse en Laravel y PostgreSQL para usuarios reales y reservas simultáneas.
5. **Preguntas:** acordar qué implementar primero para la próxima entrega.

## Después de la consulta

- [ ] Registrar en este documento las respuestas y el alcance acordado.
- [ ] Convertir ese alcance en tareas pequeñas con un criterio de terminado para cada una.
- [ ] Empezar la implementación por el modelo de datos y las pruebas de reglas del servidor si se confirma el backend.

### Notas de la consulta

- Alcance acordado:
- Próxima entrega y fecha:
- Reglas obligatorias:
- Tecnología y forma de integración:
- Evidencia solicitada:
- Primera tarea a implementar:
