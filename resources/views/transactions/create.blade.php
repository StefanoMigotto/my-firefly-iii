@extends('layout.v3.session')
@section('content')
<div x-data="create" id="form">
    <x-transaction.messages />
    @if(true === config('receipts.enabled'))
        @include('partials.form.transaction.receipt-scan')
    @endif
            <x-transaction.tab-list />
            <div class="tab-content" id="splitTabsContent">
                <template x-for="transaction, index in entries">
                    <x-transaction.split />
                </template>
            </div>

    </div>



@endsection
@section('scripts')
    @vite(['js/pages/transactions/create.js'])
@endsection
