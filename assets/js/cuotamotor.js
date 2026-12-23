/* CuotaMotor: ventana de financiamiento. El cálculo replica includes/class-cuotamotor-calc.php. */
(function () {
	'use strict';
	var cfg = window.cuotamotorCfg;
	var m = document.getElementById('cuotamotor-modal');
	if (!cfg || !m) { return; }
	var t = cfg.i18n, f = cfg.fin;
	var q = function (s) { return m.querySelector(s); };
	var fmt = function (n) { return '$' + Math.round(n).toLocaleString('es-CL'); };
	var pct = function (n) { return n.toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%'; };
	var num = function (s) { return parseInt(String(s).replace(/\D/g, ''), 10) || 0; };
	var sprintf = function (s, a) { var i = 0; return s.replace(/%(\d)\$s|%s/g, function (x, k) { return String(k ? a[k - 1] : a[i++]); }); };
	var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };

	// ---- Cálculo (igual que CuotaMotor_Calc, crédito convencional) ----
	function iteRate(n) { return Math.min(0.00066 * Math.max(1, n), 0.008); }
	function cae(rec, cuota, n) {
		var pv = function (r) { var s = 0; for (var k = 1; k <= n; k++) { s += cuota / Math.pow(1 + r, k); } return s; };
		if (pv(0) <= rec) { return 0; }
		var lo = 0, hi = 1;
		while (pv(hi) > rec && hi < 64) { hi *= 2; }
		for (var k = 0; k < 200; k++) { var mid = (lo + hi) / 2; if (pv(mid) > rec) { lo = mid; } else { hi = mid; } }
		return (lo + hi) / 2 * 12 * 100;
	}
	function simulate(fin, precio, pie, n) {
		var o = { ok: false, error: '', n: n, precio: precio, pie: pie, cuota: null, ctc: null, cae: null, tasa: fin.tasa, liquido: 0, monto: 0 };
		if (precio <= 0) { o.error = 'precio'; return o; }
		if (fin.plazos.indexOf(n) < 0) { o.error = 'plazo'; return o; }
		if (pie < 0 || pie >= precio) { o.error = 'pie_max'; return o; }
		if (pie + 0.5 < precio * fin.pie_min / 100) { o.error = 'pie_min'; return o; }
		var i = Math.max(0, fin.tasa) / 100, liq = precio - pie, tr = fin.ite ? iteRate(n) : 0;
		var M = (liq + Math.max(0, fin.gastos)) / (1 - tr), seg = M * Math.max(0, fin.seguro) / 100;
		var c = (i > 0 ? M * i / (1 - Math.pow(1 + i, -n)) : M / n) + seg;
		o.liquido = liq; o.monto = M; o.cuota = c; o.ctc = c * n; o.cae = cae(liq, c, n); o.ok = true;
		return o;
	}
	window.cuotamotorSimulate = simulate; // Para pruebas.

	// ---- Ventana ----
	var total = q('.cuotamotor-total'), pie = q('.cuotamotor-pie'), selN = q('.cuotamotor-n'), res = q('.cuotamotor-res');
	var bWa = q('.cuotamotor-wa'), bMail = q('.cuotamotor-mail'), bClose = q('.cuotamotor-cancel');
	var prod = null, opener = null;
	bWa.hidden = !cfg.wa; bMail.hidden = !cfg.mail;

	function pieMin() { return Math.ceil(prod.precio * f.pie_min / 100 / 1000) * 1000; }
	function setLinks(r) {
		var on = !!(r && r.ok);
		[bWa, bMail].forEach(function (b) { b.setAttribute('aria-disabled', on ? 'false' : 'true'); if (!on) { b.href = '#'; } });
		if (!on) { return; }
		var txt = cfg.msg.replace(/\{(\w+)\}/g, function (x, k) {
			return ({ producto: prod.titulo, financiera: f.nombre, pie: fmt(r.pie), cuotas: String(r.n), cuota: fmt(r.cuota), cae: pct(r.cae), ctc: fmt(r.ctc) })[k] || x;
		});
		if (cfg.wa) { bWa.href = 'https://wa.me/' + cfg.wa + '?text=' + encodeURIComponent(txt); }
		if (cfg.mail) { bMail.href = 'mailto:' + cfg.mail + '?subject=' + encodeURIComponent(t.asunto + ': ' + prod.titulo) + '&body=' + encodeURIComponent(txt); }
	}
	function calc() {
		var r = simulate(f, prod.precio, num(pie.value), +selN.value), h = '';
		if (r.error === 'pie_max') { h = '<p class="cuotamotor-warn">' + esc(t.pieMax) + '</p>'; }
		else if (r.error === 'pie_min') { h = '<p class="cuotamotor-warn">' + esc(sprintf(t.pieMin, [f.nombre, f.pie_min.toLocaleString('es-CL') + '%', fmt(pieMin())])) + '</p>'; }
		else if (r.ok) {
			h = '<div class="cuotamotor-nums">'
				+ '<p><span>' + esc(t.cuota) + '</span><strong>' + fmt(r.cuota) + '</strong><small>' + r.n + ' ' + esc(t.cuotas) + '</small></p>'
				+ '<p><span>' + esc(t.cae) + '</span><strong>' + pct(r.cae) + '</strong></p>'
				+ '<p><span>' + esc(t.ctc) + '</span><strong>' + fmt(r.ctc) + '</strong></p></div>'
				+ '<p class="cuotamotor-meta">' + esc(t.monto) + ': ' + fmt(r.liquido) + '. ';
			if (Math.round(r.monto) !== Math.round(r.liquido)) { h += esc(t.bruto) + ': ' + fmt(r.monto) + '. '; }
			h += esc(t.tasa) + ': ' + pct(r.tasa) + '.</p>';
		} else { h = '<p class="cuotamotor-warn">' + esc(t.error) + '</p>'; }
		h += '<p class="cuotamotor-ref">' + f.ref + '</p>';
		res.innerHTML = h;
		setLinks(r);
	}
	function focusables() { return Array.prototype.filter.call(m.querySelectorAll('button,input,select,a[href]'), function (el) { return !el.disabled && el.offsetParent !== null && el.tabIndex !== -1; }); }
	function open(b) {
		opener = b; prod = cfg.products[+b.getAttribute('data-product')];
		if (!prod) { return; }
		q('.cuotamotor-model').textContent = prod.titulo;
		total.value = fmt(prod.precio);
		pie.value = fmt(pieMin());
		selN.innerHTML = '';
		f.plazos.slice().sort(function (a, c) { return c - a; }).forEach(function (n) { var o = document.createElement('option'); o.value = n; o.textContent = n; selN.appendChild(o); });
		m.hidden = false; document.documentElement.classList.add('cuotamotor-on');
		calc();
		setTimeout(function () { pie.focus(); }, 30);
	}
	function close() { m.hidden = true; document.documentElement.classList.remove('cuotamotor-on'); if (opener) { opener.focus(); } }

	document.addEventListener('click', function (e) { var b = e.target.closest && e.target.closest('.cuotamotor-open'); if (b) { open(b); } });
	q('.cuotamotor-x').addEventListener('click', close);
	bClose.addEventListener('click', close);
	m.addEventListener('click', function (e) { if (e.target === m) { close(); } });
	document.addEventListener('keydown', function (e) {
		if (m.hidden) { return; }
		if (e.key === 'Escape') { close(); }
		if (e.key === 'Tab') {
			var fs = focusables(); if (!fs.length) { return; }
			if (e.shiftKey && document.activeElement === fs[0]) { e.preventDefault(); fs[fs.length - 1].focus(); }
			else if (!e.shiftKey && document.activeElement === fs[fs.length - 1]) { e.preventDefault(); fs[0].focus(); }
		}
	});
	selN.addEventListener('change', calc);
	pie.addEventListener('input', calc);
	pie.addEventListener('blur', function () { pie.value = fmt(num(pie.value)); calc(); });
})();
