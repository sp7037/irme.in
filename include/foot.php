<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

<a href="#" class="back-to-top" aria-label="Back to top" style="display:none; position:fixed; right:16px; bottom:16px; z-index:999;">
  <span class="btn btn-dark"><i class="fa fa-angle-up"></i></span>
</a>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.querySelector('.back-to-top');
  if(!btn) return;

  window.addEventListener('scroll', function(){
    btn.style.display = (window.scrollY > 300) ? 'block' : 'none';
  }, {passive:true});

  btn.addEventListener('click', function(e){
    e.preventDefault();
    window.scrollTo({top:0, behavior:'smooth'});
  });
});
</script>
<script>
(function () {
  const hero = document.querySelector('.gov-hero');
  if (!hero) return;

  const video = hero.querySelector('.gov-hero-video');
  if (!video) return;

  const poster = video.getAttribute('data-fallback-poster');

  // If video doesn't start quickly, fallback to poster background
  const fallback = () => {
    hero.classList.add('is-fallback');
    if (poster) hero.querySelector('.gov-hero-bg').style.backgroundImage = `url('${poster}')`;
  };

  const t = setTimeout(fallback, 1200); // 1.2s = "slow" threshold

  video.addEventListener('playing', () => clearTimeout(t), { once: true });
  video.addEventListener('canplay', () => clearTimeout(t), { once: true });
  video.addEventListener('error', fallback, { once: true });
})();
</script>

</body>
</html>
