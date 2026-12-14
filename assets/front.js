(function () {
	function closeModal(m) {
		if (!m) { return; }
		m.classList.remove('is-open');
		m.setAttribute('aria-hidden', 'true');
		if (!document.querySelector('.sscw-modal.is-open')) { document.body.classList.remove('sscw-lock'); }
		if (m._opener) { m._opener.focus(); }
	}
	document.addEventListener('click', function (e) {
		var o = e.target.closest('[data-sscw-target]');
		if (o) {
			e.preventDefault();
			var m = document.getElementById(o.getAttribute('data-sscw-target'));
			if (m) {
				m._opener = o;
				m.classList.add('is-open');
				m.setAttribute('aria-hidden', 'false');
				document.body.classList.add('sscw-lock');
				var c = m.querySelector('.sscw-close');
				if (c) { c.focus(); }
			}
			return;
		}
		var x = e.target.closest('[data-sscw-close]');
		if (x) { closeModal(x.closest('.sscw-modal')); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			document.querySelectorAll('.sscw-modal.is-open').forEach(closeModal);
		}
	});
}());
