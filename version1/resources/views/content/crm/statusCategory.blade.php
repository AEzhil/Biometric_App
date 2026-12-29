@extends('layouts/contentNavbarLayout')
@section('title', 'Status Category')
@section('ui', 'new-ui')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.new-ui .u-toolbar .form-control { width:220px; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control { width:100%; } }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Category', $totalCategory, 'package-variant', 'primary'],
    ['Menu Category', $menuCategory, 'database', 'success'],
    ['Non Menu', $nonMenu, 'timer-sand', 'warning'],
    ['Both Category', $both, 'shape-outline', 'danger'],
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
    <form method="GET" action="{{ route('status-category-list') }}" id="filterForm" class="u-toolbar">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search">
      <input type="text" id="filterDateRange" name="filter_date_range" value="{{ request('filter_date_range') }}" class="form-control" placeholder="Select Date Range">
      <a href="{{ route('status-category-list') }}" class="btn btn-outline-secondary">Reset</a>
      <button type="button" class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
        <i class="mdi mdi-plus me-1"></i> Add Category
      </button>
    </form>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Category ID','Menu ID','Name','Menu'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($statusCategoryList as $index => $statusCategory)
          <tr class="clickable-row"
              data-id="{{ $statusCategory->id }}"
              data-name="{{ $statusCategory->name }}"
              data-menuid="{{ $statusCategory->menu_id ?? 0 }}">
            <td>
              <div class="circle-btn">
                <i class="mdi mdi-eye view-details" title="View / Edit"></i>
                @if (auth()->user()->id == 1)
                  <i class="mdi mdi-delete delete-icon" title="Delete" data-id="{{ $statusCategory->id }}" data-type="job"></i>
                @endif
              </div>
            </td>
            <td>{{ $statusCategoryList->firstItem() + $index }}</td>
            <td>{{ $statusCategory->id }}</td>
            <td>{{ $statusCategory->menu_id }}</td>
            <td>{{ $statusCategory->name }}</td>
            <td>
              <span class="badge bg-label-{{ $statusCategory->menuInfo ? 'primary' : 'secondary' }}">{{ $statusCategory->menuInfo->name ?? 'Non Menu' }}</span>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center py-4">No category found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $statusCategoryList->appends(request()->query());
    $currentPage = $statusCategoryList->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($statusCategoryList->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $statusCategoryList->firstItem() ?? 0 }}</strong> to <strong>{{ $statusCategoryList->lastItem() ?? 0 }}</strong> of <strong>{{ $statusCategoryList->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $statusCategoryList->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $statusCategoryList->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $statusCategoryList->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $statusCategoryList->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $statusCategoryList->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Add and Edit popups --}}
@foreach ([
  ['tenantRegistrationModal', 'tenant-form', '', 'New Category', 'Submit'],
  ['categoryModal', 'category-form', '_edit', 'Category Updation', 'Update'],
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
            <input type="hidden" id="id" name="id" value="">
          @endif

          <label for="name{{ $suffix }}" class="form-label">Category Name</label>
          <input type="text" class="form-control mb-3" id="name{{ $suffix }}" name="name" required>

          <label for="menu{{ $suffix }}" class="form-label">Menu Category</label>
          <select id="menu{{ $suffix }}" name="menu" class="form-select">
            <option value="0">Non Menu</option>
            @foreach($menuList as $menu)
              <option value="{{ $menu->id }}">{{ $menu->name }}</option>
            @endforeach
          </select>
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
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const byId = id => document.getElementById(id);

flatpickr('#filterDateRange', {
    mode: 'range',
    dateFormat: 'Y-m-d',
    onClose: () => byId('filterForm').submit()
});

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
        byId('menu_edit').value = row.menuid;
        bootstrap.Modal.getOrCreateInstance(byId('categoryModal')).show();
    });
});

// Form submits (confirmAndSubmit is in commonMaster)
$(function () {
    [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('status-category-create') }}"],
        ['#category-form', '#categoryModal', "{{ route('status-category-update') }}"]
    ].forEach(([form, modal, url]) => {
        $(form).on('submit', function (e) {
            e.preventDefault();
            $(modal).modal('hide');
            confirmAndSubmit(form, url);
        });
    });
});
</script>
@endsection