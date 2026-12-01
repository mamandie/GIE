import { spawn } from "node:child_process";
import { fileURLToPath } from "node:url";

const root = fileURLToPath(new URL("../", import.meta.url));
const children = [];
let stopping = false;
function stop(code = 0) {
  if (stopping) return;
  stopping = true;
  for (const child of children) child.kill("SIGTERM");
  process.exitCode = code;
}
for (const signal of ["SIGINT", "SIGTERM"]) process.on(signal, () => stop());

const php = spawn("php", ["-S", "127.0.0.1:3001", "-t", "public", "scripts/mail-router.php"], { cwd: root, stdio: "inherit" });
children.push(php);
php.on("spawn", () => {
  const next = spawn(process.execPath, ["node_modules/next/dist/bin/next", "dev", "--hostname", "0.0.0.0", ...process.argv.slice(2)], { cwd: root, stdio: "inherit" });
  children.push(next);
  next.on("error", (error) => { console.error(error.message); stop(1); });
  next.on("exit", (code) => stop(code ?? 0));
});
php.on("error", () => { console.error("PHP 8.1+ est requis pour le formulaire de contact."); stop(1); });
php.on("exit", (code) => stop(code ?? 0));
