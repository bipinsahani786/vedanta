/*! Vedanta Placement Agency - Preloader v3.0  (no dependencies)
    Story animation (2s) -> logo glides to the header logo -> real logo appears. */
(function () {
  'use strict';

  var STORY_MS = 2000;   // length of the story animation (see css). Curtain never lifts before this.
  var MAX_MS   = 7000;   // hard cap: lift curtain even if some asset is stuck
  var CONTENT  = 0.972;  // art height / svg height
  var FLY_MS   = 750;    // must match the transform transition on .vpl-wrap in CSS
  var FADE_MS  = 400;    // must match the opacity transition on #vpl in CSS

  // Where should the logo land after the story? Put the attribute  data-vpl-target  on your header logo (<img> or its wrapper).
  // Or give another CSS selector in  data-target="..."  on #vpl.  No target found/visible -> the preloader simply fades out.
  var FALLBACK_TARGETS = ['[data-vpl-target]'];

  var el = document.getElementById('vpl');
  if (!el) { return; }

  var root = document.documentElement;
  root.classList.add('vpl-lock');

  var start = Date.now();
  var done = false;

  function remove() {
    root.classList.remove('vpl-lock');
    if (el.parentNode) { el.parentNode.removeChild(el); }
  }

  function visibleTarget() {
    var list = [];
    var own = el.getAttribute('data-target');
    if (own) { list.push(own); }
    list = list.concat(FALLBACK_TARGETS);
    for (var i = 0; i < list.length; i++) {
      var nodes;
      try { nodes = document.querySelectorAll(list[i]); } catch (e) { continue; }
      for (var j = 0; j < nodes.length; j++) {
        var r = nodes[j].getBoundingClientRect();
        // must be on screen and have a real size (hidden menus / display:none are skipped)
        if (r.width > 8 && r.height > 8 && r.bottom > 0 && r.top < window.innerHeight &&
            r.right > 0 && r.left < window.innerWidth) {
          return nodes[j];
        }
      }
    }
    return null;
  }

  function fade() {
    el.classList.add('vpl-hide');
    root.classList.remove('vpl-lock');
    setTimeout(remove, FADE_MS + 50);
  }

  function fly(target) {
    var wrap = el.querySelector('.vpl-wrap');
    var svg  = el.querySelector('svg');
    if (!wrap || !svg) { return fade(); }

    var from = svg.getBoundingClientRect();
    var to   = target.getBoundingClientRect();
    var scale = to.height / (from.height * CONTENT);   // logo art fills ~97% of the svg box
    var dx = (to.left + to.width / 2)  - (from.left + from.width / 2);
    var dy = (to.top  + to.height / 2) - (from.top  + from.height / 2);

    var prevVis = target.style.visibility;
    target.style.visibility = 'hidden';          // real logo waits; ours takes its place

    el.classList.add('vpl-fly');                 // blue curtain fades away
    // two frames so the browser registers the start position before we move
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        wrap.style.transform = 'translate(' + dx.toFixed(1) + 'px,' + dy.toFixed(1) + 'px) scale(' + scale.toFixed(4) + ')';
      });
    });

    setTimeout(function () {                      // landed: swap to the real logo
      target.style.visibility = prevVis;
      el.classList.add('vpl-landed');
      setTimeout(remove, 260);
    }, FLY_MS + 80);
  }

  function hide() {
    if (done) { return; }
    done = true;
    var target = null;
    try { target = visibleTarget(); } catch (e) { target = null; }
    // Works for both header looks: blue (top of page) and white (scrolled).
    // The logo carries its own navy shield body, so it stays visible on the white header too.
    if (target) { fly(target); } else { fade(); }   // no header logo found: simple fade
  }

  // Story always plays fully (2s). Fast page -> logo flies at 2s.
  // Slow page -> finished logo keeps its stars blinking, flies the moment the page is loaded.
  function hideWhenReady() {
    var elapsed = Date.now() - start;
    if (elapsed >= MAX_MS) { return hide(); }
    setTimeout(hide, Math.max(STORY_MS - elapsed, 0));
  }

  if (document.readyState === 'complete') {
    hideWhenReady();
  } else {
    window.addEventListener('load', hideWhenReady);
  }
  setTimeout(hide, MAX_MS);                       // safety net
  window.addEventListener('pageshow', function (e) {  // browser back button (bfcache)
    if (e.persisted) { remove(); }
  });
})();
