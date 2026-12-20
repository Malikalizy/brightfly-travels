(() => {
  'use strict';

  const data = JSON.parse(document.getElementById('flightRoutes').textContent);
  const routes = data.routes;
  const airlineName = key => data.airlines[key] || key;

  const origin = document.getElementById('flightOrigin');
  const destination = document.getElementById('flightDestination');
  const airline = document.getElementById('flightAirline');
  const status = document.getElementById('flight-route-status');
  const button = document.getElementById('flightQuoteButton');

  const allAirlines = () => Object.keys(data.airlines)
    .sort((a, b) => airlineName(a).localeCompare(airlineName(b)));

  function fillDestinations(onlyAirline) {
    const keep = destination.value;
    destination.replaceChildren(new Option('Choose a destination', ''));

    const groups = new Map();
    Object.keys(routes).forEach(code => {
      const route = routes[code];
      if (onlyAirline && !route.airlines[onlyAirline]) return;
      if (!groups.has(route.country)) groups.set(route.country, []);
      groups.get(route.country).push(route);
    });

    Array.from(groups.keys()).sort().forEach(country => {
      const group = document.createElement('optgroup');
      group.label = country;
      groups.get(country)
        .sort((a, b) => a.name.localeCompare(b.name))
        .forEach(route => group.appendChild(new Option(`${route.name} (${route.code})`, route.code)));
      destination.appendChild(group);
    });

    if (keep && routes[keep] && (!onlyAirline || routes[keep].airlines[onlyAirline])) {
      destination.value = keep;
    }
    destination.disabled = destination.options.length <= 1;
  }

  function fillAirlines(onlyDestination) {
    const keep = airline.value;
    const route = onlyDestination ? routes[onlyDestination] : null;
    const keys = route ? Object.keys(route.airlines) : allAirlines();

    airline.replaceChildren(new Option(
      route ? 'Choose an airline' : 'Any airline', ''
    ));
    keys.sort((a, b) => airlineName(a).localeCompare(airlineName(b)))
      .forEach(key => airline.add(new Option(airlineName(key), key)));

    if (keep && keys.includes(keep)) {
      airline.value = keep;
    } else if (route && keys.length === 1) {
      airline.value = keys[0];
    }
    airline.disabled = keys.length === 0;
  }

  function updateStatus() {
    const route = routes[destination.value];
    const chosen = airline.value;

    if (!route) {
      status.textContent = chosen
        ? `${airlineName(chosen)} destinations loaded. Choose where you would like to go.`
        : 'Choose a destination, or start with an airline, to see matching routes.';
    } else if (chosen && route.airlines[chosen]) {
      status.textContent = route.airlines[chosen];
    } else if (chosen) {
      status.textContent = `${airlineName(chosen)} does not list this route. Choose another destination or airline.`;
    } else {
      const list = Object.keys(route.airlines).map(airlineName).join(', ');
      status.textContent = list
        ? `Airlines on this route: ${list}.`
        : 'No supported airline for this route. Choose another destination or contact our travel team.';
    }

    button.disabled = !route || !chosen || !route.airlines[chosen];
  }

  destination.addEventListener('change', () => {
    fillAirlines(destination.value);
    updateStatus();
  });

  airline.addEventListener('change', () => {
    fillDestinations(airline.value);
    updateStatus();
  });

  if (origin) {
    origin.addEventListener('change', updateStatus);
  }

  document.querySelectorAll('[data-flight-destination]').forEach(link => {
    link.addEventListener('click', event => {
      event.preventDefault();
      airline.value = '';
      const searchForm = document.getElementById('flightSearch');
  if (searchForm) {
    searchForm.addEventListener('submit', () => {
      const label = select => select && select.selectedOptions[0]
        ? select.selectedOptions[0].textContent.trim() : '';
      const remember = (name, value) => {
        let field = searchForm.querySelector(`input[name="${name}"]`);
        if (!field) {
          field = document.createElement('input');
          field.type = 'hidden';
          field.name = name;
          searchForm.appendChild(field);
        }
        field.value = value;
      };
      remember('origin_label', label(origin));
      remember('destination_label', label(destination));
      remember('airline_label', label(airline));
    });
  }

  fillDestinations('');
      destination.value = link.dataset.flightDestination;
      fillAirlines(destination.value);
      updateStatus();
      document.getElementById('flight-search').scrollIntoView({ behavior: 'auto', block: 'center' });
      destination.focus({ preventScroll: true });
      history.replaceState(null, '', link.href);
    });
  });

  fillDestinations('');
  fillAirlines('');
  updateStatus();
})();
