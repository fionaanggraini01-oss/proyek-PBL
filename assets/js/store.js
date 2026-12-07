/* Tumbuloka: penyimpanan melalui API PHP dan MySQL. */
(function (w) {
  'use strict';
  var apiUrl = 'api/index.php';
  function request(action, payload) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', apiUrl, false);
    xhr.setRequestHeader('Content-Type', 'application/json');
    try { xhr.send(JSON.stringify(Object.assign({ action: action }, payload || {}))); }
    catch (e) { return { ok: false, error: 'Server tidak dapat dihubungi. Jalankan project melalui Laragon.' }; }
    var result;
    try { result = JSON.parse(xhr.responseText); }
    catch (e) { result = { ok: false, error: 'Respons server tidak valid. Periksa konfigurasi PHP/MySQL.' }; }
    if (xhr.status < 200 || xhr.status >= 300) result.ok = false;
    return result;
  }
  function uid(prefix) { return (prefix || 'id') + Date.now().toString(36) + Math.random().toString(36).slice(2, 8); }
  function todayISO() {
    var d = new Date(), m = String(d.getMonth() + 1).padStart(2, '0'), day = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + day;
  }
  function seedData() {
    var categories = [
      { id: 'c1', name: 'Sayuran', icon: '🥬' }, { id: 'c2', name: 'Buah', icon: '🍎' },
      { id: 'c3', name: 'Tanaman Hias', icon: '🪴' }, { id: 'c4', name: 'Rempah', icon: '🌿' }, { id: 'c5', name: 'Bunga', icon: '🌸' }
    ];
    var plants = [
      { id: 'p1', name: 'Cabai', categoryId: 'c1', location: 'Kebun belakang', plantedAt: '2026-09-12', condition: 'Sehat', emoji: '🌶️' },
      { id: 'p2', name: 'Tomat', categoryId: 'c1', location: 'Kebun belakang', plantedAt: '2026-09-15', condition: 'Perlu perawatan', emoji: '🍅' },
      { id: 'p3', name: 'Kangkung', categoryId: 'c1', location: 'Kebun belakang', plantedAt: '2026-09-20', condition: 'Sehat', emoji: '🥬' },
      { id: 'p4', name: 'Bayam', categoryId: 'c1', location: 'Teras rumah', plantedAt: '2026-09-22', condition: 'Sehat', emoji: '🌱' },
      { id: 'p5', name: 'Selada', categoryId: 'c1', location: 'Teras rumah', plantedAt: '2026-09-25', condition: 'Sehat', emoji: '🥗' },
      { id: 'p6', name: 'Bunga Matahari', categoryId: 'c5', location: 'Halaman depan', plantedAt: '2026-09-10', condition: 'Sehat', emoji: '🌻' },
      { id: 'p7', name: 'Stroberi', categoryId: 'c2', location: 'Teras rumah', plantedAt: '2026-09-05', condition: 'Sehat', emoji: '🍓' },
      { id: 'p8', name: 'Monstera', categoryId: 'c3', location: 'Ruang tamu', plantedAt: '2026-08-20', condition: 'Perlu perawatan', emoji: '🪴' },
      { id: 'p9', name: 'Lidah Mertua', categoryId: 'c3', location: 'Ruang tamu', plantedAt: '2026-08-15', condition: 'Sehat', emoji: '🌵' },
      { id: 'p10', name: 'Kemangi', categoryId: 'c4', location: 'Teras rumah', plantedAt: '2026-09-18', condition: 'Sehat', emoji: '🌿' },
      { id: 'p11', name: 'Serai', categoryId: 'c4', location: 'Kebun belakang', plantedAt: '2026-09-01', condition: 'Sehat', emoji: '🌾' },
      { id: 'p12', name: 'Mawar', categoryId: 'c5', location: 'Halaman depan', plantedAt: '2026-09-08', condition: 'Sehat', emoji: '🌹' }
    ];
    var careTypes = [
      { id: 't1', name: 'Penyiraman', desc: 'Memberikan air sesuai kebutuhan dan kelembapan media tanam.' },
      { id: 't2', name: 'Pemupukan', desc: 'Menambahkan nutrisi organik atau anorganik untuk pertumbuhan.' },
      { id: 't3', name: 'Pemangkasan', desc: 'Memotong daun atau ranting untuk menjaga kesehatan tanaman.' },
      { id: 't4', name: 'Pestisida', desc: 'Mengendalikan hama dan penyakit dengan dosis yang tepat.' },
      { id: 't5', name: 'Perawatan Lain', desc: 'Perawatan tambahan, seperti mengganti pot atau media tanam.' }
    ];
    return { categories: categories, plants: plants, careTypes: careTypes, logs: [] };
  }
  function resultData(r) { return r && r.ok ? r.data : null; }
  w.Store = {
    init: function () {}, uid: uid, todayISO: todayISO, seedData: seedData,
    findUser: function (email) { return resultData(request('user_find', { email: email })); },
    getUsers: function () { return resultData(request('users')) || []; },
    addUser: function (u) { return request('user_add', { user: u }); },
    updateUser: function (email, patch) { return request('user_update', { email: email, patch: patch }); },
    deleteUser: function (email) { return request('user_delete', { email: email }); },
    login: function (email, password) { return request('login', { email: email, password: password }); },
    register: function (user) { return request('register', { user: user }); },
    setSession: function () {},
    getSession: function () { return resultData(request('session')); },
    clearSession: function () { request('logout'); },
    getData: function () {
      var data = resultData(request('data_get'));
      if (!data || !data._initialized) { data = seedData(); request('data_save', { data: data }); }
      else delete data._initialized;
      return data;
    },
    saveData: function (email, data) { return request('data_save', { data: data }); },
    resetData: function () { var data = seedData(); var r = request('data_reset', { data: data }); return resultData(r) || data; }
  };
})(window);
