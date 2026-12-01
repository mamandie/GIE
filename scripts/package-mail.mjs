import { cp, access } from "node:fs/promises";

try {
  await access(new URL("../server/mail/vendor/autoload.php", import.meta.url));
} catch {
  throw new Error("Exécutez composer install --working-dir=server/mail --no-dev avant de construire le site.");
}
await cp(new URL("../server/mail/", import.meta.url), new URL("../out/api/_mail/", import.meta.url), { recursive: true });
console.log("Service PHP et modèle d’e-mail inclus dans out/api/. La configuration privée reste hors de out/.");
