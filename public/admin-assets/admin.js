/* Rob Tech World — Blog Admin behaviour (no build step) */
(function () {
  'use strict';

  function slugify(text) {
    return text.toLowerCase().trim()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  // Auto-generate the slug from the title until the slug is edited by hand.
  var title = document.getElementById('blog-title');
  var slug = document.getElementById('blog-slug');
  if (title && slug) {
    var slugTouched = slug.dataset.touched === '1';
    slug.addEventListener('input', function () { slugTouched = true; });
    title.addEventListener('input', function () {
      if (!slugTouched) slug.value = slugify(title.value);
    });
    slug.addEventListener('blur', function () {
      if (slug.value) slug.value = slugify(slug.value);
    });
  }

  // Character counters for SEO fields.
  function bindCounter(inputId, counterId, ideal) {
    var input = document.getElementById(inputId);
    var counter = document.getElementById(counterId);
    if (!input || !counter) return;
    function update() {
      var len = input.value.length;
      counter.textContent = len + ' / ' + ideal + ' characters' + (len > ideal ? ' — too long' : (len >= ideal * 0.7 && len > 0 ? ' — good length' : ''));
      counter.classList.toggle('over', len > ideal);
      counter.classList.toggle('ok', len >= ideal * 0.7 && len <= ideal);
    }
    input.addEventListener('input', update);
    update();
  }
  bindCounter('meta_title', 'meta_title_counter', 60);
  bindCounter('meta_description', 'meta_description_counter', 160);

  // Show the schedule picker hint when scheduling.
  var scheduleWrap = document.getElementById('schedule-wrap');
  document.querySelectorAll('[data-publish-action]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (scheduleWrap) scheduleWrap.style.display = btn.dataset.publishAction === 'schedule' ? '' : 'none';
    });
  });

  // Bulk select on the All Blogs table.
  var master = document.getElementById('bulk-master');
  if (master) {
    master.addEventListener('change', function () {
      document.querySelectorAll('.bulk-check').forEach(function (c) { c.checked = master.checked; });
    });
  }

  // Confirm destructive actions.
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!window.confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Category slug helper (same pattern as blog slug).
  var catName = document.getElementById('category-name');
  var catSlug = document.getElementById('category-slug');
  if (catName && catSlug) {
    var catTouched = catSlug.dataset.touched === '1';
    catSlug.addEventListener('input', function () { catTouched = true; });
    catName.addEventListener('input', function () {
      if (!catTouched) catSlug.value = slugify(catName.value);
    });
  }
})();
