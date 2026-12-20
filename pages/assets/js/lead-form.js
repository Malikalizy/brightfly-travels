(function () {
  'use strict';

  var form = document.querySelector('form[action="#"]');
  var started = Date.now();
  var params = new URLSearchParams(window.location.search);

  var TRIP_MAP = {
    holiday: 'Holiday Package',
    package: 'Holiday Package',
    'holiday package': 'Holiday Package',
    cruise: 'Cruise',
    cruises: 'Cruise',
    flight: 'Flight Only',
    flights: 'Flight Only',
    'flight only': 'Flight Only'
  };

  function setField(name, value) {
    if (!form || !value) { return null; }
    var field = form.querySelector('[name="' + name + '"]');
    if (!field) { return null; }
    if (field.tagName === 'SELECT') {
      var wanted = String(value).toLowerCase();
      if (name === 'trip_type' && TRIP_MAP[wanted]) { wanted = TRIP_MAP[wanted].toLowerCase(); }
      Array.prototype.forEach.call(field.options, function (option) {
        if (option.value.toLowerCase() === wanted) { field.value = option.value; }
      });
    } else {
      field.value = value;
    }
    return field;
  }

  var trip = params.get('trip') || params.get('trip_type');
  if (trip) { setField('trip_type', trip); }
  setField('travel_date', params.get('travel_date'));
  setField('offer', params.get('offer'));

  var from = params.get('origin_label') || '';
  var to = params.get('destination_label') || params.get('destination') || '';
  var airline = params.get('airline_label') || '';

  setField('origin_label', from);
  setField('destination_label', to);
  setField('airline_label', airline);
  if (params.get('destination')) { setField('destination', params.get('destination')); }

  /* The route is already known, so do not ask for it twice. */
  if (to) {
    var destinationField = document.getElementById('destinationField');
    if (destinationField) {
      destinationField.hidden = true;
      destinationField.style.display = 'none';
    }
  }

  if (form) {
    var panel = document.getElementById('quoteRoute');
    if (panel && (from || to)) {
      var fromEl = document.getElementById('quoteRouteFrom');
      var toEl = document.getElementById('quoteRouteTo');
      var arrow = panel.querySelector('.quote-route-arrow');
      var airEl = document.getElementById('quoteRouteAirline');

      if (fromEl) {
        fromEl.textContent = from;
        fromEl.hidden = !from;
      }
      if (arrow) { arrow.hidden = !(from && to); }
      if (toEl) {
        toEl.textContent = to;
        toEl.hidden = !to;
      }
      if (airEl) {
        if (airline) { airEl.textContent = 'Airline: ' + airline; }
        else { airEl.remove(); }
      }
      panel.hidden = false;
    }
  }

  if (!form) { return; }

  var note = function (message, tone) {
    var old = form.querySelector('.lead-note');
    if (old) { old.remove(); }
    var p = document.createElement('p');
    p.className = 'lead-note';
    p.textContent = message;
    p.style.cssText = 'margin:1rem 0 0;padding:.9rem 1.1rem;border-radius:12px;font-size:.92rem;line-height:1.5;' +
      (tone === 'error'
        ? 'background:#FDECEC;color:#8a2b2b;'
        : 'background:#FFF4DC;color:#7a5a12;');
    form.appendChild(p);
    p.scrollIntoView({ block: 'center', behavior: 'smooth' });
  };

  form.addEventListener('submit', function (event) {
    event.preventDefault();

    var data = new FormData(form);
    if ((data.get('company') || '').trim() !== '') {
      window.location.href = window.BRIGHTFLY_THANKYOU;
      return;
    }
    if (Date.now() - started < 2000) {
      note('Please take a moment to check your details, then submit again.', 'error');
      return;
    }

    var name = (data.get('name') || '').trim();
    var email = (data.get('email') || '').trim();
    var phone = (data.get('phone') || '').trim();
    if (name.length < 2) { note('Please enter your full name.', 'error'); return; }
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(email)) { note('Please enter a valid email address.', 'error'); return; }
    if (phone.replace(/\D/g, '').length < 6) { note('Please enter a phone number we can reach you on.', 'error'); return; }
    if (!form.querySelector('[name="consent"]').checked) { note('Please tick the consent box so we can contact you.', 'error'); return; }

    if (!window.BRIGHTFLY_ENDPOINT) {
      note('This form is not connected yet. Please call or email us in the meantime.', 'error');
      return;
    }

    var payload = {};
    data.forEach(function (value, key) { payload[key] = value; });
    delete payload.csrf;
    payload.form_started = Math.round(started / 1000);

    var button = form.querySelector('[type="submit"]');
    if (button) { button.disabled = true; }

    fetch(window.BRIGHTFLY_ENDPOINT, {
      method: 'POST',
      headers: { 'Content-Type': 'text/plain;charset=utf-8' },
      body: JSON.stringify(payload)
    })
      .then(function (r) { return r.json().catch(function () { return { ok: r.ok }; }); })
      .then(function (res) {
        if (res && res.ok) {
          window.location.href = window.BRIGHTFLY_THANKYOU;
          return;
        }
        throw new Error((res && res.error) || 'failed');
      })
      .catch(function () {
        if (button) { button.disabled = false; }
        note('Sorry, that did not send. Please try again or call us directly.', 'error');
      });
  });
})();
