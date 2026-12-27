import Swal from 'sweetalert2'

// Aviso tras publicar un comentario: el backend lo guarda con
// is_approved = false hasta que un moderador lo revise.
export function notifyCommentPendingApproval() {
  return Swal.fire({
    icon: 'info',
    title: 'Comentario enviado',
    text: 'Tu comentario está sujeto a aprobación por un moderador antes de publicarse, para evitar mensajes obscenos o que no estén acordes con el contenido del sitio.',
    confirmButtonText: 'Entendido',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
    confirmButtonColor: 'var(--accent)',
  })
}
