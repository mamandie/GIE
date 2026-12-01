import path from "node:path";

export async function deployMailConfig(sftp, target, password) {
  const normalizedTarget = path.posix.normalize(target);
  if ([".", "/", ".."].includes(normalizedTarget)) {
    throw new Error("Le site doit être dans un sous-dossier pour garder la configuration mail hors de la racine web.");
  }
  const remote = path.posix.join(path.posix.dirname(normalizedTarget), "mail-config.local.php");
  if (!password) {
    const configured = await new Promise((resolve) => {
      sftp.stat(remote, (error, stats) => resolve(!error && stats.isFile()));
    });
    if (!configured) {
      throw new Error("Ajoutez le secret GitHub MAIL_SMTP_PASSWORD pour configurer les e-mails sur OVH.");
    }
    return;
  }

  // Base64 évite toute interpolation PHP du secret ; ce n’est pas du chiffrement.
  const encoded = Buffer.from(password, "utf8").toString("base64");
  const content = `<?php\n// Configuration privée déposée par GitHub Actions.\nreturn ['smtp_password' => base64_decode('${encoded}')];\n`;
  await new Promise((resolve, reject) => {
    sftp.writeFile(remote, content, { encoding: "utf8", mode: 0o600 }, (error) => error ? reject(error) : resolve());
  });
  await new Promise((resolve, reject) => {
    sftp.chmod(remote, 0o600, (error) => error ? reject(error) : resolve());
  });
  console.log("Configuration SMTP privée installée hors de la racine web.");
}
