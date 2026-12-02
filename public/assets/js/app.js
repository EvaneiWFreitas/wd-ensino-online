(function () {
  'use strict';

  const WD = window.WD || { csrf: '', url: '' };

  function initTheme() {
    const saved = localStorage.getItem('wd-theme');
    if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.body.classList.add('dark-mode');
    }
    document.addEventListener('click', function (event) {
      const button = event.target.closest('#themeToggle');
      if (!button) return;
      document.body.classList.toggle('dark-mode');
      localStorage.setItem('wd-theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
      button.innerHTML = document.body.classList.contains('dark-mode')
        ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
    });
  }

  function initSidebar() {
    document.addEventListener('click', function (event) {
      const button = event.target.closest('#menuToggle');
      if (button) document.getElementById('sidebar')?.classList.toggle('open');
    });
  }

  async function api(url, options = {}) {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': WD.csrf,
        ...(options.headers || {})
      }
    });
    return response.json();
  }

  function toast(message, type) {
    const wrapper = document.createElement('div');
    wrapper.className = 'toast-wd alert alert-' + (type || 'success') + ' shadow';
    wrapper.textContent = message;
    document.body.appendChild(wrapper);
    setTimeout(() => wrapper.remove(), 3200);
  }

  function initConfirm() {
    document.addEventListener('submit', async function (event) {
      const form = event.target;
      if (!form.dataset.confirm) return;
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
      }
    });
  }

  function initVideoResume() {
    const video = document.querySelector('[data-resume-video]');
    if (!video) return;
    const lessonId = video.dataset.lesson;
    const target = Number(video.dataset.position || 0);
    const endpoint = WD.url + '/aluno/progresso';

    video.addEventListener('loadedmetadata', function () {
      if (target > 0 && target < video.duration - 5) video.currentTime = target;
      video.play().catch(() => {});
    });

    let lastSave = 0;
    video.addEventListener('timeupdate', async function () {
      const now = Date.now();
      if (now - lastSave < 10000) return;
      lastSave = now;
      try {
        await api(endpoint, {
          method: 'POST',
          body: JSON.stringify({ aula_id: lessonId, posicao: Math.floor(video.currentTime), assistido: 10 })
        });
      } catch (error) {
        console.warn('Não foi possível salvar o progresso.', error);
      }
    });

    document.querySelectorAll('[data-complete-lesson]').forEach(function (button) {
      button.addEventListener('click', async function () {
        const result = await api(endpoint, {
          method: 'POST',
          body: JSON.stringify({ aula_id: button.dataset.completeLesson, posicao: Math.floor(video.currentTime || 0), assistido: 0, concluir: 1 })
        });
        if (result.ok) {
          toast('Aula concluída!', 'success');
          setTimeout(() => location.reload(), 700);
        } else {
          toast(result.message || 'Erro ao concluir aula.', 'warning');
        }
      });
    });
  }

  function initReorder() {
    document.querySelectorAll('[data-reorder]').forEach(function (container) {
      container.querySelectorAll('[data-move]').forEach(function (button) {
        button.addEventListener('click', function () {
          const current = button.closest('[data-item]');
          const sibling = button.dataset.move === 'up' ? current.previousElementSibling : current.nextElementSibling;
          if (!sibling) return;
          if (button.dataset.move === 'up') container.insertBefore(current, sibling);
          else container.insertBefore(sibling, current);
          const ids = [...container.querySelectorAll('[data-item]')].map(function (item) { return item.dataset.item; });
          const endpoint = container.dataset.reorderUrl || (WD.url + '/admin/ordenar/' + container.dataset.reorder);
          api(endpoint, {
            method: 'POST', body: JSON.stringify({ ids: ids })
          }).then(function (result) { if (result.ok) toast('Ordem salva.'); });
        });
      });
    });
  }

  function initHeroSlider() {
    const slides = [...document.querySelectorAll('[data-hero-slide]')];
    if (slides.length < 2) return;
    const dots = [...document.querySelectorAll('[data-hero-dot]')];
    let current = 0;
    let timer = null;

    function show(next) {
      slides[current].classList.remove('is-active');
      dots[current]?.classList.remove('is-active');
      dots[current]?.setAttribute('aria-pressed', 'false');
      current = (next + slides.length) % slides.length;
      slides[current].classList.add('is-active');
      dots[current]?.classList.add('is-active');
      dots[current]?.setAttribute('aria-pressed', 'true');
    }

    function start() {
      if (timer) clearInterval(timer);
      timer = setInterval(() => show(current + 1), 6000);
    }

    dots.forEach(function (dot, index) {
      dot.addEventListener('click', function () {
        show(index);
        start();
      });
    });

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) start();
  }

  function initCharts() {
    document.querySelectorAll('[data-chart]').forEach(function (canvas) {
      try {
        const data = JSON.parse(canvas.dataset.chart);
        new Chart(canvas, {
          type: data.type || 'bar',
          data: { labels: data.labels || [], datasets: data.datasets || [] },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } } }
        });
      } catch (error) {
        console.warn('Gráfico inválido.', error);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initSidebar();
    initConfirm();
    initVideoResume();
    initReorder();
    initCharts();
    initHeroSlider();
  });

  window.WDApi = api;
  window.WDToast = toast;
})();
