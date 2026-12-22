import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 20,
  duration: '1m',
  thresholds: { http_req_duration: ['p(95)<500'], http_req_failed: ['rate<0.01'] },
};

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const PARAMS = { headers: { Accept: 'application/json' } };

export function setup() {
  const res = http.get(`${BASE}/api/v1/events?per_page=1`, PARAMS);
  return { eventId: res.json('data.0.id') };
}

export default function (data) {
  const list = http.get(`${BASE}/api/v1/events?filter[city]=Abidjan&sort=price`, PARAMS);
  check(list, { 'liste filtrée : statut 200': (r) => r.status === 200 });

  const detail = http.get(`${BASE}/api/v1/events/${data.eventId}`, PARAMS);
  check(detail, { 'détail : statut 200': (r) => r.status === 200 });

  sleep(1);
}
