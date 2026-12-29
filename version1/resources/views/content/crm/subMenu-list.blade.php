@extends('layouts/contentNavbarLayout')
@section('title', 'SubMenu')
@section('ui', 'new-ui')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.status-badge { cursor:pointer; }
.new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:190px; }
.new-ui .menu-group { border:1px solid #e8eaf2; border-radius:10px; padding:12px; margin-bottom:14px; }
.new-ui .sortable li { border:1px solid #e8eaf2; border-radius:8px; margin-bottom:6px; cursor:grab; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:100%; } }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Menu', $totalCount, 'format-list-bulleted', 'primary'],
    ['Active Menu', $activeCount, 'checkbox-marked-circle-outline', 'success'],
    ['Inactive Menu', $inActiveCount, 'close-circle-outline', 'danger'],
  ] as [$label, $count, $icon, $color])
    <div class="col-md-4">
      <div class="card u-stat">
        <div><p class="mb-1">{{ $label }}</p><h3>{{ $count }}</h3></div>
        <div class="avatar"><div class="avatar-initial bg-label-{{ $color }} rounded"><i class="mdi mdi-{{ $icon }} mdi-24px"></i></div></div>
      </div>
    </div>
  @endforeach
</div>

<div class="card">
  <div class="card-header border-bottom">
    <form method="GET" action="{{ route('menu-sublist') }}" id="filterForm" class="u-toolbar">
      <input type="hidden" id="filter_menu_id" name="id" value="{{ $menuID }}">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search">

      <select id="menu_header" name="menu_header" class="form-select" onchange="this.form.submit()">
        <option value="">All Headers</option>
        @foreach($menuHeaders as $header)
          <option value="{{ $header->menuHeader }}" {{ request('menu_header') == $header->menuHeader ? 'selected' : '' }}>{{ $header->menuHeader }}</option>
        @endforeach
      </select>

      <select id="mainMenu" name="mainMenu" class="form-select" onchange="this.form.submit()">
        <option value="0">All Main Menus</option>
        @foreach($mainMenu as $main)
          <option value="{{ $main->id }}" {{ request('mainMenu') == $main->id ? 'selected' : '' }}>{{ $main->name }}</option>
        @endforeach
      </select>

      <select id="FilterTransaction" name="status_id" class="form-select" onchange="this.form.submit()">
        <option value="0">All Status</option>
        @foreach($statusList as $status)
          <option value="{{ $status->id }}" {{ request('status_id') == $status->id ? 'selected' : '' }}>{{ $status->name }}</option>
        @endforeach
      </select>

      <input type="text" id="filterDateRange" name="filter_date_range" value="{{ request('filter_date_range') }}" class="form-control" placeholder="Select Date Range">

      <a href="{{ route('menu-sublist', ['id' => $menuID]) }}" class="btn btn-outline-secondary">Reset</a>

      <div class="ms-auto d-flex gap-2">
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#menuOrderModal">
          <i class="mdi mdi-sort me-1"></i> Change Order
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
          <i class="mdi mdi-plus me-1"></i> Add Menu
        </button>
      </div>
    </form>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Status','Sub Menu','Main Menu','Url','Slug','Menu Header','Icon'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($menus as $index => $menu)
          <tr class="clickable-row"
              data-id="{{ $menu->id }}"
              data-name="{{ $menu->name }}"
              data-slug="{{ $menu->slug }}"
              data-url="{{ $menu->url }}"
              data-icon="{{ $menu->icon }}"
              data-parent="{{ $menu->parent_id }}"
              data-superadmin="{{ $menu->super_admin }}">
            <td>
              <div class="circle-btn"><i class="mdi mdi-eye view-details" title="View / Edit"></i></div>
            </td>
            <td>{{ $menus->firstItem() + $index }}</td>
            <td>
              <span class="badge status-badge" style="background-color: {{ $menu->statusInfo?->color }};"
                    onclick="openStatusModal('{{ $menu->id }}','{{ $menu->status }}')">
                {{ $menu->statusInfo?->name }}
              </span>
            </td>
            <td>{{ $menu->name }}</td>
            <td>{{ $menu->parent?->name }}</td>
            <td>{{ $menu->url }}</td>
            <td>{{ $menu->slug }}</td>
            <td>{{ $menu->menuHeader }}</td>
            <td class="text-nowrap">{{ $menu->icon }}</td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-center py-4">No sub menu found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $menus->appends(request()->query());
    $currentPage = $menus->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($menus->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $menus->firstItem() ?? 0 }}</strong> to <strong>{{ $menus->lastItem() ?? 0 }}</strong> of <strong>{{ $menus->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $menus->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $menus->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $menus->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $menus->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $menus->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Add and Edit popups --}}
@foreach ([
  ['tenantRegistrationModal', 'tenant-form', '', 'Sub Menu Creation', 'Submit'],
  ['menuModal', 'menu-form', 'edit_', 'Sub Menu Updation', 'Update'],
] as [$modalId, $formId, $prefix, $title, $button])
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
          @if ($prefix)
            <input type="hidden" name="id" id="id" value="0">
          @endif

          <label for="{{ $prefix }}main_menu" class="form-label">Main Menu</label>
          <select id="{{ $prefix }}main_menu" name="main_menu" class="form-select mb-3" required>
            <option value="" disabled selected>Select a menu</option>
            @foreach($mainMenu as $main)
              <option value="{{ $main->id }}">{{ $main->name }}</option>
            @endforeach
          </select>

          @foreach (['name' => 'Sub Menu Name', 'url' => 'Url', 'slug' => 'Slug', 'icon' => 'Icon'] as $field => $label)
            <label for="{{ $prefix }}{{ $field }}" class="form-label">{{ $label }}</label>
            <input type="text" class="form-control mb-3" id="{{ $prefix }}{{ $field }}" name="{{ $field }}" required>
          @endforeach

          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="1" id="{{ $prefix }}super_admin" name="super_admin">
            <label class="form-check-label" for="{{ $prefix }}super_admin">Super Admin</label>
          </div>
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

{{-- Change order --}}
<div class="modal fade" id="menuOrderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Sub Menu Order</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="order-form">
          @csrf
          @foreach($subMenus as $parentId => $subMenuItems)
            @php $parentMenu = \App\Models\Menu::find($parentId); @endphp
            <div class="menu-group">
              <h6>{{ $parentMenu?->menuHeader }} - {{ $parentMenu?->name ?? 'No Parent Found' }}</h6>
              <ul class="list-group sortable" data-parent="{{ $parentId }}">
                @foreach($subMenuItems as $subMenu)
                  <li class="list-group-item d-flex justify-content-between align-items-center" data-id="{{ $subMenu->id }}">
                    <span><strong class="menu-order-number"></strong> {{ $subMenu->name }}</span>
                    <i class="mdi mdi-drag-vertical text-muted"></i>
                  </li>
                @endforeach
              </ul>
            </div>
          @endforeach
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="order-form">Update</button>
      </div>
    </div>
  </div>
</div>

{{-- Status --}}
<div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Status Updation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="status-form">
          @csrf
          <input type="hidden" name="menu_id" id="status-id" value="0">
          <label for="menu-status" class="form-label">Status</label>
          <select id="menu-status" name="status" class="form-select">
            <option value="" disabled selected>Select Status</option>
            @foreach($statusList as $status)
              <option value="{{ $status->id }}">{{ $status->name }}</option>
            @endforeach
          </select>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="status-form">Update</button>
      </div>
    </div>
  </div>
</div>

@include('content.alert.alert')
@endsection

@section('page-script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const byId = id => document.getElementById(id);
const openModal = id => bootstrap.Modal.getOrCreateInstance(byId(id)).show();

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
        byId('edit_main_menu').value = row.parent;
        ['name', 'url', 'slug', 'icon'].forEach(field => byId('edit_' + field).value = row[field]);
        byId('edit_super_admin').checked = row.superadmin == '1';
        openModal('menuModal');
    });
});

function openStatusModal(menuId, status) {
    byId('status-id').value = menuId;
    byId('menu-status').value = status;
    openModal('statusModal');
}

// Drag to reorder
function updateOrderNumbers(list) {
    list.querySelectorAll('.menu-order-number').forEach((span, index) => span.textContent = (index + 1) + '.');
}

document.querySelectorAll('.sortable').forEach(list => {
    Sortable.create(list, { animation: 150, onEnd: () => updateOrderNumbers(list) });
    updateOrderNumbers(list);
});

// Form submits (confirmAndSubmit and showAlert are in commonMaster)
$(function () {
    [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('sub-menu-create') }}"],
        ['#menu-form', '#menuModal', "{{ route('sub-menu-update') }}"],
        ['#status-form', '#statusModal', "{{ route('menu-status-update') }}"]
    ].forEach(([form, modal, url]) => {
        $(form).on('submit', function (e) {
            e.preventDefault();
            $(modal).modal('hide');
            confirmAndSubmit(form, url);
        });
    });

    $('#order-form').on('submit', function (e) {
        e.preventDefault();
        $('#menuOrderModal').modal('hide');

        Swal.fire({
            title: 'Are you sure?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, update it!',
            reverseButtons: true
        }).then(result => {
            if (!result.isConfirmed) return;

            const orders = {};
            document.querySelectorAll('.sortable').forEach(list => {
                orders[list.dataset.parent] = Array.from(list.querySelectorAll('li'), item => item.dataset.id);
            });

            $.ajax({
                url: "{{ route('sub-menu-update-order') }}",
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ orders: orders, _token: "{{ csrf_token() }}" }),
                success: response => {
                    const ok = response.success;
                    showAlert(response.message || 'Update failed.', ok ? 'alert-success' : 'alert-danger', ok ? 'mdi mdi-check-circle-outline' : 'mdi mdi-alert-outline');
                    if (ok) setTimeout(() => location.reload(), 2000);
                },
                error: xhr => showAlert(xhr.responseJSON?.message || 'An unexpected error occurred.', 'alert-danger', 'mdi mdi-alert-outline')
            });
        });
    });
});
</script>
@endsection