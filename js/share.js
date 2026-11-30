(function () {
  var prog  = document.getElementById('source');
  var input = document.getElementById('inputs');
  var msg   = document.getElementById('shareMsg');

  // Load a shared program if the URL has one
  var h = new URLSearchParams(location.hash.slice(1));
  if (h.has('p')) {
    prog.value = h.get('p');
    if (h.has('i')) input.value = h.get('i');
    history.replaceState(null, '', location.pathname + location.search);
  }

  // Build and copy a share link
  document.getElementById('share').addEventListener('click', function () {
    var p = new URLSearchParams();
    p.set('p', prog.value);
    if (input.value) p.set('i', input.value);
    var url = location.origin + location.pathname + '#' + p.toString();

    if (navigator.clipboard) {
      navigator.clipboard.writeText(url).then(function () {
        msg.textContent = ' Link copied!';
      }, function () { window.prompt('Copy this link:', url); });
    } else {
      window.prompt('Copy this link:', url);
    }
  });
})();
