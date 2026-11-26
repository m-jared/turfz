// TC-18 / NFR-01: 20 virtual users running search and slot look-ups for 10 minutes.
// Pass criterion: p95 response time ≤ 2 s and no errors.
//
//   k6 run -e BASE_URL=https://your-domain tests/load/search_and_booking.js
//
// Booking itself needs a signed-in player; use the scripted concurrency test
// (php artisan turfz:concurrency-test) for the write path.
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const AREAS = ['Westlands', 'Kilimani', 'Kasarani', 'Madaraka', 'South B', 'Roysambu'];

export const options = {
  vus: 20,
  duration: __ENV.DURATION || '10m',
  thresholds: {
    http_req_duration: ['p(95)<2000'],
    http_req_failed: ['rate<0.01'],
  },
};

function dayOffset(n) {
  const d = new Date(Date.now() + n * 86400000);
  return d.toISOString().slice(0, 10);
}

export default function () {
  const area = AREAS[Math.floor(Math.random() * AREAS.length)];
  const date = dayOffset(1 + Math.floor(Math.random() * 6));
  const search = http.get(`${BASE}/api/arenas?area=${encodeURIComponent(area)}&date=${date}&time=18:00&max_price=5000`);
  check(search, { 'search 200': (r) => r.status === 200 });

  const results = search.json('data') || [];
  if (results.length) {
    const id = results[0].id;
    const slots = http.get(`${BASE}/api/arenas/${id}/slots?date=${date}`);
    check(slots, { 'slots 200': (r) => r.status === 200 });
    const page = http.get(`${BASE}/singleArena/${id}?date=${date}`);
    check(page, { 'turf page 200': (r) => r.status === 200 });
  }
  sleep(1);
}
