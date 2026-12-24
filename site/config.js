const DEMO = false; // true только для показа без сервера

const DOCTORS = {
  saya:   { name: "Сапаргалиева Сайа Куанышбековна",   ru: "Гинеколог, врач УЗИ", kz: "Гинеколог, УДЗ дәрігері",
            services: [["Приём гинеколога","Гинеколог қабылдауы"],["УЗИ","УДЗ"]] },
  indira: { name: "Сапаргалиева Индира Куанышбековна", ru: "Гастроэнтеролог", kz: "Гастроэнтеролог",
            services: [["Приём гастроэнтеролога","Гастроэнтеролог қабылдауы"]] }
};
// Выходные и праздничные дни (тот же список в config.php)
const CLOSED = ["2027-01-01","2027-01-07"];
const SLOTS = [...Array(16)].map((_, i) => String(10 + (i >> 1)).padStart(2, "0") + (i % 2 ? ":30" : ":00"));

async function api(action, body) {
  const r = await fetch("api.php?a=" + action, body && { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
  const data = await r.json();
  if (!r.ok) throw Object.assign(new Error(data.error), { status: r.status });
  return data;
}
// текущее время в Караганде (UTC+5)
const nowKz = () => new Date(Date.now() + 5 * 36e5).toISOString().slice(0, 16);
const workdays = n => [...Array(31)].map((_, i) => new Date(Date.parse(nowKz().slice(0, 10)) + i * 864e5))
  .filter(d => d.getUTCDay() % 6).map(d => d.toISOString().slice(0, 10)).filter(d => !CLOSED.includes(d)).slice(0, n);
