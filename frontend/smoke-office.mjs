import http from "node:http";
import assert from "node:assert/strict";
import next from "next";

const listen = server => new Promise(resolve => server.listen(0, "127.0.0.1", () =>
  resolve("http://127.0.0.1:" + server.address().port)));
let design = "classic";
let properties = "1";
let vehicles = "1";
const api = http.createServer((req, res) => {
  res.setHeader("Content-Type", "application/json");
  const settings = { design, enable_properties: properties, enable_vehicles: vehicles };
  res.end(JSON.stringify({ data: req.url === "/api/v1/site" ? { settings } : [] }));
});

process.env.API_URL = await listen(api);
process.env.PLATFORM_DOMAIN = "";
process.env.PLATFORM_PROXY_KEY = "";
const app = next({ dev: false });
const server = http.createServer(app.getRequestHandler());
try {
  await app.prepare();
  const base = await listen(server);
  const login = await fetch(base + "/login");
  assert.equal(login.status, 200);
  assert.match(await login.text(), /autocomplete="current-password"/i);
  const office = await fetch(base + "/office", { redirect: "manual" });
  assert.equal(office.headers.get("location"), "/login");
  for (const theme of ["classic", "modern", "luxury"]) {
    design = theme;
    properties = theme === "modern" ? "0" : "1";
    vehicles = theme === "luxury" ? "0" : "1";
    const response = await fetch(base + "/");
    assert.equal(response.status, 200);
    const html = (await response.text()).split("</main>")[0];
    assert.ok(html.includes('data-design="' + theme + '"'), theme);
    assert.equal(html.includes('id="hs-type"'), properties === "1");
    assert.equal(html.includes(">سيارات للبيع</button>"), vehicles === "1");
    console.log(theme, "passed");
  }
} finally {
  server.close();
  api.close();
  await app.close();
}
