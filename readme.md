<p align="center">
  <a href="https://firefly-iii.org/">
    <img src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/logo-small.png" alt="Firefly III" width="120" height="178">
  </a>
</p>
  <h1 align="center">Firefly III</h1>
  <p align="center">
    A free and open source personal finance manager<br>
    No AI, no cloud and privacy-friendly
    <br />
    <a href="https://demo.firefly-iii.org/"><strong>Visit the demo</strong></a>
<br />
<br />
    <a href="https://docs.firefly-iii.org/">Read the docs</a>
    ·
    <a href="https://github.com/firefly-iii/firefly-iii/releases/latest">Download the latest release</a>
    ·
    <a href="https://github.com/firefly-iii/firefly-iii/issues">Submit a bug</a>
    ·
    <a href="https://github.com/firefly-iii/firefly-iii/discussions">Ask a question</a>
    ·
    <a href="https://docs.firefly-iii.org/explanation/more-information/donations/#donations">🙏 Donate</a>
  </p>

> [!NOTE]
> **Questo è un fork personale di [Firefly III](https://github.com/firefly-iii/firefly-iii)** con una nuova interfaccia in stile [shadcn/ui](https://ui.shadcn.com), un'usabilità migliorata da smartphone e la [scansione degli scontrini](#-scansione-scontrini-con-ai) che compila da sola le spese.
> Le modifiche sono nel branch [`feature/shadcn-restyle`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle). Dopo questa sezione trovi il README originale del progetto.
> Per installarlo o aggiornarlo sul server vedi [Installazione e aggiornamento sul server](#installazione-e-aggiornamento-sul-server).

## ✨ Nuova interfaccia: restyle shadcn + mobile

<p align="center">
  <img src=".github/assets/img/restyle/desktop-dashboard-light.png" alt="Dashboard desktop, tema chiaro" width="100%">
</p>

<table>
  <tr>
    <td width="50%"><img src=".github/assets/img/restyle/desktop-dashboard-dark.png" alt="Dashboard desktop, tema scuro"></td>
    <td width="50%"><img src=".github/assets/img/restyle/desktop-transactions-light.png" alt="Lista transazioni desktop"></td>
  </tr>
  <tr>
    <td align="center"><sub>Dashboard · tema scuro</sub></td>
    <td align="center"><sub>Transazioni · tutte le colonne da tablet in su</sub></td>
  </tr>
</table>

### Da smartphone

<p align="center">
  <img src=".github/assets/img/restyle/mobile-dashboard-light.png" alt="Dashboard smartphone, tema chiaro" width="240">
  &nbsp;
  <img src=".github/assets/img/restyle/mobile-transactions-light.png" alt="Transazioni smartphone" width="240">
  &nbsp;
  <img src=".github/assets/img/restyle/mobile-dashboard-dark.png" alt="Dashboard smartphone, tema scuro" width="240">
</p>

<sub>Gli screenshot usano dati di esempio.</sub>

### Cosa cambia

**Stile (shadcn/ui)**
- Nuovi design token per tema chiaro e scuro (palette zinc + blu Firefly `#1e6581`), font **Inter**, bordi sottili, angoli arrotondati e ombre leggere.
- Restyling di pulsanti, card, campi, tabelle, menu a tendina, modali, schede (diventano un controllo a segmenti), badge, paginazione, barre di avanzamento, autocomplete, calendario e tour guidato.
- Menu laterale più pulito con ricerca integrata, header fisso con sfondo sfocato, pagina di login rinnovata.

**Dashboard**
- Card dei numeri chiave con titolo, icona, valore e nota.
- Saldi dei conti con area sfumata e **spese per categoria** in un grafico a ciambella con totale al centro e legenda (importo e percentuale).
- **Entrate e uscite degli ultimi 6 mesi** con barre arrotondate.
- **Budget come barre di avanzamento** (speso / previsto, rimanente, eccesso in rosso).
- Ultime transazioni per conto, abbonamenti e salvadanai.

**Grafici "smooth" in tutto il sito**
- Tutti i grafici usano **Chart.js 4**: le pagine dei conti, dei budget, delle categorie e dei report passano da Chart.js 2.7.
- Curve morbide con area sfumata, punti visibili solo al passaggio del mouse, griglia tratteggiata, tooltip in stile card, barre arrotondate, ciambelle al posto delle torte. Palette unica, anche in tema scuro.

**Usabilità da smartphone**
- **Barra di navigazione in basso** (Dashboard, Transazioni, **+ Nuova**, Budget, Altro) e menu laterale a scomparsa.
- **Liste transazioni a schede**: descrizione, data e conti sotto, importo in evidenza; le colonne secondarie compaiono da tablet in su.
- Campi da 16px (niente zoom automatico su iOS), tastierino decimale per gli importi, aree di tocco più grandi.
- **Pulsante Salva fisso in basso** nel modulo delle transazioni.
- Modali come "bottom sheet", calendario a un mese, numeri chiave in griglia 2×2.

### File principali

| Cosa | Dove |
|---|---|
| Tema (token, componenti, layout, mobile, dashboard) | [`resources/assets/v3/sass/theme/`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle/resources/assets/v3/sass/theme) |
| Layout, barra in basso, menu laterale | [`resources/views/layout/v3/session.blade.php`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/resources/views/layout/v3/session.blade.php), [`resources/views/components/layout/`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle/resources/views/components/layout) |
| Dashboard | [`resources/views/index.blade.php`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/resources/views/index.blade.php), [`resources/assets/v3/js/pages/dashboard/`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle/resources/assets/v3/js/pages/dashboard) |
| Grafici della dashboard (Chart.js 4) | [`resources/assets/v3/js/shared/draw-chart.js`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/resources/assets/v3/js/shared/draw-chart.js) |
| Grafici delle altre pagine (Chart.js 4) | [`public/v1/js/ff/charts.js`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/public/v1/js/ff/charts.js), [`public/v1/js/ff/charts.defaults.js`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/public/v1/js/ff/charts.defaults.js) |

## 🧾 Scansione scontrini con AI

Quando registri una spesa, il pulsante **Scansiona scontrino** legge la foto dello scontrino e compila il modulo: descrizione, importo, data, esercente, categoria e budget. Da smartphone apre direttamente la fotocamera. Niente viene salvato in automatico: controlli i campi e salvi tu.

**Come funziona**
1. Scatti la foto (o la scegli dalla galleria).
2. **Controllo privacy sul tuo server**: la foto viene letta con [Tesseract](https://github.com/tesseract-ocr/tesseract), un OCR locale, e il browser oscura in nero i dati personali: codice fiscale, numeri di carta (anche mascherati come `****1234`), IBAN, e-mail, nome del cliente e numero della carta fedeltà.
3. Vedi l'anteprima con l'elenco di cosa verrà nascosto. **Tocchi una parola** per oscurarla o mostrarla, oppure rifai la foto.
4. Solo la **versione oscurata** viene inviata al servizio AI, che restituisce i campi. Categoria, budget ed esercente vengono scelti **solo tra i tuoi**, mai inventati.
5. Se hai già pagato lo stesso esercente, descrizione, categoria, budget e conto vengono presi **dall'ultima spesa fatta lì**.
6. La foto oscurata viene aggiunta agli allegati della transazione (se il campo allegati è attivo nelle preferenze).

**Servizio, chiave e modello**
- Si usa **Google Gemini** (ha un piano gratuito) oppure **OpenAI** (a consumo, pochi decimi di centesimo a scontrino). Nessun abbonamento.
- Servizio e **chiave API** si impostano da **Preferenze → Scontrini AI**. La chiave viene verificata con il servizio prima di essere salvata, è **cifrata nel database** e non viene più mostrata: si vedono solo le ultime 4 cifre.
- Il **modello** si sceglie ogni volta nel modulo da un menu a tendina con l'elenco aggiornato del servizio, con l'etichetta **Gratis**, **A pagamento** o **costo non noto**. In cima ci sono i modelli gratuiti più recenti.
- Se il servizio ritira un modello, la scansione **riprova da sola** con il modello che il servizio suggerisce e quello ritirato sparisce dal menu.

> [!NOTE]
> Con il piano gratuito di Gemini, Google può usare i dati inviati per migliorare i propri modelli: per questo la foto viene sempre oscurata prima. Le etichette Gratis/A pagamento seguono i listini di dicembre 2026; si aggiornano in [`config/receipts.php`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/config/receipts.php) (`pricing`).

**Requisito sul server:** Tesseract con la lingua italiana.
```bash
apt install tesseract-ocr tesseract-ocr-ita
```
Senza Tesseract la scansione funziona lo stesso, ma il controllo automatico dei dati personali non è disponibile: il modulo lo segnala e puoi oscurare a mano toccando le parole. Lo script di aggiornamento avvisa se manca.

Variabili facoltative nel `.env` (valgono per gli utenti che non impostano nulla nelle preferenze):

| Variabile | A cosa serve |
|---|---|
| `RECEIPT_SCAN_ENABLED` | `false` nasconde la funzione a tutti |
| `RECEIPT_SCAN_PROVIDER` | servizio predefinito: `gemini` o `openai` |
| `RECEIPT_SCAN_GEMINI_KEY`, `RECEIPT_SCAN_OPENAI_KEY` | chiave condivisa dal server |
| `RECEIPT_SCAN_TESSERACT` | percorso di Tesseract, se non è nel `PATH` |

**File principali**

| Cosa | Dove |
|---|---|
| API (controllo privacy, scansione, modelli) | [`app/Api/V1/Controllers/Receipt/ReceiptController.php`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/app/Api/V1/Controllers/Receipt/ReceiptController.php) |
| OCR, servizi AI, impostazioni per utente | [`app/Support/Receipts/`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle/app/Support/Receipts) |
| Riconoscimento dei dati personali, oscuramento, pannello | [`resources/assets/v3/js/pages/transactions/shared/receipt/`](https://github.com/StefanoMigotto/my-firefly-iii/tree/feature/shadcn-restyle/resources/assets/v3/js/pages/transactions/shared/receipt) |
| Pannello nel modulo e scheda nelle preferenze | [`receipt-scan.blade.php` (modulo)](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/resources/views/partials/form/transaction/receipt-scan.blade.php), [`receipt-scan.blade.php` (preferenze)](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/resources/views/preferences/receipt-scan.blade.php) |

## Installazione e aggiornamento sul server

Il fork è allineato a **Firefly III 6.7.15**. Sul server ci sono **due cartelle con ruoli diversi**: non vanno confuse.

| Cartella | Cos'è | Chi la modifica |
|---|---|---|
| `~/my-firefly-iii` | Il **clone git** di questo repository (sorgenti del fork) | Solo `git pull`, fatto dallo script. Non modificarla a mano. |
| `/opt/firefly` | L'**installazione** che il web server usa davvero, con `.env` (configurazione) e `storage` (file caricati, log) | Solo lo script di aggiornamento. Non è un repository git. |

Lo script [`deploy/update-server.sh`](https://github.com/StefanoMigotto/my-firefly-iii/blob/feature/shadcn-restyle/deploy/update-server.sh) costruisce l'installazione a strati:

1. scarica la **release ufficiale** della stessa versione (checksum verificato, tenuta in cache). Contiene file che non sono in git: le traduzioni di tutte le lingue, quelle del frontend e le librerie PHP;
2. ci mette sopra il **codice del fork**, con il frontend compilato dai sorgenti;
3. copia il risultato in `/opt/firefly` **senza toccare `.env` e `storage`**, aggiorna il database, svuota le cache, sistema i permessi e riavvia il web server.

Prima di copiare, fa un backup di `/opt/firefly` in `/opt/firefly-backups/`. Il database non è incluso: per quello usa il backup del container o della VM.

**Requisiti sul server:** `git`, `php`, `npm` (Node.js 20 o superiore), `rsync`, `curl` e, per la scansione degli scontrini, `tesseract-ocr` con `tesseract-ocr-ita`.

**Prima installazione del clone** (una volta sola):
```bash
cd ~ && git clone https://github.com/StefanoMigotto/my-firefly-iii.git && cd my-firefly-iii && git checkout feature/shadcn-restyle
```

**Ogni aggiornamento** (come `root` nel container):
```bash
bash ~/my-firefly-iii/deploy/update-server.sh
```

Se l'installazione non è in `/opt/firefly` o vuoi un altro branch:
```bash
APP_DIR=/var/www/firefly BRANCH=main bash ~/my-firefly-iii/deploy/update-server.sh
```

Dopo l'aggiornamento ricarica la pagina con **Ctrl+F5**. Se vedi etichette come `firefly.xxx` o date "(DATE ERROR)", cancella i dati del sito nel browser: le traduzioni restano in cache lì.

> [!WARNING]
> Non usare l'aggiornamento automatico degli script Proxmox (comando `update`) o il `docker pull` dell'immagine ufficiale: installano Firefly senza il restyle. Per passare a una nuova versione, prima si allinea il fork alla release ufficiale, poi si lancia lo script.

---

## Welcome to Firefly III 🥳

"Firefly III" is a (self-hosted) manager for your personal finances. It can help you keep track of your expenses and income, so you can spend less and save more. Firefly III supports the use of budgets, categories and tags. Using a bunch of tools, you can import data. It also has many neat financial reports available.

Firefly III should give you **insight** into and **control** over your finances. Money should be useful, not scary. You should be able to _see_ where it is going, to _feel_ your expenses and to... wow, I'm going overboard with this aren't I?

But you get the idea: this is your money. These are your expenses. Stop them from controlling you. I built this tool because I started to dislike money. Having money, not having money, paying bills with money, you get the idea. But no more. I want to feel "safe", whatever my balance is. And I hope this tool can help you. I know it helps me.

---

<p>
<img style="margin-right:5px; margin-bottom:2px;" align="left" src=".github/assets/img/europe.png" alt="Flag of Europe" height="50"> Billionaires and fascists are breaking democracies and international alliances. Their profits are costing us our safety. (Digital) sovereignty is more important than ever. <strong>Firefly III</strong> is free open source software and originates from, and lives in the European Union (🇳🇱). Support your local software developer for a free and open society.
</p>

---

[![Packagist][packagist-shield]][packagist-url]
[![License][license-shield]][license-url]
[![Stargazers][stars-shield]][stars-url]
[![Donate][donate-shield]][donate-url]

## Important information

If you don't feel like skipping to the end, here are several ways to run and/or install Firefly III.

- There is a [demo site](https://demo.firefly-iii.org) with an example financial administration already present.
- You can [install it on your server](https://docs.firefly-iii.org/how-to/firefly-iii/installation/self-managed/).
- You can [run it using Docker](https://docs.firefly-iii.org/how-to/firefly-iii/installation/docker/).
- You can [deploy via Kubernetes](https://firefly-iii.github.io/kubernetes/).

Commercial options also exist. First, some sponsored options:

- [Hostinger](https://www.hostg.xyz/aff_c?offer_id=815&aff_id=243699&url_id=6810)
- [PikaPods](https://www.pikapods.com/pods?run=firefly-iii)

Both are excellent choices for affordable and safe Firefly III hosting. If you use any of their paid options a small reward is paid to the developer of Firefly III.

Other options are available as well. These are not sponsored, but they do support the development of Firefly III.

- You can [install it on LumaDock](https://lumadock.com/vps-hosting/firefly-iii). This is a paid service and includes the data importer as well. 
- You can [install it using Softaculous](https://www.softaculous.com/softaculous/apps/others/Firefly_III).
- You can [install it using AMPPS](https://www.ampps.com/).
- You can [install it on Cloudron](https://cloudron.io/store/org.fireflyiii.cloudronapp.html).
- You can [install it on Lando](https://gist.github.com/ArtisKrumins/ccb24f31d6d4872b57e7c9343a9d1bf0).
- You can [install it on Yunohost](https://github.com/YunoHost-Apps/firefly-iii).

## Why Firefly III?

Personal financial management is pretty difficult, and everybody has their own approach to it. Some people make budgets, other people limit their cash flow by throwing away their credit cards, others try to increase their current cashflow. There are tons of ways to save and earn money. Firefly III works on the principle that if you know where your money is going, you can stop it from going there.

By keeping track of your expenses and your income you can budget accordingly and save money. Stop living from paycheck to paycheck but give yourself the financial wiggle room you need.

You can read more about the purpose of Firefly III in the [documentation](https://docs.firefly-iii.org/explanation/firefly-iii/about/introduction/).

## Is Firefly III for me?

This application is for people who want to track their finances, keep an eye on their money **without having to upload their financial records to the cloud**. Of course you still can, but you don't have to. It will work for you if you're a bit tech-savvy, you like open source software, and you don't mind tinkering with (self-hosted) servers.

## Sponsors and support

<p align="center">
<a href='https://ko-fi.com/Q5Q5R4SH1' target='_blank'><img height='36' style='border:0px;height:36px;' src='https://storage.ko-fi.com/cdn/kofi6.png?v=6' border='0' alt='Buy Me a Coffee at ko-fi.com' /></a>
</p>

Firefly III is a side gig. With your sponsorship or support, I can spend more time on Firefly III. So, if you like Firefly III, and if it helps you save lots of money, why not send me a dime for every dollar saved! 🥳

OK, that was a joke. But for real, when you feel Firefly III made your life better, please consider contributing as a sponsor. Please check out my [Patreon](https://www.patreon.com/jc5) and [GitHub Sponsors](https://github.com/sponsors/JC5) page for more information. You can also [buy me a ☕️ coffee at ko-fi.com](https://ko-fi.com/Q5Q5R4SH1) or send something my way using [Liberapay](https://liberapay.com/JC5). Thank you for your consideration.

### Sponsorships

Firefly III is sponsored by TestMu AI. Their support allows me to test Firefly III more easily and introduce even fewer bugs with every release.

Browser testing via TestMu AI:

<a href="https://www.testmuai.com/?utm_source=fireflyiii&utm_medium=sponsor" target="_blank">
<img src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/testmu.png" alt="TestMu AI" style="vertical-align: middle;" width="250" />
</a>

Firefly III is also sponsored by [Hostinger](https://www.hostg.xyz/aff_c?offer_id=815&aff_id=243699&url_id=6810) and [PikaPods](https://www.pikapods.com/pods?run=firefly-iii) with a kickback program that pays me a small amount for every new customer that signs up for their hosting services. Consider using them if you do not want to self-host Firefly III.

## Do you need help, or do you want to get in touch?

Do you want to contact me? You can email me at [james@firefly-iii.org](mailto:james@firefly-iii.org) or get in touch through one of the following support channels:

- [GitHub Discussions](https://github.com/firefly-iii/firefly-iii/discussions/) for questions and support
- [Gitter.im](https://gitter.im/firefly-iii/firefly-iii) for a good chat and a quick answer
- [GitHub Issues](https://github.com/firefly-iii/firefly-iii/issues) for bugs and issues
- <a rel="me" href="https://fosstodon.org/@ff3">Mastodon</a> for news and updates

<!-- END OF HELP TEXT -->

## Features

Firefly III is pretty feature packed. Some important stuff first:

- It is completely self-hosted and isolated, and will never contact external servers until you explicitly tell it to.
- It features a REST JSON API that covers almost every part of Firefly III.

The most exciting features are:

- Create [recurring transactions to manage your money](https://docs.firefly-iii.org/explanation/financial-concepts/recurring/).
- [Rule based transaction handling](https://docs.firefly-iii.org/how-to/firefly-iii/features/rules/) with the ability to create your own rules.

Then the things that make you go "yeah OK, makes sense".

- A [double-entry](https://en.wikipedia.org/wiki/Double-entry_bookkeeping_system) bookkeeping system.
- Save towards a goal using [piggy banks](https://docs.firefly-iii.org/explanation/financial-concepts/piggy-banks/).
- View [income and expense reports](https://docs.firefly-iii.org/how-to/firefly-iii/finances/reports/).

And the things you would hope for but not expect:

- 2 factor authentication for extra security 🔒.
- Supports [any currency you want](https://docs.firefly-iii.org/how-to/firefly-iii/features/currencies/).
- There is a [Docker image](https://docs.firefly-iii.org/how-to/firefly-iii/installation/docker/).

And to organise everything:

- Clear views that should show you how you're doing.
- Easy navigation through your records.
- Lots of charts because we all love them.

Many more features are listed in the [documentation](https://docs.firefly-iii.org/explanation/firefly-iii/about/introduction/).

<!-- END OF SPONSOR TEXT -->

## The Firefly III eco-system

Several users have built pretty awesome stuff around the Firefly III API. [Check out these tools in the documentation](https://docs.firefly-iii.org/references/firefly-iii/third-parties/apps/).

## Contributing

You can contact me at [james@firefly-iii.org](mailto:james@firefly-iii.org), you may open an issue in the [main repository](https://github.com/firefly-iii/firefly-iii) or contact me through [gitter](https://gitter.im/firefly-iii/firefly-iii) and [Mastodon](https://fosstodon.org/@ff3) Of course, there are some [contributing guidelines](https://docs.firefly-iii.org/explanation/support/#contributing-code) and a [code of conduct](https://github.com/firefly-iii/firefly-iii/blob/main/.github/code_of_conduct.md), which I invite you to check out. I can always use your help [squashing bugs](https://docs.firefly-iii.org/explanation/support/), thinking about [new features](https://docs.firefly-iii.org/explanation/support/) or [translating Firefly III](https://docs.firefly-iii.org/how-to/firefly-iii/development/translations/) into other languages. There is also a [security policy](https://github.com/firefly-iii/firefly-iii/security/policy).

## License

This work [is licensed](https://github.com/firefly-iii/firefly-iii/blob/main/LICENSE) under the [GNU Affero General Public License v3](https://www.gnu.org/licenses/agpl-3.0.html).

## Acknowledgements

Over time, [many people have contributed to Firefly III](https://github.com/firefly-iii/firefly-iii/blob/main/THANKS.md). I'm grateful for their support and code contributions.

The Firefly III logo is made by the excellent Cherie Woo.

<!--

<p>
<img align="left" src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/europe.png" alt="Flag of Europe" height="50"> Billionaires and fascists are breaking democracies and international alliances. Their profits are costing us our safety. (Digital) sovereignty is more important than ever. <strong>Firefly III</strong> is free open source software and originates from, and lives in the European Union (🇳🇱). Support your local software developer for a free and open society.
</p>

<p align="center">
	<img src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/imac-complete.png" alt="Firefly III on iMac" />
</p>


<p align="center">
  <img src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/ipad-complete.png" alt="Firefly III on iPad" width="600">
</p>


<img src="https://raw.githubusercontent.com/firefly-iii/firefly-iii/develop/.github/assets/img/iphone-complete.png" alt="Firefly III on iPhone" align="left" width="250">

-->

<!-- HELP TEXT -->

[packagist-shield]: https://img.shields.io/packagist/v/grumpydictator/firefly-iii.svg?style=flat-square
[packagist-url]: https://packagist.org/packages/grumpydictator/firefly-iii
[license-shield]: https://img.shields.io/github/license/firefly-iii/firefly-iii.svg?style=flat-square
[license-url]: https://www.gnu.org/licenses/agpl-3.0.html
[stars-shield]: https://img.shields.io/github/stars/firefly-iii/firefly-iii.svg?style=flat-square
[stars-url]: https://github.com/firefly-iii/firefly-iii/stargazers
[donate-shield]: https://img.shields.io/badge/donate-%24%20%E2%82%AC-brightgreen?style=flat-square
[donate-url]: #support-the-development-of-firefly-iii
[build-shield]: https://api.travis-ci.com/firefly-iii/firefly-iii.svg?branch=master
[build-url]: https://travis-ci.com/github/firefly-iii/firefly-iii
[sc-gate-shield]: https://sonarcloud.io/api/project_badges/measure?project=firefly-iii_firefly-iii&metric=alert_status
[sc-bugs-shield]: https://sonarcloud.io/api/project_badges/measure?project=firefly-iii_firefly-iii&metric=bugs
[sc-smells-shield]: https://sonarcloud.io/api/project_badges/measure?project=firefly-iii_firefly-iii&metric=code_smells
[sc-vuln-shield]: https://sonarcloud.io/api/project_badges/measure?project=firefly-iii_firefly-iii&metric=vulnerabilities
[sc-project-url]: https://sonarcloud.io/dashboard?id=firefly-iii_firefly-iii
[bp-badge]: https://bestpractices.coreinfrastructure.org/projects/6335/badge
[bp-url]: https://bestpractices.coreinfrastructure.org/projects/6335

A final note: This readme was written entirely without the use of LLMs or other artificial text generators. All spelling errors and other mistakes are therefor my own fault.
