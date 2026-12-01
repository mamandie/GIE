import { spawn } from "node:child_process";
import { createServer } from "node:net";
import { once } from "node:events";
import { test } from "node:test";
import assert from "node:assert/strict";

test("Le service PHP refuse les requêtes invalides et ne simule jamais un envoi", async () => {
  const socket = createServer().listen(0, "127.0.0.1");
  await once(socket, "listening");
  const { port } = socket.address();
  await new Promise((resolve) => socket.close(resolve));
  const php = spawn("php", ["-S", `127.0.0.1:${port}`, "-t", "public", "scripts/mail-router.php"], {
    stdio: "ignore",
    // Même si une configuration réelle existe : ces tests n’envoient jamais d’e-mail.
    env: { ...process.env, MAIL_SMTP_PASSWORD: "", MAIL_ALLOWED_ORIGINS: "http://localhost:3000" },
  });
  const endpoint = `http://127.0.0.1:${port}/api/contact.php`;
  try {
    let ready = false;
    for (let attempt = 0; attempt < 40; attempt++) {
      try { await fetch(endpoint); ready = true; break; }
      catch { await new Promise((resolve) => setTimeout(resolve, 50)); }
    }
    assert.ok(ready, "Le serveur PHP doit démarrer");
    const valid = { name: "Aminata Diop", email: "aminata@example.com", subject: "Devenir partenaire", message: "Bonjour, nous souhaitons collaborer.", consent: "on", website: "" };
    const post = (body, headers = {}) => fetch(endpoint, {
      method: "POST", headers: { "Content-Type": "application/json", Origin: "http://localhost:3000", ...headers }, body: typeof body === "string" ? body : JSON.stringify(body),
    });
    assert.equal((await fetch(endpoint)).status, 405);
    assert.equal((await post(valid, { Origin: "https://intrus.example" })).status, 403);
    assert.equal((await post(valid, { "Content-Type": "text/plain" })).status, 415);
    assert.equal((await post("{")).status, 422);
    assert.equal((await post({ ...valid, consent: false })).status, 422);
    assert.equal((await post({ ...valid, website: "spam.example" })).status, 422);
    assert.equal((await post({ ...valid, email: "incorrect" })).status, 422);
    assert.equal((await post(" ".repeat(32769))).status, 413);
    const unavailable = await post(valid);
    assert.equal(unavailable.status, 503);
    assert.equal((await unavailable.json()).ok, false);
    assert.equal((await fetch(endpoint, { method: "OPTIONS", headers: { Origin: "http://localhost:3000" } })).status, 204);
    assert.equal((await fetch(`http://127.0.0.1:${port}/api/_mail/composer.json`)).status, 404);
  } finally {
    php.kill("SIGTERM");
    await once(php, "exit");
  }
});
