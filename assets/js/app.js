// assets/js/app.js - interaktivitas frontend (JavaScript native)
// 1) validasi form client-side  2) penghitung karakter  3) modal  4) live search AJAX  5) tombol cetak
(function () {
  'use strict';

  // 1) Validasi form: tahan submit bila ada kolom wajib kosong, lalu fokus ke kolom itu
  document.querySelectorAll('form').forEach(function (form) {
    if (!form.querySelector('[required]')) { return; }
    form.noValidate = true; // pesan kita sendiri yang dipakai
    form.addEventListener('submit', function (e) {
      var kolom = form.querySelectorAll('[required]');
      for (var i = 0; i < kolom.length; i++) {
        var el = kolom[i];
        var kosong = el.type === 'file' ? el.files.length === 0 : el.value.trim() === '';
        if (kosong) {
          e.preventDefault();
          var label = el.id ? form.querySelector('label[for="' + el.id + '"]') : null;
          var nama = label ? label.textContent.replace(/\(.*\)/, '').trim() : 'Kolom';
          alert(nama + ' wajib diisi.');
          el.focus();
          return;
        }
      }
    });
  });

  // 2) Penghitung karakter untuk textarea ber-maxlength
  document.querySelectorAll('textarea[maxlength]').forEach(function (ta) {
    var info = document.createElement('small');
    info.className = 'muted';
    ta.insertAdjacentElement('afterend', info);
    var update = function () { info.textContent = ta.value.length + '/' + ta.maxLength + ' karakter'; };
    ta.addEventListener('input', update);
    update();
  });

  // 3) Modal popup (<dialog>) - tombol [data-modal-open] mengisi form di dalam modal
  document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dlg = document.getElementById(btn.dataset.modalOpen);
      if (!dlg || typeof dlg.showModal !== 'function') { return; }
      var f = dlg.querySelector('form');
      f.querySelector('[name="id"]').value = btn.dataset.id || '';
      f.querySelector('[name="keputusan"]').value = btn.dataset.keputusan || '';
      var judul = dlg.querySelector('.modal-judul');
      if (judul) { judul.textContent = btn.dataset.judul || ''; }
      var catatan = f.querySelector('[name="catatan_bk"]');
      if (catatan) {
        catatan.value = '';
        var wajib = btn.dataset.keputusan === 'tolak'; // alasan wajib bila ditolak
        catatan.required = wajib;
        var info = dlg.querySelector('[data-catatan-info]');
        if (info) { info.textContent = wajib ? '(wajib diisi)' : '(opsional)'; }
      }
      dlg.showModal();
      if (catatan) { catatan.focus(); }
    });
  });
  document.querySelectorAll('[data-modal-tutup]').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('dialog').close(); });
  });

  // 4) Live search AJAX (halaman kelola siswa): ambil hasil dari server tanpa reload
  var formLive = document.querySelector('form[data-live-url]');
  var tabel = document.getElementById('tabelLive');
  if (formLive && tabel) {
    var tbody = tabel.tBodies[0];
    var headerHtml = tbody.rows[0].outerHTML;
    var awalHtml = tbody.innerHTML;
    var pagin = document.querySelector('.paginasi-wrap');
    var info = document.createElement('small');
    info.className = 'muted';
    tabel.parentNode.insertAdjacentElement('afterend', info);
    var timer = null, urutan = 0;

    var cari = function () {
      var q = formLive.elements['q'].value.trim();
      var kelas = formLive.elements['kelas'].value;
      if (q === '' && kelas === '0') { // kembali ke tampilan awal (berpaginasi)
        tbody.innerHTML = awalHtml; info.textContent = '';
        if (pagin) { pagin.style.display = ''; }
        return;
      }
      var saya = ++urutan;
      fetch(formLive.dataset.liveUrl + '?' + new URLSearchParams({ q: q, kelas: kelas }), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error('gagal'); } return r.json(); })
        .then(function (d) {
          if (saya !== urutan) { return; } // abaikan respons lama
          tbody.innerHTML = headerHtml + d.html;
          if (pagin) { pagin.style.display = 'none'; }
          info.textContent = 'Menampilkan ' + d.tampil + ' dari ' + d.total + ' hasil' + (d.total > d.tampil ? ' (persempit pencarian)' : '') + '.';
        })
        .catch(function () { info.textContent = 'Pencarian gagal. Coba tekan tombol Cari.'; });
    };
    formLive.elements['q'].addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(cari, 300); });
    formLive.elements['kelas'].addEventListener('change', cari);
  }

  // 5) Tombol cetak laporan
  document.querySelectorAll('[data-cetak]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });
})();
