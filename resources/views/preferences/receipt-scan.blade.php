{{-- Preferences tab: AI service and API keys for scanning receipts. Saved by PreferencesController::saveReceiptSettings() --}}
@php($it = str_starts_with((string) __('config.html_language'), 'it'))
<div class="tab-pane fade" id="receipt-tab-pane" role="tabpanel" aria-labelledby="receipt-tab" tabindex="0">
    <div class="row">
        <div class="col-lg-6 col-md-12 pt-1">
            <div class="card mb-2">
                <div class="card-header">
                    <h3 class="card-title">{{ $it ? 'Servizio AI per gli scontrini' : 'AI service for receipts' }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        {{ $it
                            ? 'Usato dal pulsante "Scansiona scontrino" quando crei una transazione. Prima dell\'invio la foto viene letta sul tuo server e i dati personali vengono oscurati: al servizio arriva solo la versione oscurata. Il modello si sceglie ogni volta nel modulo.'
                            : 'Used by the "Scan receipt" button when you create a transaction. Before anything is sent, the photo is read on your own server and personal data is hidden: the service only gets the redacted version. You choose the model each time in the form.' }}
                    </p>
                    <label for="receipt_provider" class="form-label">{{ $it ? 'Servizio in uso' : 'Service in use' }}</label>
                    <select class="form-select" id="receipt_provider" name="receipt_provider">
                        @foreach($receiptScan['providers'] as $provider)
                            <option value="{{ $provider['id'] }}" @if($provider['id'] === $receiptScan['provider']) selected @endif>
                                {{ $provider['name'] }}{{ 'none' === $provider['key_source'] ? ($it ? ' (nessuna chiave)' : ' (no key)') : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-md-12 pt-1">
            @foreach($receiptScan['providers'] as $provider)
                <div class="card mb-2">
                    <div class="card-header">
                        <h3 class="card-title">{{ $it ? 'Chiave API' : 'API key' }} {{ $provider['name'] }}</h3>
                    </div>
                    <div class="card-body">
                        <p class="small mb-2">
                            @if('user' === $provider['key_source'])
                                <span class="badge text-bg-success">{{ $it ? 'Salvata' : 'Saved' }}</span>
                                {{ $it ? 'Chiave salvata in modo cifrato:' : 'Key stored encrypted:' }} <code>{{ $provider['key_hint'] }}</code>
                            @elseif('server' === $provider['key_source'])
                                <span class="badge text-bg-secondary">.env</span>
                                {{ $it ? 'In uso la chiave del file .env del server:' : 'Using the key from the server .env file:' }} <code>{{ $provider['key_hint'] }}</code>
                            @else
                                <span class="badge text-bg-warning">{{ $it ? 'Mancante' : 'Missing' }}</span>
                                {{ $it ? 'Nessuna chiave.' : 'No key.' }}
                            @endif
                        </p>
                        <label for="receipt_key_{{ $provider['id'] }}" class="visually-hidden">{{ $it ? 'Nuova chiave API' : 'New API key' }}</label>
                        <input type="password" class="form-control" id="receipt_key_{{ $provider['id'] }}" name="receipt_key_{{ $provider['id'] }}"
                               autocomplete="new-password" spellcheck="false"
                               placeholder="{{ 'none' === $provider['key_source'] ? ($it ? 'Incolla qui la chiave' : 'Paste the key here') : ($it ? 'Nuova chiave (lascia vuoto per tenere quella attuale)' : 'New key (leave empty to keep the current one)') }}">
                        <div class="form-text">
                            {{ $it ? 'La chiave viene verificata con il servizio prima di essere salvata.' : 'The key is checked with the service before it is saved.' }}
                            <a href="{{ $provider['key_url'] }}" target="_blank" rel="noopener noreferrer">{{ $it ? 'Crea una chiave' : 'Create a key' }}</a> ·
                            <a href="{{ $provider['price_url'] }}" target="_blank" rel="noopener noreferrer">{{ $it ? 'Prezzi' : 'Prices' }}</a>
                        </div>
                        @if('user' === $provider['key_source'])
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" value="1" id="receipt_remove_key_{{ $provider['id'] }}" name="receipt_remove_key_{{ $provider['id'] }}">
                                <label class="form-check-label" for="receipt_remove_key_{{ $provider['id'] }}">{{ $it ? 'Rimuovi la chiave salvata' : 'Remove the saved key' }}</label>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
