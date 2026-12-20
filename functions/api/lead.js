const ORIGIN = 'https://brightflytravels.com';
const UA = 'BrightFly-Pages/1.0';

function json(payload, status = 200) {
  return new Response(JSON.stringify(payload), {
    status,
    headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'Cache-Control': 'no-store'
    }
  });
}

const text = (value, max) => String(value ?? '').trim().slice(0, max);

export async function onRequestPost({ request }) {
  let body;
  try {
    body = await request.json();
  } catch {
    return json({ ok: false, error: 'Invalid request.' }, 400);
  }

  const name = text(body.name, 120);
  const email = text(body.email, 160);
  const phone = text(body.phone, 40);

  if (name.length < 2) return json({ ok: false, error: 'Please enter your full name.' }, 422);
  if (!/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(email)) {
    return json({ ok: false, error: 'Please enter a valid email address.' }, 422);
  }
  if (phone.replace(/\D/g, '').length < 6) {
    return json({ ok: false, error: 'Please enter a phone number we can reach you on.' }, 422);
  }
  if (!body.consent) {
    return json({ ok: false, error: 'Please tick the consent box so we can contact you.' }, 422);
  }

  const from = text(body.origin_label, 120);
  const to = text(body.destination_label, 120) || text(body.destination, 120);
  const airline = text(body.airline_label, 120);

  // The leads table has no origin/airline columns, so the route travels as a
  // single "from → to" destination value and the airline rides in the message.
  const route = from && to ? `${from} \u2192 ${to}` : (to || from);
  const offer = text(body.offer, 200);
  const message = [
    offer ? `Offer: ${offer}` : '',
    airline ? `Airline: ${airline}` : '',
    text(body.message, 4000)
  ].filter(Boolean).join('\n');

  // A session cookie plus a matching CSRF token are required by signup.php.
  const pageRes = await fetch(`${ORIGIN}/quote`, {
    headers: { 'User-Agent': UA, Accept: 'text/html' },
    redirect: 'follow'
  });
  const html = await pageRes.text();
  const token = html.match(/name="csrf"\s+value="([a-f0-9]{32,128})"/i);
  const cookie = (pageRes.headers.get('set-cookie') || '').split(';')[0];

  if (!token || !cookie) {
    return json({ ok: false, error: 'We could not reach our booking system. Please call or email us.' }, 502);
  }

  const form = new URLSearchParams({
    csrf: token[1],
    type: text(body.type, 20) || 'quote',
    name,
    email,
    phone,
    city: text(body.city, 120),
    destination: route.slice(0, 120),
    trip_type: text(body.trip_type, 40),
    travel_date: text(body.travel_date, 40),
    travellers: text(body.travellers, 40),
    budget: text(body.budget, 40),
    message: message.slice(0, 4000),
    consent: '1',
    form_started: String(Math.floor(Date.now() / 1000) - 10)
  });

  const res = await fetch(`${ORIGIN}/api/signup.php`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      Accept: 'application/json',
      Cookie: cookie,
      'User-Agent': UA
    },
    body: form.toString()
  });

  const data = await res.json().catch(() => null);
  if (!data) {
    return json({ ok: false, error: 'Unexpected response from our booking system.' }, 502);
  }
  return json(data, res.status);
}

export async function onRequest() {
  return json({ ok: false, error: 'Method not allowed.' }, 405);
}
