@extends('admin.layout')
@section('breadcrumb', 'Tổng quan')

@section('content')
    <div id="page-header"></div>
    <div id="page-content"></div>
    <div id="modal-root"></div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('admin-assets/dashboard.js') }}"></script>
@endpush
