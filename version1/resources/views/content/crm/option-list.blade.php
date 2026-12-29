@php
use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')
@section('title', 'Option')
@section('ui', 'new-ui')
@section('content')

<style>
.new-ui .u-toolbar .form-control { width:220px; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control { width:100%; } }
</style>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card u-stat">
      <div><p class="mb-1">Total Options</p><h3>{{ $optionList->total() }}</h3></div>
      <div class="avatar"><div class="avatar-initial bg-label-primary rounded"><i class="mdi mdi-dots-horizontal mdi-24px"></i></div></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header border-bottom u-toolbar">
    <form method="GET" action="{{ route('option-list') }}" id="filterForm">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search option">
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
      <i class="mdi mdi-plus me-1"></i> Create New Option
    </button>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          <th>S.No</th>
          <th>Option</th>
          <th>Created At</th>
          <th>Updated At</th>
        </tr>
      </thead>
      <tbody>
        @forelse($optionList as $index => $option)
          <tr>
            <td>
              <div class="circle-btn"><i class="mdi mdi-eye view-details" data-id="{{ $option->id }}" title="View"></i></div>
            </td>
            <td>{{ $optionList->firstItem() + $index }}</td>
            <td>{{ $option->name }}</td>
            <td>{{ $option->created_at ? Carbon::parse($option->created_at)->format($settings->dateFormate) : '' }}</td>
            <td>{{ $option->updated_at ? Carbon::parse($option->updated_at)->format($settings->dateFormate) : '' }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center py-4">No option found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $optionList->appends(request()->query());
    $currentPage = $optionList->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($optionList->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $optionList->firstItem() ?? 0 }}</strong> to <strong>{{ $optionList->lastItem() ?? 0 }}</strong> of <strong>{{ $optionList->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $optionList->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $optionList->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $optionList->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $optionList->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $optionList->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- View / edit popup --}}
@include('modal.option-modal', ['optionData' => null])

<div class="modal fade" id="tenantRegistrationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Option Creation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="tenant-form">
          @csrf
          <label for="option_name" class="form-label">Option Name</label>
          <input type="text" class="form-control" id="option_name" name="option_name" required>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="tenant-form">Submit</button>
      </div>
    </div>
  </div>
</div>

@include('content.alert.alert')
@endsection

@section('page-script')
<script>
$(function () {
    let debounceTimer;
    $('#searchInput').on('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => $('#filterForm').trigger('submit'), 1000);
    });

    $('.view-details').on('click', function () {
        $.get("{{ url('/option-view') }}/" + $(this).data('id'))
            .done(data => {
                $('#detailModal .modal-body').html(data);
                $('#detailModal').modal('show');
            })
            .fail(() => showAlert('Error fetching data. Please try again.', 'alert-danger', 'mdi mdi-alert-outline'));
    });

    $('#tenant-form').on('submit', function (e) {
        e.preventDefault();
        $('#tenantRegistrationModal').modal('hide');
        confirmAndSubmit('#tenant-form', "{{ route('option-create') }}");
    });
});
</script>
@endsection