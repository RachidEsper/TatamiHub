import { createSeed } from "./mockData.js";

const KEY = "tatamihub-demo-v1";
let memory = null;

export function readState() {
  try {
    const raw = localStorage.getItem(KEY);
    const parsed = raw ? JSON.parse(raw) : null;
    if (parsed?.version === 1 && Array.isArray(parsed.sessions) && Array.isArray(parsed.bookings)) return parsed;
  } catch {
    // The demo remains usable in browsers that block localStorage.
  }
  if (!memory) memory = createSeed();
  return structuredClone(memory);
}

export function writeState(state) {
  memory = structuredClone(state);
  try { localStorage.setItem(KEY, JSON.stringify(state)); } catch { /* In-memory demo fallback. */ }
}

export function resetState() {
  const state = createSeed();
  writeState(state);
  return state;
}
