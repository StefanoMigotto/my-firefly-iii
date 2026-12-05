/*
 * receipt-scan.js
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * "Scan receipt" for the create transaction form:
 *   1. the user takes a photo,
 *   2. this server reads it (Tesseract) and the browser marks personal data in black,
 *   3. the user checks the preview (tap a word to hide or show it) or takes the photo again,
 *   4. only the redacted copy goes to the AI provider, the answer fills the form,
 *   5. the redacted copy is added to the attachments of the transaction.
 * The methods below are mixed into the "create" Alpine component, so "this" is that component.
 */

import { api } from "../../../../boot/axios.js";
import { detectSensitive } from "./detect-sensitive.js";
import { canvasToJpeg, drawPreview, loadPhoto, redactedCopy, wordAt } from "./image-tools.js";

const TEXTS = {
    it: {
        tax_code: "Codice fiscale",
        card: "Numero di carta",
        iban: "IBAN",
        email: "Indirizzo e-mail",
        name: "Nome del cliente",
        loyalty: "Carta fedeltà",
        not_a_receipt: "La foto non sembra uno scontrino. Riprova con una foto più nitida.",
        failed: "Non sono riuscito a leggere lo scontrino.",
        photo_failed: "Non riesco ad aprire la foto.",
        filled: "Compilato dallo scontrino: ",
        split: "Divisione {n} compilata dallo scontrino: ",
        from_history: " Categoria, budget e conto presi dall'ultima spesa presso lo stesso esercente.",
        attached: " La foto oscurata è tra gli allegati.",
        check: " Controlla i campi prima di salvare.",
        replaced: " Il modello {from} è stato ritirato da Google: ho usato {to}, che da ora è il tuo modello.",
        free: "Gratis",
        paid: "A pagamento",
        unknown: "costo non noto",
        models_failed: "Non riesco a caricare i modelli.",
        choose_model: "Scegli un modello prima di scansionare.",
        fields: {
            description: "descrizione",
            amount: "importo",
            date: "data",
            destination: "esercente",
            category: "categoria",
            budget: "budget",
            source: "conto",
        },
    },
    en: {
        tax_code: "Tax code",
        card: "Card number",
        iban: "IBAN",
        email: "E-mail address",
        name: "Customer name",
        loyalty: "Loyalty card",
        not_a_receipt: "The photo does not look like a receipt. Try again with a sharper photo.",
        failed: "Could not read the receipt.",
        photo_failed: "Could not open the photo.",
        filled: "Filled in from the receipt: ",
        split: "Split {n} filled in from the receipt: ",
        from_history: " Category, budget and account come from your last payment to the same payee.",
        attached: " The redacted photo has been added to the attachments.",
        check: " Check the fields before saving.",
        replaced: " The model {from} was retired by the provider: {to} was used instead and is now your model.",
        free: "Free",
        paid: "Paid",
        unknown: "cost unknown",
        models_failed: "Could not load the models.",
        choose_model: "Choose a model before scanning.",
        fields: {
            description: "description",
            amount: "amount",
            date: "date",
            destination: "payee",
            category: "category",
            budget: "budget",
            source: "account",
        },
    },
};

function texts() {
    return String(document.documentElement.lang || "").toLowerCase().startsWith("it") ? TEXTS.it : TEXTS.en;
}

// canvases and word lists stay out of Alpine's reactive proxies.
// "split" is the split (tab) that was selected when the photo was taken: that one gets filled in.
let session = { source: null, words: [], hidden: new Set(), split: 0 };

function resetSession() {
    session = { source: null, words: [], hidden: new Set(), split: 0 };
}

/**
 * Index of the split whose tab is selected. Bootstrap keeps that in the DOM, not in the form data.
 */
function selectedSplit(count) {
    const tab = document.querySelector("#splitTabs button.nav-link.active[data-index]");
    const index = tab ? parseInt(tab.dataset.index, 10) : 0;
    return Number.isInteger(index) && index >= 0 && index < count ? index : 0;
}

function errorMessage(error, fallback) {
    const message = error && error.response && error.response.data ? error.response.data.message : null;
    return typeof message === "string" && "" !== message ? fallback + " (" + message + ")" : fallback;
}

export function receiptScanState() {
    return {
        step: "idle", // idle, checking, review, scanning, done, error
        message: "",
        ocrAvailable: true,
        findings: [],
        hiddenCount: 0,
        hasFindings: false,

        // AI service (set in the preferences) and model choice
        loaded: false,
        hasKey: false,
        models: [],
        modelsLoading: false,
        modelsError: "",
        model: "",
        modelCost: "",
        modelPaid: false,
    };
}

function costLabel(paid) {
    const labels = texts();
    if (true === paid) {
        return labels.paid;
    }
    return false === paid ? labels.free : labels.unknown;
}

export const receiptScanMethods = {
    receiptInit() {
        if (!document.getElementById("receipt_photo")) {
            return;
        }
        api.get("./api/v1/receipts/settings")
            .then((response) => {
                this.receiptUseSettings(response.data.data);
                this.receiptLoadModels();
            })
            .catch((error) => console.error("Receipt settings failed", error));
    },

    receiptUseSettings(summary) {
        const active = summary.providers.find((item) => item.id === summary.provider) || {};
        this.receipt.hasKey = "none" !== (active.key_source || "none");
        this.receipt.model = summary.model || "";
        this.receipt.loaded = true;
    },

    receiptLoadModels() {
        this.receipt.models = [];
        this.receipt.modelsError = "";
        if (!this.receipt.hasKey) {
            return;
        }
        this.receipt.modelsLoading = true;
        api.get("./api/v1/receipts/models")
            .then((response) => {
                this.receipt.models = response.data.data.map((model) => ({
                    id: model.id,
                    paid: model.paid,
                    label: model.name + " — " + costLabel(model.paid),
                }));
                const known = this.receipt.models.some((model) => model.id === this.receipt.model);
                if (!known) {
                    const free = this.receipt.models.find((model) => false === model.paid);
                    this.receipt.model = free ? free.id : this.receipt.models.length > 0 ? this.receipt.models[0].id : "";
                }
                this.receipt.modelsLoading = false;
                this.receiptModelChanged();
            })
            .catch((error) => {
                this.receipt.modelsLoading = false;
                this.receipt.modelsError = errorMessage(error, texts().models_failed);
            });
    },

    receiptModelChanged() {
        const model = this.receipt.models.find((item) => item.id === this.receipt.model);
        this.receipt.modelCost = model ? costLabel(model.paid) : "";
        this.receipt.modelPaid = model ? false !== model.paid : false;
    },

    receiptPick() {
        if ("" === this.receipt.model) {
            this.receipt.step = "error";
            this.receipt.message = texts().choose_model;
            return;
        }
        const input = document.getElementById("receipt_photo");
        if (input) {
            input.click();
        }
    },

    async receiptFileChosen(event) {
        const input = event.target;
        const file = input.files && input.files[0] ? input.files[0] : null;
        input.value = "";
        if (null === file) {
            return;
        }
        resetSession();
        session.split = selectedSplit(this.entries.length);
        this.receipt.step = "checking";
        this.receipt.message = "";
        try {
            session.source = await loadPhoto(file);
        } catch {
            this.receipt.step = "error";
            this.receipt.message = texts().photo_failed;
            return;
        }

        let lines = [];
        this.receipt.ocrAvailable = false;
        try {
            const photo = await canvasToJpeg(session.source);
            const response = await api.post("./api/v1/receipts/ocr", photo, {
                headers: { "Content-Type": "application/octet-stream" },
            });
            this.receipt.ocrAvailable = true === response.data.data.available;
            lines = response.data.data.lines || [];
        } catch (error) {
            console.error("Receipt OCR failed", error);
        }

        // flatten the words, but keep the line structure for detection.
        const index = [];
        lines.forEach((words, lineIndex) => {
            index[lineIndex] = [];
            words.forEach((word) => {
                index[lineIndex].push(session.words.length);
                session.words.push(word);
            });
        });
        const findings = detectSensitive(lines);
        findings.forEach((finding) => {
            finding.words.forEach(([lineIndex, wordIndex]) => session.hidden.add(index[lineIndex][wordIndex]));
        });

        const labels = texts();
        this.receipt.findings = findings.map((finding) => ({ label: labels[finding.type], text: finding.text }));
        this.receipt.hasFindings = findings.length > 0;
        this.receipt.hiddenCount = session.hidden.size;
        this.receipt.step = "review";
        this.receiptDraw();
    },

    receiptDraw() {
        const target = document.getElementById("receipt_preview");
        if (target && session.source) {
            drawPreview(target, session.source, session.words, session.hidden);
        }
    },

    receiptToggleWord(event) {
        const found = wordAt(event.currentTarget, event, session.words);
        if (found < 0) {
            return;
        }
        if (session.hidden.has(found)) {
            session.hidden.delete(found);
        } else {
            session.hidden.add(found);
        }
        this.receipt.hiddenCount = session.hidden.size;
        this.receiptDraw();
    },

    receiptRetake() {
        this.receiptCancel();
        this.receiptPick();
    },

    receiptCancel() {
        resetSession();
        this.receipt.step = "idle";
        this.receipt.message = "";
        this.receipt.findings = [];
        this.receipt.hasFindings = false;
        this.receipt.hiddenCount = 0;
    },

    async receiptConfirm() {
        if (!session.source) {
            return;
        }
        this.receipt.step = "scanning";
        const hidden = session.words.filter((word, index) => session.hidden.has(index));
        let photo;
        try {
            photo = await canvasToJpeg(redactedCopy(session.source, hidden));
        } catch {
            this.receipt.step = "error";
            this.receipt.message = texts().photo_failed;
            return;
        }

        let data;
        try {
            const response = await api.post("./api/v1/receipts/scan?model=" + encodeURIComponent(this.receipt.model), photo, {
                headers: { "Content-Type": "application/octet-stream" },
            });
            data = response.data.data;
        } catch (error) {
            this.receipt.step = "error";
            this.receipt.message = errorMessage(error, texts().failed);
            // a retired model: the server forgot it, reload the list so a working one is selected.
            if (error && error.response && 422 === error.response.status && this.receipt.message.includes("no longer available")) {
                this.receipt.model = "";
                this.receiptLoadModels();
            }
            return;
        }
        if (!data || false === data.is_receipt) {
            this.receipt.step = "error";
            this.receipt.message = texts().not_a_receipt;
            return;
        }

        const split = Math.min(session.split, this.entries.length - 1);
        const filled = this.receiptApply(data, split);
        const attached = this.receiptAttach(photo, split);
        const labels = texts();
        this.receipt.message =
            (this.entries.length > 1 ? labels.split.replace("{n}", String(split + 1)) : labels.filled) +
            filled.map((field) => labels.fields[field]).join(", ") +
            "." +
            (data.from_history ? labels.from_history : "") +
            (attached ? labels.attached : "") +
            (data.model_replaced
                ? labels.replaced.replace("{from}", data.model_replaced.from).replace("{to}", data.model_replaced.to)
                : "") +
            labels.check;
        if (data.model_replaced) {
            // the retired model is hidden from now on: reload the list with the new model selected.
            this.receipt.model = data.model_replaced.to;
            this.receiptLoadModels();
        }
        resetSession();
        this.receipt.step = "done";
    },

    /**
     * Puts the answer of the server into one split. Returns the names of the fields it filled.
     * Splits after the first share the date (and, for withdrawals, the source account) with the
     * first split: those fields are locked there, so they are left alone.
     */
    receiptApply(data, index = 0) {
        const entry = this.entries[index];
        const filled = [];
        if (data.description) {
            entry.description = data.description;
            filled.push("description");
        }
        if (data.amount) {
            entry.amount = data.amount;
            this.changedAmount(null); // recalculates the total shown in the split tabs
            filled.push("amount");
        }
        if (data.date && !entry.date_disabled) {
            entry.date = data.date;
            filled.push("date");
        }
        if (data.destination_name && true !== entry.destination_account.disabled) {
            entry.destination_account = data.destination_id
                ? {
                      id: data.destination_id,
                      name: data.destination_name,
                      alpine_name: data.destination_name,
                      type: "Expense account",
                  }
                : { name: data.destination_name, alpine_name: data.destination_name };
            filled.push("destination");
        }
        if (data.category_name) {
            entry.category_name = data.category_name;
            filled.push("category");
        }
        if (data.budget_id) {
            entry.budget_id = data.budget_id;
            filled.push("budget");
        }
        // keep an account the user already chose (or that came with the URL).
        if (0 === index && data.source_account_id && !entry.source_account.id) {
            this.loadAccountInto("source_account", data.source_account_id);
            filled.push("source");
        }
        this.detectTransactionType();
        if (index > 0) {
            this.disableSplitInputs(); // put the locks of the shared fields back
        }
        return filled;
    },

    /**
     * Adds the redacted photo to the attachment field of the split, if that field is enabled.
     */
    receiptAttach(photo, index = 0) {
        const input = document.getElementById("attachments_" + index);
        if (!input || typeof DataTransfer === "undefined") {
            return false;
        }
        const transfer = new DataTransfer();
        for (const existing of input.files) {
            transfer.items.add(existing);
        }
        const stamp = new Date().toISOString().slice(0, 19).replace(/[-:T]/g, "");
        transfer.items.add(new File([photo], "receipt-" + stamp + ".jpg", { type: "image/jpeg" }));
        input.files = transfer.files;
        return true;
    },
};
