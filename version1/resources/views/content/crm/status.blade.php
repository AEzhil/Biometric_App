@php
use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')
@section('title', 'Status')
@section('ui', 'new-ui')
@section('content')

<style>
.new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:220px; }
.new-ui .color-dot { display:inline-block; width:18px; height:18px; border-radius:6px; vertical-align:middle; margin-right:8px; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:100%; } }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Status', $totalStatus, 'package-variant', 'primary'],
    ['Menu Status', $menuStatus, 'database', 'success'],
    ['Billing Status', $billingStatus, 'timer-sand', 'warning'],
    ['Non Category', $nonCategory, 'shape-outline', 'danger'],
  ] as [$label, $count, $icon, $color])
    <div class="col-sm-6 col-xl-3">
      <div class="card u-stat">
        <div><p class="mb-1">{{ $label }}</p><h3>{{ $count }}</h3></div>
        <div class="avatar"><div class="avatar-initial bg-label-{{ $color }} rounded"><i class="mdi mdi-{{ $icon }} mdi-24px"></i></div></div>
      </div>
    </div>
  @endforeach
</div>

<div class="card">
  <div class="card-header border-bottom">
    <form method="GET" action="{{ route('status-list') }}" id="filterForm" class="u-toolbar">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search">

      <select id="category" name="category" class="form-select" onchange="this.form.submit()">
        <option value="0">All Categories</option>
        @foreach($statusCategorys as $category)
          <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
        @endforeach
      </select>

      <a href="{{ route('status-list') }}" class="btn btn-outline-secondary">Reset</a>

      <button type="button" class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
        <i class="mdi mdi-plus me-1"></i> Add Status
      </button>
    </form>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Status Name','Status ID','Color','Description','Created At','Updated At'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($statues as $index => $status)
          <tr class="clickable-row"
              data-id="{{ $status->id }}"
              data-name="{{ $status->name }}"
              data-color="{{ $status->color }}"
              data-category="{{ $status->category }}"
              data-description="{{ $status->description }}">
            <td>
              <div class="circle-btn">
                <i class="mdi mdi-eye view-details" title="View / Edit"></i>
                <i class="mdi mdi-delete delete-icon" title="Delete" data-id="{{ $status->id }}" data-type="status"></i>
              </div>
            </td>
            <td>{{ $statues->firstItem() + $index }}</td>
            <td><span class="badge" style="background-color: {{ $status->color }};">{{ $status->name }}</span></td>
            <td>S-{{ $status->id }}</td>
            <td class="text-nowrap"><span class="color-dot" style="background-color: {{ $status->color }};"></span>{{ $status->color }}</td>
            <td style="min-width:220px;">{{ $status->description }}</td>
            <td class="text-nowrap">{{ $status->created_at ? Carbon::parse($status->created_at)->format($settings->dateFormate) : '' }}</td>
            <td class="text-nowrap">{{ $status->updated_at ? Carbon::parse($status->updated_at)->format($settings->dateFormate) : '' }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center py-4">No status found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $statues->appends(request()->query());
    $currentPage = $statues->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($statues->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $statues->firstItem() ?? 0 }}</strong> to <strong>{{ $statues->lastItem() ?? 0 }}</strong> of <strong>{{ $statues->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $statues->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $statues->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $statues->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $statues->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $statues->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Add and Edit popups --}}
@foreach ([
  ['tenantRegistrationModal', 'tenant-form', '', 'Status Creation', 'Submit'],
  ['statusModal', 'status-form', '_edit', 'Status Updation', 'Update'],
] as [$modalId, $formId, $suffix, $title, $button])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ $title }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="{{ $formId }}">
          @csrf
          @if ($suffix)
            <input type="hidden" id="id" name="id" value="0">
          @endif

          <label for="name{{ $suffix }}" class="form-label">Status Name</label>
          <input type="text" class="form-control mb-3" id="name{{ $suffix }}" name="name" required>

          <label for="status_color{{ $suffix }}" class="form-label">Color</label>
          <input type="color" class="form-control form-control-color mb-3" id="status_color{{ $suffix }}" name="status_color">

          <label for="category{{ $suffix ?: '_add' }}" class="form-label">Category</label>
          <select id="category{{ $suffix ?: '_add' }}" name="category" class="form-select mb-3">
            <option value="" disabled selected>Select Category</option>
            @foreach($statusCategorys as $statusCategory)
              <option value="{{ $statusCategory->id }}">{{ $statusCategory->name }}</option>
            @endforeach
          </select>

          <label for="description{{ $suffix }}" class="form-label">Description</label>
          <input type="text" class="form-control" id="description{{ $suffix }}" name="description">
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="{{ $formId }}">{{ $button }}</button>
      </div>
    </div>
  </div>
</div>
@endforeach

@include('content.alert.alert')
@endsection

@section('page-script')
<script>
const byId = id => document.getElementById(id);

let debounceTimer;
byId('searchInput').addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => byId('filterForm').submit(), 1000);
});

document.querySelectorAll('.view-details').forEach(icon => {
    icon.addEventListener('click', () => {
        const row = icon.closest('tr').dataset;
        byId('id').value = row.id;
        byId('name_edit').value = row.name;
        byId('status_color_edit').value = row.color;
        byId('category_edit').value = row.category;
        byId('description_edit').value = row.description;
        bootstrap.Modal.getOrCreateInstance(byId('statusModal')).show();
    });
});

// Form submits (confirmAndSubmit is in commonMaster)
$(function () {
    [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('status-create') }}"],
        ['#status-form', '#statusModal', "{{ route('status-update') }}"]
    ].forEach(([form, modal, url]) => {
        $(form).on('submit', function (e) {
            e.preventDefault();
            $(modal).modal('hide');
            confirmAndSubmit(form, url);
        });
    });
});

// Used by delete.js
window.routes = {
    dataDelete: "{{ route('data-delete') }}",
    clientList: "{{ route('status-list') }}"
};
csrfToken = "{{ csrf_token() }}";
</script>
@endsection