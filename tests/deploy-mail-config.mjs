import { test } from "node:test";
import assert from "node:assert/strict";
import { deployMailConfig } from "../scripts/deploy-mail-config.mjs";

test("La configuration reste hors du dossier public et préserve les caractères du secret", async () => {
  const password = "test'\\$\n\"password";
  let uploaded;
  let permissions;
  const sftp = {
    writeFile(remote, content, options, callback) {
      uploaded = { remote, content, options };
      callback(null);
    },
    chmod(remote, mode, callback) {
      permissions = { remote, mode };
      callback(null);
    },
  };
  await deployMailConfig(sftp, "26kfape5xi/out/", password);
  assert.equal(uploaded.remote, "26kfape5xi/mail-config.local.php");
  assert.equal(uploaded.options.mode, 0o600);
  assert.deepEqual(permissions, { remote: uploaded.remote, mode: 0o600 });
  assert.ok(!uploaded.content.includes(password));
  const encoded = uploaded.content.match(/base64_decode\('([A-Za-z0-9+/=]+)'\)/)?.[1];
  assert.ok(encoded);
  assert.equal(Buffer.from(encoded, "base64").toString("utf8"), password);
});

test("Sans secret, un fichier existant est conservé et un fichier absent bloque le déploiement", async () => {
  await deployMailConfig({ stat: (_, cb) => cb(null, { isFile: () => true }) }, "www", "");
  await assert.rejects(
    deployMailConfig({ stat: (_, cb) => cb(new Error("missing")) }, "www", ""),
    /MAIL_SMTP_PASSWORD/,
  );
});

test("Le déploiement refuse une racine qui exposerait la configuration", async () => {
  for (const target of [".", "/", "out/..", ".."]) {
    await assert.rejects(deployMailConfig({}, target, "test"), /sous-dossier/);
  }
});

test("Une erreur SFTP est remontée au workflow", async () => {
  await assert.rejects(deployMailConfig({
    writeFile: (_, __, ___, cb) => cb(new Error("SFTP write failed")),
  }, "www", "test"), /SFTP write failed/);
});
