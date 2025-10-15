
/* Hide/show handled by [hidden] + JS toggling */

(function(){
  function closeAllExcept(clicked){
    document.querySelectorAll('.faq-item').forEach(function(item){
      if (item !== clicked) {
        var q = item.querySelector('.faq-question');
        var a = item.querySelector('.faq-answer');
        if (q) q.setAttribute('aria-expanded', 'false');
        if (a) a.setAttribute('hidden', '');
        var icon = item.querySelector('.icon');
        if (icon) icon.textContent = '+';
      }
    });
  }

  function toggle(item){
    var q = item.querySelector('.faq-question');
    var a = item.querySelector('.faq-answer');
    var isOpen = q.getAttribute('aria-expanded') === 'true';
    if (isOpen){
      q.setAttribute('aria-expanded','false');
      a.setAttribute('hidden','');
      item.querySelector('.icon').textContent = '+';
    } else {
      closeAllExcept(item);
      q.setAttribute('aria-expanded','true');
      a.removeAttribute('hidden');
      item.querySelector('.icon').textContent = '–';
    }
  }

  function init(){
    document.querySelectorAll('.faq-question').forEach(function(q){
      q.addEventListener('click', function(){ toggle(q.closest('.faq-item')); });
      q.addEventListener('keydown', function(e){
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(q.closest('.faq-item')); }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else { init(); }
})();
