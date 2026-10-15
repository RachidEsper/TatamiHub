# TatamiHub
Plataforma Web para administrar clases de artes marciales, reservas y asistencias.

## Frontend de demostración

TatamiHub es una interfaz para una academia de artes marciales ficticia, **Academia Norte**. Incluye landing pública, ingreso y registro demo, y paneles de alumno, instructor y administrador. Los datos son simulados y se guardan en el navegador para poder probar reservas, cupos, asistencia y gestión de clases.

Este repositorio contiene solo el frontend. La integración con PHP, Laravel y PostgreSQL está planificada, pero todavía no existe. No uses datos personales reales en la demostración.

## Tecnologías

- HTML5 semántico, CSS3 y JavaScript ES6+ con módulos nativos.
- `localStorage` para conservar el estado de la demostración en el navegador.
- Node.js únicamente para las pruebas unitarias y Python 3 como servidor estático de desarrollo. No hay dependencias npm ni framework de interfaz.

## Requisitos y ejecución

Se necesita un navegador moderno y **Python 3**. Desde la raíz del repositorio:

```bash
python3 -m http.server 5173
```

Abrí `http://localhost:5173`. No abras `index.html` con `file://`, porque los módulos JavaScript necesitan un servidor local. También podés usar `npm run dev` si tenés npm instalado; ejecuta el mismo servidor Python.

Para correr las pruebas de reglas de negocio se necesita **Node.js 18 o superior**:

```bash
npm test
```

No hace falta `npm install`: no hay paquetes externos.

## Cómo probar los perfiles

Desde **Iniciar sesión**, elegí:

| Perfil | Acciones disponibles |
| --- | --- |
| Alumno demo (Lucía Fernández) | Explorar clases, filtrar, reservar, cancelar y consultar historial |
| Instructor demo (Martín Ríos) | Ver clases asignadas y registrar asistencia en clases iniciadas |
| Administrador demo | Consultar indicadores y gestionar disciplinas, instructores, alumnos, clases y reservas |

El registro crea un alumno de prueba con nombre y correo, sin contraseña. **Recuperar acceso** muestra el formulario demo, pero no envía correo. Para cambiar de perfil, cerrá la sesión demo y elegí otro. La opción **Restablecer demo** está al pie del menú lateral.

### Flujos sugeridos

1. Como alumno, reservá una clase de BJJ con cupos, comprobá la reducción de disponibilidad en **Explorar clases** y revisá **Mis reservas**.
2. Cancelá una reserva futura dentro del plazo: su cupo se libera y la reserva permanece en el historial.
3. Como instructor, abrí la clase de BJJ finalizada, marcá presentes o ausentes y guardá.
4. Como administrador, creá una clase en una fecha futura con un instructor libre; luego ingresá como alumno y reservála.
5. Probá los rechazos: BJJ ya reservada, Boxeo completo, MMA que se superpone con otra reserva, clase finalizada y horario de instructor ocupado.

## Estructura

```text
index.html
package.json
src/
  assets/           Logo e ilustración SVG originales
  styles/           Variables, base, componentes y páginas
  components/ui.js  Componentes HTML reutilizables
  pages/            Landing, autenticación y paneles por rol
  services/         Datos semilla, almacenamiento y reglas de negocio
  utils/date.js     Fechas, duración y solapamientos
  main.js           Navegación e interacciones
tests/              Pruebas de reglas de negocio
docs/laravel-integration.md
```

La navegación usa rutas con hash (`#/student/classes`, por ejemplo), lo que permite servir la aplicación como archivos estáticos. Las páginas llaman a `src/services/api.js` y no acceden directamente a `localStorage`.

Para preparar una explicación del proyecto, seguí la [guía para la consulta](docs/guia-para-consulta.md): incluye el mapa de archivos, un recorrido de una reserva, las reglas implementadas y una demostración sugerida.

Para leer el código módulo por módulo, consultá [cómo leer el JavaScript](docs/como-leer-javascript.md). Los archivos `.js` también tienen comentarios junto a las funciones y reglas principales.

## Limitaciones de la simulación

- La autenticación y los roles son demostrativos, sin contraseñas ni seguridad de producción.
- `localStorage` es local a cada navegador; no sincroniza usuarios ni protege la integridad de los datos.
- El formulario de contacto no envía mensajes.
- Las fechas semilla se generan en relación con el día en que se inicializa la demo. Si la dejás guardada durante mucho tiempo, usá **Restablecer demo**.
- Las reglas de disponibilidad se verifican en el navegador para demostrar flujos. No protegen reservas simultáneas de varios dispositivos.

## Próxima etapa

Consultar [la guía de integración](docs/laravel-integration.md) para convertir vistas a Blade, sustituir el servicio simulado por llamadas `fetch`, implementar autenticación y políticas en Laravel, y persistir entidades en PostgreSQL con transacciones para las reservas.
