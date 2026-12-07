// Escapa texto de usuario antes de ponerlo dentro de HTML armado a mano.
export function esc(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}
