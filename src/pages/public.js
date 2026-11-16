/**
 * Pantallas sin sesión. Reciben datos listos para leer y producen HTML;
 * los clics y formularios resultantes se procesan en main.js.
 */
import { ACADEMY } from "../services/mockData.js";
import { brand, disciplineOf, esc, field, initials, instructorOf } from "../components/ui.js";
import { formatDate } from "../utils/date.js";

/** Landing: catálogo activo y hasta cinco clases próximas según los filtros ui. */
export function landing(state, ui) {
  // Los filtros no alteran datos: solo deciden qué clases se muestran.
  const next = state.sessions.filter((item) => item.status === "programada")
    .filter((item) => !ui.publicDiscipline || item.disciplineId === ui.publicDiscipline)
    .filter((item) => !ui.publicDate || item.date === ui.publicDate)
    .sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start)).slice(0, 5);
  const disciplines = state.disciplines.filter((item) => item.active);
  return `
    <header class="site-header" id="site-header"><div class="container">
      ${brand(true)}
      <button class="btn btn-ghost nav-toggle" data-action="nav-toggle" aria-label="Abrir navegación" aria-expanded="false">☰</button>
      <nav class="site-nav" aria-label="Navegación principal">
        <a href="#/" data-scroll="inicio">Inicio</a><a href="#/" data-scroll="disciplinas">Disciplinas</a>
        <a href="#/" data-scroll="horarios">Horarios</a><a href="#/" data-scroll="instructores">Instructores</a>
        <a href="#/" data-scroll="contacto">Contacto</a>
      </nav>
      <div class="site-actions"><a class="btn btn-ghost" href="#/login">Iniciar sesión</a><a class="btn btn-primary" href="#/register">Registrarse</a></div>
    </div></header>
    <main>
      <section class="hero" id="inicio"><div class="container hero-inner">
        <div><span class="eyebrow">ACADEMIA NORTE · IMPULSADA POR TATAMIHUB</span>
          <h1>Tu próximo nivel <em>empieza acá.</em></h1>
          <p>Entrená con instructores que te impulsan. Explorá disciplinas, encontrá tu horario y reservá tu lugar en segundos.</p>
          <div class="hero-actions"><button class="btn btn-primary" data-scroll="horarios">Explorar clases →</button><a class="btn btn-outline" href="#/register">Crear cuenta</a></div>
          <div class="hero-proof"><span class="avatar red">AN</span><span><strong>Una academia, muchas formas de crecer.</strong><br>Clases para todos los niveles.</span></div>
        </div>
        <div class="hero-art"><img src="./src/assets/hero.svg" alt="Ilustración original de dos atletas entrenando artes marciales" />
          <div class="hero-float"><span class="badge green">●</span><span><strong>Reservas simples</strong>Elegí tu clase y entrená</span></div>
        </div>
      </div></section>
      <div class="landing-strip"><div class="container"><span>Disciplina</span><span>Comunidad</span><span>Progreso</span><span>Constancia</span></div></div>
      <section class="section" id="disciplinas"><div class="container">
        <div class="section-head"><div><span class="eyebrow">ENCONTRÁ TU CAMINO</span><h2>Disciplinas para moverte</h2><p>Probá algo nuevo o profundizá lo que te apasiona.</p></div></div>
        <div class="grid grid-4">${disciplines.map((item) => `<article class="card discipline-card">
          <div class="discipline-visual ${esc(item.slug)}"><img src="./src/assets/${["bjj", "boxeo", "muaythai", "mma"].includes(item.slug) ? esc(item.slug) : "hero"}.svg" alt="Ilustración de demostración de ${esc(item.name)}" loading="lazy" /></div>
          <div class="card-body"><h3>${esc(item.name)}</h3><p>${esc(item.description)}</p>
            <button class="btn btn-outline btn-small" data-action="landing-discipline" data-id="${esc(item.id)}">Ver clases →</button></div>
        </article>`).join("")}</div>
      </div></section>
      <section class="section" id="horarios" style="background:#fff"><div class="container">
        <div class="section-head"><div><span class="eyebrow">PLANIFICÁ TU SEMANA</span><h2>Próximas clases</h2><p>Los cupos se actualizan con las reservas de la demostración.</p></div><a class="btn btn-outline" href="#/login">Reservar una clase</a></div>
        <div class="filter-bar">
          ${field("public-discipline", "Disciplina", ui.publicDiscipline, { choices: [{ value: "", label: "Todas las disciplinas" }, ...disciplines.map((item) => ({ value: item.id, label: item.name }))] })}
          ${field("public-date", "Fecha", ui.publicDate, { type: "date" })}
          <button class="btn btn-ghost" data-action="clear-public-filters">Limpiar filtros</button>
        </div>
        <div class="card">${next.length ? next.map((session) => `<div class="schedule-row">
          <div><strong>${esc(disciplineOf(state, session.disciplineId)?.name)}</strong><small>${esc(instructorOf(state, session.instructorId)?.name)}</small></div>
          <div><strong>${formatDate(session.date)}</strong><small>${session.start}–${session.end}</small></div>
          <div class="hide-tablet"><span class="badge ${session.available ? "green" : "red"}">${session.available ? `${session.available} cupos` : "Completa"}</span></div>
          <div class="hide-tablet"><small>Capacidad: ${session.capacity}</small></div>
          <a class="btn btn-outline btn-small" href="#/login">Reservar</a>
        </div>`).join("") : '<div class="empty"><h3>Sin clases para estos filtros</h3><p>Probá otra disciplina o fecha.</p></div>'}</div>
      </div></section>
      <section class="section" id="instructores"><div class="container">
        <div class="section-head"><div><span class="eyebrow">QUIENES TE ACOMPAÑAN</span><h2>Entrená con experiencia</h2><p>Personas que hacen del aprendizaje una experiencia cercana.</p></div></div>
        <div class="grid grid-3">${state.instructors.filter((item) => item.active).map((item) => `<article class="card instructor-card"><div class="card-body">
          <span class="avatar large red" aria-label="Avatar de ${esc(item.name)}">${initials(item.name)}</span>
          <div style="margin-top:22px"><span class="eyebrow">${esc(item.specialty)}</span><h3>${esc(item.name)}</h3><p>${esc(item.bio)}</p></div>
        </div></article>`).join("")}</div>
      </div></section>
      <section class="section contact-section" id="contacto"><div class="container contact-wrap">
        <div><span class="eyebrow">HABLEMOS</span><h2>Tu camino empieza con una conversación.</h2><p>Conocé Academia Norte y elegí la clase que mejor va con vos.</p>
          <div class="contact-facts"><div><strong>Visitános</strong><span>${esc(ACADEMY.address)}</span></div><div><strong>Escribinos</strong><span>${esc(ACADEMY.email)}</span></div><div><strong>Llamanos</strong><span>${esc(ACADEMY.phone)}</span></div></div>
        </div>
        <form class="card card-body stack" data-form="contact"><h3>Dejanos tu mensaje</h3>
          ${field("name", "Nombre", "", { required: true, placeholder: "Tu nombre" })}
          ${field("email", "Correo", "", { type: "email", required: true, placeholder: "nombre@correo.com" })}
          ${field("message", "Mensaje", "", { multiline: true, required: true })}
          <p class="field-hint">Formulario visual de demostración. No envía correos.</p>
          <button class="btn btn-dark" type="submit">Mostrar confirmación</button>
        </form>
      </div></section>
    </main>
    <footer class="site-footer"><div class="container"><div class="site-footer-grid">
      <div>${brand(true)}<p style="max-width:310px;margin-top:16px">${esc(ACADEMY.name)} entrena personas. TatamiHub organiza la experiencia.</p></div>
      <div><strong>Academia</strong><nav class="site-footer-links" style="margin-top:14px"><a href="#/" data-scroll="disciplinas">Disciplinas</a><a href="#/" data-scroll="horarios">Horarios</a><a href="#/" data-scroll="instructores">Instructores</a></nav></div>
      <div><strong>Tu cuenta</strong><nav class="site-footer-links" style="margin-top:14px"><a href="#/login">Ingresar</a><a href="#/register">Registrarse</a><a href="#/" data-scroll="contacto">Contacto</a></nav></div>
    </div><div class="site-footer-bottom">© ${new Date().getFullYear()} ${esc(ACADEMY.name)} · Plataforma de demostración TatamiHub.</div></div></footer>
  `;
}

/** Ingreso, registro o recuperación demo; kind define cuál de las tres mostrar. */
export function authPage(kind) {
  const labels = { login: ["Accedé a tu espacio", "Elegí un perfil de demostración para probar la plataforma."], register: ["Creá tu cuenta demo", "Registrate como alumno para explorar clases y reservas."], forgot: ["Recuperar acceso", "Esta demostración no gestiona contraseñas ni envía correos."] };
  const [title, subtitle] = labels[kind] || labels.login;
  const body = kind === "login" ? `
    <div class="auth-demo"><strong>Entrar como perfil demo</strong><p class="field-hint">Simulación sin contraseña. Los datos quedan en este navegador.</p>
      <button class="btn btn-primary" data-action="demo-login" data-role="student">Ingresar como alumno →</button>
      <button class="btn btn-outline" data-action="demo-login" data-role="instructor">Ingresar como instructor →</button>
      <button class="btn btn-outline" data-action="demo-login" data-role="admin">Ingresar como administrador →</button>
    </div><p style="margin-top:23px">¿Sos nuevo? <a class="text-link" href="#/register">Registrate como alumno</a></p>
    <a class="text-link" href="#/forgot">¿Olvidaste tu contraseña?</a>` :
    kind === "register" ? `<form class="stack" data-form="register">
      ${field("name", "Nombre completo", "", { required: true, placeholder: "Tu nombre" })}
      ${field("email", "Correo electrónico", "", { type: "email", required: true, placeholder: "nombre@correo.com" })}
      <p class="field-hint">Cuenta simulada de alumno. No uses datos sensibles; no se crea una contraseña.</p>
      <button class="btn btn-primary btn-block" type="submit">Crear perfil demo</button>
    </form><p style="margin-top:22px">¿Ya tenés un perfil? <a class="text-link" href="#/login">Ingresar</a></p>` :
    `<form class="stack" data-form="forgot">
      ${field("email", "Correo electrónico", "", { type: "email", required: true, placeholder: "nombre@correo.com" })}
      <p class="field-hint">La recuperación estará disponible con la autenticación real en Laravel. Esta demostración no envía correos.</p>
      <button class="btn btn-primary btn-block" type="submit">Continuar</button>
    </form><p style="margin-top:22px"><a class="text-link" href="#/login">← Volver al ingreso</a></p>`;
  return `<div class="auth-layout"><aside class="auth-aside">${brand(true)}
    <div><span class="eyebrow">ENTRENÁ · RESERVÁ · CRECÉ</span><h1>Todo tu entrenamiento, en un lugar.</h1>
      <p>Una experiencia simple para alumnos, instructores y equipos de academia.</p></div>
    <small>© ${new Date().getFullYear()} TatamiHub · Demo académica</small>
  </aside><main class="auth-main"><div class="auth-box"><a class="auth-back" href="#/">← Volver al inicio</a>
    <span class="eyebrow">TATAMIHUB DEMO</span><h2>${title}</h2><p>${subtitle}</p>${body}
  </div></main></div>`;
}
