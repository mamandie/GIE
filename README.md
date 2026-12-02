# GIE Opportunité d’Afrique

Site vitrine français : Next.js App Router, TypeScript, Tailwind CSS et Motion. Le site reste exporté en fichiers statiques ; le formulaire utilise un petit service PHP compatible avec un hébergement mutualisé disposant de PHP 8.1+, OpenSSL et d’un accès SMTP sortant.

## Développement

```sh
npm ci
composer install --working-dir=server/mail --no-dev
cp mail-config.example.php mail-config.local.php
npm run dev
```

## Vérification et livraison

```sh
npm run typecheck
npm run build
```

Le dossier `out/` contient le site, le service `api/contact.php` et ses dépendances PHP. Déployer son contenu à la racine web. Garder `mail-config.local.php` dans le dossier parent de cette racine, jamais dans `out/` ou `public/`. Le script SFTP peut créer ce fichier privé depuis le secret GitHub `MAIL_SMTP_PASSWORD`. Le choix du domaine et l’abonnement ne sont pas modifiés par ce projet.

## Formulaire et réception des e-mails

Tous les messages du formulaire sont envoyés à **gie.oasn@gmail.com**, destinataire fixé côté serveur. Les liens de contact des autres pages conduisent au même formulaire ; les liens `mailto:` ouvrent la messagerie du visiteur vers cette même adresse.

1. Dans le compte Google `gie.oasn@gmail.com`, activer la validation en deux étapes puis créer un [mot de passe d’application](https://support.google.com/mail/answer/185833?hl=fr).
2. Renseigner uniquement ce mot de passe d’application dans `smtp_password` du fichier privé `mail-config.local.php` créé à partir de l’exemple. Ne pas utiliser le mot de passe principal Google, ni le mettre dans une variable `NEXT_PUBLIC_`.
3. Lancer `npm run dev` : Next.js sert le site sur le port 3000 et PHP traite les messages sur le port local 3001. Si un ancien serveur Next.js était déjà lancé, l’arrêter puis le relancer avec cette commande.
4. En production, déposer `mail-config.local.php` **au-dessus** de la racine web. Exemple : site dans `www/` → configuration à côté de `www/` ; site dans `26kfape5xi/out/` → configuration dans `26kfape5xi/mail-config.local.php`. Vérifier que PHP s’exécute sur l’hébergement et que les connexions sortantes vers `smtp.gmail.com:465` sont autorisées. Aucun serveur Node.js n’est nécessaire en production.
5. Si le domaine change, adapter `allowed_origins` dans la configuration privée. Pour un fournisseur SMTP différent, modifier `smtp_host`, `smtp_port` (465 ou 587) et `smtp_user` ; le destinataire reste le compte du GIE.

Le service peut aussi lire `MAIL_SMTP_HOST`, `MAIL_SMTP_PORT`, `MAIL_SMTP_USER`, `MAIL_SMTP_PASSWORD` et `MAIL_ALLOWED_ORIGINS` (origines séparées par des virgules) depuis l’environnement PHP du serveur. Il ne lit pas les fichiers `.env` de Next.js.

### Configuration OVH depuis le navigateur GitHub

Dans le dépôt GitHub, ouvrir **Settings → Secrets and variables → Actions → New repository secret**. Créer `MAIL_SMTP_PASSWORD` avec uniquement le mot de passe d’application Google du compte `gie.oasn@gmail.com` (la valeur de `smtp_password` dans le fichier local, sans les guillemets). Ne pas le placer dans un fichier versionné.

Pousser ces modifications sur `prod`, puis lancer le workflow **Deploy to OVH (FTP)** depuis **Actions → Run workflow** en sélectionnant `prod` si nécessaire. Le déploiement écrit `26kfape5xi/mail-config.local.php` par SFTP avec les permissions `0600`, hors du dossier public `26kfape5xi/out/`. Il configure Gmail avec les valeurs par défaut du service. Quand le secret est fourni, il remplace la configuration mail distante ; sans secret, il conserve un fichier existant et refuse le déploiement s’il manque. Le fichier local et le secret ne sont jamais copiés dans `out/`.

Le mail est en français, avec un petit logo doré transparent centré dans un en-tête compact, le nom du GIE en doré, les coordonnées, l’organisation, l’objet, le message, la date de Dakar et un bouton de réponse. Le logo est embarqué dans le message pour fonctionner sans URL publique du site. Le champ `Reply-To` permet de répondre directement au visiteur. Les messages envoyés par un simple lien `mailto:` gardent la mise en forme choisie par le visiteur.

Le formulaire affiche un succès uniquement après acceptation du message par le serveur SMTP. Cette acceptation ne garantit pas le classement en boîte principale : vérifier aussi les courriers indésirables lors du premier essai. Aucun message n’est enregistré en JSON sur le site. La limitation à cinq tentatives par adresse IP sur quinze minutes utilise un fichier temporaire verrouillé, avec identifiants hachés et sans contenu de message. Elle est prévue pour cet hébergement unique.

```sh
npm run test:mail  # validation, HTML, MIME, destinataire, anti-spam et erreurs HTTP ; aucun mail envoyé
npm run mail:preview  # aperçu HTML local dans /tmp/gie-contact-email-preview.html
```

Après configuration, effectuer un envoi réel depuis `http://localhost:3000/#contact` et vérifier la réception dans Gmail. Un mot de passe SMTP absent produit une erreur explicite et ne simule pas un succès.

## Personnalisation

- `lib/content.ts` : domaines, actualités, coordonnées et réseaux officiels. Aucune actualité ni aucun partenaire fictif.
- `components/home.tsx` : sections et navigation.
- `app/globals.css` : palette et responsive. Thème sombre par défaut, préférence enregistrée localement.
- `public/hero.mp4` : vidéo fournie ; sur mobile et en réduction des animations, l’affiche prend le relais.
- Images extraites de la présentation client ; logo officiel fourni conservé. Confirmer les droits de diffusion avant le lancement public.

## Avant ouverture publique

1. Renseigner les coordonnées et les liens sociaux validés dans `lib/content.ts`.
2. Compléter les mentions légales et la politique de confidentialité (fenêtres dans `components/home.tsx`).
3. Configurer le SMTP privé et tester la réception réelle dans Gmail (voir ci-dessus). `NEXT_PUBLIC_CONTACT_ENDPOINT` vaut `/api/contact.php` par défaut et ne doit changer que pour un service externe compatible.
4. Adapter `metadataBase` dans `app/layout.tsx` au domaine final.

L’état vide des actualités constitue la septième section. La section « projets et initiatives » est absente conformément au brief le plus récent, même si l’ancien devis la mentionne.
