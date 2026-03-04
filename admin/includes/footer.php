<?php // Rodapé compartilhado das páginas do painel ?>
</div><!-- .main -->

<script>
// Animação de entrada dos elementos da página
document.addEventListener('DOMContentLoaded', () => {
  gsap.from('.stat-card', { y: 24, opacity: 0, duration: 0.6, stagger: 0.08, ease: 'power3.out', delay: 0.1 });
  gsap.from('.card',      { y: 20, opacity: 0, duration: 0.5, stagger: 0.06, ease: 'power3.out', delay: 0.25 });

  // Fecha modais com ESC
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    }
  });

  // Fecha modal ao clicar fora
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('open');
    });
  });
});

function abrirModal(id) {
  document.getElementById(id)?.classList.add('open');
}
function fecharModal(id) {
  document.getElementById(id)?.classList.remove('open');
}

// Confirmação de exclusão genérica
function confirmarExclusao(msg, url) {
  if (confirm(msg || 'Confirmar exclusão?')) window.location.href = url;
}
</script>
</body>
</html>
