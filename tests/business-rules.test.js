/**
 * Pruebas del servicio sin navegador. Cada test parte de los mismos datos
 * ficticios, ejecuta una operación y comprueba éxito o rechazo de una regla.
 */
import test, { beforeEach } from "node:test";
import assert from "node:assert/strict";
import * as api from "../src/services/api.js";
import { relativeDate } from "../src/utils/date.js";

// Evita que una reserva creada en una prueba afecte a la prueba siguiente.
beforeEach(() => api.resetDemo());

// c5 ya está reservada por el alumno demo; c2 está llena; c4 cruza otra reserva; c9 terminó.
test("rechaza reservas duplicadas, completas, superpuestas e iniciadas", () => {
  api.selectDemo("student");
  assert.throws(() => api.bookClass("c5"), /reserva activa/);
  assert.throws(() => api.bookClass("c2"), /cupos/);
  assert.throws(() => api.bookClass("c4"), /horario/);
  assert.throws(() => api.bookClass("c9"), /comenzó/);
});

// El cupo se deriva de reservas confirmadas; cancelar cambia el estado, no borra la fila.
test("reservar y cancelar actualiza cupos y conserva historial", () => {
  api.selectDemo("student");
  const before = api.snapshot().sessions.find((item) => item.id === "c1").available;
  api.bookClass("c1");
  const booked = api.snapshot();
  const booking = booked.bookings.find((item) => item.sessionId === "c1" && item.studentId === "s1" && item.status === "confirmada");
  assert.equal(booked.sessions.find((item) => item.id === "c1").available, before - 1);
  api.cancelBooking(booking.id);
  const after = api.snapshot();
  assert.equal(after.sessions.find((item) => item.id === "c1").available, before);
  assert.equal(after.bookings.find((item) => item.id === booking.id).status, "cancelada");
});

// El mismo input permite probar por separado el rol y el horario ocupado.
test("solo el administrador crea clases y rechaza solapamientos del instructor", () => {
  api.selectDemo("student");
  const input = { disciplineId: "d1", instructorId: "i1", date: relativeDate(2), start: "18:30", end: "19:30", capacity: 12 };
  assert.throws(() => api.saveClass(input), /perfil admin/);
  api.selectDemo("admin");
  assert.throws(() => api.saveClass(input), /instructor ya tiene/);
  api.saveClass({ ...input, date: relativeDate(10) });
  assert.ok(api.snapshot().sessions.some((item) => item.date === relativeDate(10) && item.instructorId === "i1"));
});

// Una clase cancelada libera lugares pero conserva todas sus reservas para historial.
test("cancelar clase invalida reservas activas y conserva registros", () => {
  api.selectDemo("admin");
  const before = api.snapshot().bookings.filter((item) => item.sessionId === "c1").length;
  api.cancelClass("c1");
  const state = api.snapshot();
  assert.equal(state.sessions.find((item) => item.id === "c1").status, "cancelada");
  assert.equal(state.bookings.filter((item) => item.sessionId === "c1").length, before);
  assert.ok(state.bookings.filter((item) => item.sessionId === "c1").every((item) => item.status === "cancelada"));
});

// Solo el instructor asignado puede guardar datos de reservas confirmadas de su clase.
test("asistencia solo para reservas confirmadas de una clase asignada", () => {
  api.selectDemo("instructor");
  api.saveAttendance("c9", { b13: "presente", b14: "ausente" });
  assert.equal(api.snapshot().attendance.find((item) => item.bookingId === "b14").status, "ausente");
  assert.throws(() => api.saveAttendance("c10", { b15: "presente" }), /instructor asignado/);
  assert.throws(() => api.saveAttendance("c9", { b19: "presente" }), /reserva confirmada/);
});

// El plazo de dos horas y el estado activo del alumno se validan en el servicio.
test("rechaza cancelación fuera de plazo y reservas de alumnos inactivos", () => {
  api.selectDemo("student");
  assert.throws(() => api.cancelBooking("b13"), /dos horas/);
  api.selectDemo("admin");
  api.toggleStudent("s1");
  api.selectDemo("student");
  assert.throws(() => api.bookClass("c1"), /inactiva/);
});

// La clase debe comenzar en el futuro y terminar después de su inicio.
test("rechaza fechas de clases inválidas", () => {
  api.selectDemo("admin");
  const input = { disciplineId: "d1", instructorId: "i1", date: relativeDate(-1), start: "18:00", end: "19:30", capacity: 12 };
  assert.throws(() => api.saveClass(input), /fecha futura válida/);
  assert.throws(() => api.saveClass({ ...input, date: relativeDate(10), end: "17:00" }), /finalizar/);
});
