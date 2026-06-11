  </div><!-- end page-content -->
</div><!-- end main-content -->
</div><!-- end app-wrapper -->
<script>
(function(){
  var sb=document.getElementById('sidebar'),
      ov=document.getElementById('sidebarOverlay'),
      tg=document.getElementById('sidebarToggle');
  function open(){sb.classList.add('open');ov.classList.add('active');document.body.style.overflow='hidden';}
  function close(){sb.classList.remove('open');ov.classList.remove('active');document.body.style.overflow='';}
  if(tg) tg.onclick=function(){sb.classList.contains('open')?close():open();};
  if(ov) ov.onclick=close;
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});
  // Close on sidebar item click (mobile)
  if(window.innerWidth<=1024){
    sb.querySelectorAll('.sidebar-item').forEach(function(el){el.addEventListener('click',function(){setTimeout(close,120);});});
  }
  window.addEventListener('resize',function(){if(window.innerWidth>1024)close();});
  // Swipe to close
  var sx=0;
  document.addEventListener('touchstart',function(e){sx=e.touches[0].clientX;},{passive:true});
  document.addEventListener('touchend',function(e){
    var dx=e.changedTouches[0].clientX-sx;
    if(dx<-60&&sb.classList.contains('open'))close();
    if(dx>60&&sx<30&&!sb.classList.contains('open'))open();
  },{passive:true});
  // Auto-close alerts
  document.querySelectorAll('.alert[data-auto-close]').forEach(function(el){
    setTimeout(function(){el.style.transition='opacity .3s';el.style.opacity='0';setTimeout(function(){el.remove();},300);},4000);
  });
})();
</script>
<?= $extraScript ?? '' ?>
<?php ob_end_flush(); ?>
</body>
</html>
