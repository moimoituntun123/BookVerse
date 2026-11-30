@extends('staff.layout')

@section('content')
    <div id="heading"></div>
    <div id="page-body"></div>
    <div id="modal-root"></div>
    <div class="toast-wrap" id="toast-wrap" aria-live="polite"></div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('staff-assets/dashboard.js') }}"></script>
@endpush
