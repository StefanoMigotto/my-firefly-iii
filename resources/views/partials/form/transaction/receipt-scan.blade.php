{{-- "Scan receipt" panel of the create transaction form. Logic: js/pages/transactions/shared/receipt/receipt-scan.js --}}
@php($it = str_starts_with((string) __('config.html_language'), 'it'))
<div class="row mb-2">
    <div class="col">
        <div class="card receipt-scan">
            <div class="card-body">
                <input type="file" id="receipt_photo" class="d-none" accept="image/*" capture="environment"
                       @change="receiptFileChosen">

                {{-- no API key yet: provider and key are set in the preferences --}}
                <div style="display: none" x-show="receipt.loaded && !receipt.hasKey" class="mb-0">
                    <span class="text-muted">{{ $it ? 'Per scansionare gli scontrini scegli il servizio AI e inserisci la chiave API nelle preferenze.' : 'To scan receipts, choose the AI service and enter the API key in the preferences.' }}</span>
                    <a class="btn btn-outline-primary btn-sm ms-1" href="{{ route('preferences.index') }}#receipt-tab-pane">
                        <em class="bi bi-gear"></em> {{ $it ? 'Apri le preferenze' : 'Open preferences' }}
                    </a>
                </div>

                {{-- start: model choice and scan button --}}
                <div style="display: none" x-show="receipt.step === 'idle' && receipt.hasKey">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <div class="receipt-model flex-grow-1">
                            <label for="receipt_model" class="visually-hidden">{{ $it ? 'Modello AI' : 'AI model' }}</label>
                            <select id="receipt_model" class="form-select" x-model="receipt.model" @change="receiptModelChanged"
                                    x-bind:disabled="receipt.modelsLoading">
                                <template x-if="receipt.modelsLoading">
                                    <option value="">{{ $it ? 'Carico i modelli…' : 'Loading models…' }}</option>
                                </template>
                                <template x-for="model in receipt.models">
                                    <option :value="model.id" x-text="model.label" :selected="model.id === receipt.model"></option>
                                </template>
                            </select>
                        </div>
                        <span style="display: none" x-show="receipt.modelCost !== ''"
                              :class="{'badge': true, 'text-bg-success': !receipt.modelPaid, 'text-bg-warning': receipt.modelPaid}"
                              x-text="receipt.modelCost"></span>
                        <a class="btn btn-outline-secondary" href="{{ route('preferences.index') }}#receipt-tab-pane"
                           title="{{ $it ? 'Servizio e chiave API' : 'Service and API key' }}" aria-label="{{ $it ? 'Servizio e chiave API' : 'Service and API key' }}">
                            <em class="bi bi-gear"></em>
                        </a>
                    </div>
                    <template x-if="receipt.modelsError !== ''">
                        <div class="alert alert-danger py-2 mb-2" x-text="receipt.modelsError"></div>
                    </template>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-primary" @click="receiptPick" x-bind:disabled="receipt.modelsLoading">
                            <em class="bi bi-camera"></em>
                            {{ $it ? 'Scansiona scontrino' : 'Scan receipt' }}
                        </button>
                        <small class="text-muted">
                            {{ $it ? 'I dati personali vengono cercati e oscurati sul tuo server prima che la foto venga letta dall\'AI.' : 'Personal data is found and hidden on your own server before the photo is read by the AI.' }}
                        </small>
                    </div>
                </div>

                {{-- working --}}
                <div style="display: none" x-show="receipt.step === 'checking'">
                    <div class="d-flex align-items-center gap-2">
                        <div class="spinner-border spinner-border-sm" role="status"></div>
                        <span>{{ $it ? 'Cerco dati personali sulla foto…' : 'Looking for personal data on the photo…' }}</span>
                    </div>
                </div>
                <div style="display: none" x-show="receipt.step === 'scanning'">
                    <div class="d-flex align-items-center gap-2">
                        <div class="spinner-border spinner-border-sm" role="status"></div>
                        <span>{{ $it ? 'Leggo lo scontrino…' : 'Reading the receipt…' }}</span>
                    </div>
                </div>

                {{-- privacy check --}}
                <div style="display: none" x-show="receipt.step === 'review'">
                    <template x-if="!receipt.ocrAvailable">
                        <div class="alert alert-warning mb-2">
                            {{ $it ? 'Il controllo dei dati personali non è disponibile su questo server (Tesseract non è installato). Tocca le parti da nascondere o rifai la foto coprendole.' : 'The personal data check is not available on this server (Tesseract is not installed). Tap the parts to hide, or take the photo again with them covered.' }}
                        </div>
                    </template>
                    <template x-if="receipt.ocrAvailable && receipt.hasFindings">
                        <div class="alert alert-warning mb-2">
                            <strong>{{ $it ? 'Ho trovato dati personali, verranno oscurati:' : 'Personal data found, it will be hidden:' }}</strong>
                            <ul class="mb-0">
                                <template x-for="finding in receipt.findings">
                                    <li><span x-text="finding.label"></span> <code x-text="finding.text"></code></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                    <template x-if="receipt.ocrAvailable && !receipt.hasFindings">
                        <div class="alert alert-success mb-2">
                            {{ $it ? 'Nessun dato personale trovato.' : 'No personal data found.' }}
                        </div>
                    </template>
                    <p class="small text-muted mb-2">
                        {{ $it ? 'Solo questa versione, con le parti nere, viene inviata all\'AI. Tocca una parola per oscurarla o mostrarla.' : 'Only this version, with the black parts, is sent to the AI. Tap a word to hide or show it.' }}
                        <span style="display: none" x-show="receipt.hiddenCount > 0">({{ $it ? 'parole oscurate' : 'hidden words' }}: <span x-text="receipt.hiddenCount"></span>)</span>
                    </p>
                    <div class="receipt-preview mb-2">
                        <canvas id="receipt_preview" @click="receiptToggleWord"></canvas>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" @click="receiptConfirm">
                            <em class="bi bi-magic"></em>
                            <span style="display: none" x-show="receipt.hiddenCount > 0">{{ $it ? 'Oscura e compila' : 'Hide and fill in' }}</span>
                            <span style="display: none" x-show="receipt.hiddenCount === 0">{{ $it ? 'Compila il modulo' : 'Fill in the form' }}</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" @click="receiptRetake">
                            <em class="bi bi-arrow-repeat"></em>
                            {{ $it ? 'Rifai la foto' : 'Take it again' }}
                        </button>
                        <button type="button" class="btn btn-link text-muted" @click="receiptCancel">
                            {{ $it ? 'Annulla' : 'Cancel' }}
                        </button>
                    </div>
                </div>

                {{-- result --}}
                <div style="display: none" x-show="receipt.step === 'done'">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="text-success"><em class="bi bi-check-circle"></em> <span x-text="receipt.message"></span></span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="receiptRetake">
                            <em class="bi bi-camera"></em> {{ $it ? 'Altro scontrino' : 'Another receipt' }}
                        </button>
                    </div>
                </div>
                <div style="display: none" x-show="receipt.step === 'error'">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="text-danger"><em class="bi bi-exclamation-triangle"></em> <span x-text="receipt.message"></span></span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" @click="receiptRetake">
                                <em class="bi bi-camera"></em> {{ $it ? 'Riprova' : 'Try again' }}
                            </button>
                            <button type="button" class="btn btn-link btn-sm text-muted" @click="receiptCancel">{{ $it ? 'Chiudi' : 'Close' }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
