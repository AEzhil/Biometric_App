@php
use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')
@section('title', 'Role')
@section('ui', 'new-ui')
@section('content')
@php
  // Only the "User" type is used for roles
  $userTypeId = $types->first(fn ($item) => strtolower($item->name) === 'user')?->id;
@endphp

<style>
.status-badge { cursor:pointer; }
.new-ui .menu-tree { max-height:300px; overflow-y:auto; border:1px solid #e8eaf2; border-radius:8px; padding:12px; }
.new-ui .submenus { display:none; margin:4px 0 10px 24px; }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Roles', $totalRoles, 'account-group-outline', 'primary'],
    ['Active Roles', $activeRoles, 'check-decagram', 'success'],
    ['Inactive Roles', $inActiveRoles, 'close-circle-outline', 'danger'],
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
  <div class="card-header border-bottom u-toolbar">
    <form method="GET" action="{{ route('role-list') }}" id="filterForm">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search role">
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
      <i class="mdi mdi-plus me-1"></i> Create New Role
    </button>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Status','Role','Main Menu','Sub Menu','Created At','Updated At'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($roleList as $index => $role)
          <tr class="clickable-row"
              data-id="{{ $role->id }}"
              data-role="{{ $role->role }}"
              data-menu="{{ json_encode($role->menu) }}"
              data-submenu="{{ json_encode($role->sub_menu) }}">
            <td>
              <div class="circle-btn">
                <i class="mdi mdi-account role-details" title="Edit Role"></i>
                <i class="mdi mdi-menu menu-details" title="Edit Menu"></i>
              </div>
            </td>
            <td>{{ $roleList->firstItem() + $index }}</td>
            <td>
              <span class="badge status-badge" style="background-color: {{ $role->statusInfo?->color }};"
                    onclick="openStatusModal('{{ $role->id }}','{{ $role->status }}')">
                {{ $role->statusInfo?->name }}
              </span>
            </td>
            <td>{{ $role->role }}</td>
            <td style="min-width:220px;">{{ $role->menuNames }}</td>
            <td style="min-width:220px;">{{ $role->subMenuNames }}</td>
            <td class="text-nowrap">{{ $role->created_at ? Carbon::parse($role->created_at)->format($settings->dateFormate) : '' }}</td>
            <td class="text-nowrap">{{ $role->updated_at ? Carbon::parse($role->updated_at)->format($settings->dateFormate) : '' }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center py-4">No roles found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $roleList->appends(request()->query());
    $currentPage = $roleList->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($roleList->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $roleList->firstItem() ?? 0 }}</strong> to <strong>{{ $roleList->lastItem() ?? 0 }}</strong> of <strong>{{ $roleList->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $roleList->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $roleList->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $roleList->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $roleList->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $roleList->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Create role --}}
<div class="modal fade" id="tenantRegistrationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Role Creation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="tenant-form">
          @csrf
          <input type="text" class="form-control mb-4" id="role" name="role" placeholder="Role" required>
          <input type="hidden" name="type" value="{{ $userTypeId }}">

          <div class="form-check mb-2">
            <input class="form-check-input check-all" type="checkbox" id="check-all-main">
            <label class="form-check-label fw-semibold" for="check-all-main">Main Menu (Check All)</label>
          </div>
          <div class="menu-tree">
            @foreach ($menus->filter(fn ($item) => empty($item->parent_id)) as $menu)
              <div class="menu-group">
                <div class="form-check">
                  <input class="form-check-input main-menu" type="checkbox" name="menu[]" value="{{ $menu->id }}" id="add-menu-{{ $menu->id }}">
                  <label class="form-check-label" for="add-menu-{{ $menu->id }}">{{ $menu->name }}</label>
                </div>
                <div class="submenus">
                  @foreach ($menus->where('parent_id', $menu->id) as $sub)
                    <div class="form-check">
                      <input class="form-check-input sub-menu" type="checkbox" name="sub_menu[]" value="{{ $sub->id }}" id="add-sub-{{ $sub->id }}">
                      <label class="form-check-label" for="add-sub-{{ $sub->id }}">{{ $sub->name }}</label>
                    </div>
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="tenant-form">Submit</button>
      </div>
    </div>
  </div>
</div>

{{-- Edit menu --}}
<div class="modal fade" id="menuModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Menu Updation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="menu-form">
          @csrf
          <input type="hidden" name="role_id" id="menu-id" value="0">
          <div class="form-check mb-2">
            <input class="form-check-input check-all" type="checkbox" id="edit-check-all-main">
            <label class="form-check-label fw-semibold" for="edit-check-all-main">Main Menu (Check All)</label>
          </div>
          <div class="menu-tree">
            @foreach ($menus->filter(fn ($item) => empty($item->parent_id)) as $menu)
              <div class="menu-group">
                <div class="form-check">
                  <input class="form-check-input main-menu" type="checkbox" name="menu[]" value="{{ $menu->id }}" id="edit-menu-{{ $menu->id }}">
                  <label class="form-check-label" for="edit-menu-{{ $menu->id }}">{{ $menu->name }}</label>
                </div>
                <div class="submenus">
                  @foreach ($menus->where('parent_id', $menu->id) as $sub)
                    <div class="form-check">
                      <input class="form-check-input sub-menu" type="checkbox" name="sub_menu[]" value="{{ $sub->id }}" id="edit-sub-{{ $sub->id }}">
                      <label class="form-check-label" for="edit-sub-{{ $sub->id }}">{{ $sub->name }}</label>
                    </div>
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="menu-form">Update</button>
      </div>
    </div>
  </div>
</div>

{{-- Edit role --}}
<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Role Updation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="role-form">
          @csrf
          <input type="hidden" name="role_id" id="role-id" value="0">
          <label for="role-role" class="form-label">Role</label>
          <input type="text" class="form-control" id="role-role" name="role" required>
          <input type="hidden" name="type" value="{{ $userTypeId }}">
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="role-form">Update</button>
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
          <input type="hidden" name="role_id" id="status-id" value="0">
          <label for="role-status" class="form-label">Status</label>
          <select id="role-status" name="status" class="form-select">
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
<script>
const byId = id => document.getElementById(id);
const openModal = id => bootstrap.Modal.getOrCreateInstance(byId(id)).show();

let debounceTimer;
byId('searchInput').addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => byId('filterForm').submit(), 1000);
});

function openStatusModal(roleId, status) {
    byId('status-id').value = roleId;
    byId('role-status').value = status;
    openModal('statusModal');
}

// Menu and sub menu checkboxes (create and edit popups)
function toggleSubmenus(main) {
    const box = main.closest('.menu-group').querySelector('.submenus');
    box.style.display = main.checked && box.children.length ? 'block' : 'none';
}

function setMenu(main, checked) {
    main.checked = checked;
    main.closest('.menu-group').querySelectorAll('.sub-menu').forEach(sub => sub.checked = checked);
    toggleSubmenus(main);
}

document.querySelectorAll('.main-menu').forEach(main => {
    main.addEventListener('change', () => setMenu(main, main.checked));
});

document.querySelectorAll('.check-all').forEach(all => {
    all.addEventListener('change', () => {
        all.closest('form').querySelectorAll('.main-menu').forEach(main => setMenu(main, all.checked));
    });
});

function toList(value) {
    const list = value ? JSON.parse(value) : [];
    return Array.isArray(list) ? list.map(String) : [];
}

document.querySelectorAll('.clickable-row').forEach(row => {
    row.querySelector('.role-details').addEventListener('click', () => {
        byId('role-id').value = row.dataset.id;
        byId('role-role').value = row.dataset.role;
        openModal('roleModal');
    });

    row.querySelector('.menu-details').addEventListener('click', () => {
        const menus = toList(row.dataset.menu);
        const subMenus = toList(row.dataset.submenu);
        byId('menu-id').value = row.dataset.id;
        byId('edit-check-all-main').checked = false;

        document.querySelectorAll('#menu-form .main-menu').forEach(main => {
            main.checked = menus.includes(main.value);
            toggleSubmenus(main);
        });
        document.querySelectorAll('#menu-form .sub-menu').forEach(sub => sub.checked = subMenus.includes(sub.value));
        openModal('menuModal');
    });
});

// Form submits (confirmAndSubmit is in commonMaster)
$(function () {
    [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('role-create') }}"],
        ['#role-form', '#roleModal', "{{ route('role-update') }}"],
        ['#menu-form', '#menuModal', "{{ route('role-update') }}"],
        ['#status-form', '#statusModal', "{{ route('role-status-update') }}"]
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