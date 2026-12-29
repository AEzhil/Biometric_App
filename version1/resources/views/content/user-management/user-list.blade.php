@php
use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')
@section('title', 'User')
@section('ui', 'new-ui')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.status-badge { cursor:pointer; }
.swal2-popup { z-index:9999999 !important; }
.new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:200px; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control, .new-ui .u-toolbar .form-select { width:100%; } }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Users', $totalCount, 'account-group-outline', 'primary'],
    ['Active Users', $activeCount, 'account-check-outline', 'success'],
    ['Inactive Users', $inActiveCount, 'account-off-outline', 'danger'],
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
  {{-- Toolbar --}}
  <div class="card-header border-bottom">
    <form method="GET" action="{{ route('user-list') }}" id="filterForm" class="u-toolbar">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search">

      <select id="user_role" name="user_role" class="form-select" onchange="this.form.submit()">
        <option value="0">All Roles</option>
        @foreach($roles as $role)
          <option value="{{ $role->id }}" {{ request('user_role') == $role->id ? 'selected' : '' }}>{{ $role->role }}</option>
        @endforeach
      </select>

      <select id="FilterTransaction" name="status_id" class="form-select" onchange="this.form.submit()">
        <option value="0">All Status</option>
        @foreach($statusList as $status)
          <option value="{{ $status->id }}" {{ request('status_id') == $status->id ? 'selected' : '' }}>{{ $status->name }}</option>
        @endforeach
      </select>

      <input type="text" id="filterDateRange" name="filter_date_range" value="{{ request('filter_date_range') }}" class="form-control" placeholder="Select Date Range">

      <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">Reset</button>

      <div class="ms-auto d-flex gap-2">
        <a href="{{ route('export-user', request()->only(['user_role','status_id','filter_date_range','search'])) }}" class="btn btn-outline-success">
          <i class="mdi mdi-file-excel-outline me-1"></i> Export
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
          <i class="mdi mdi-plus me-1"></i> Add User
        </button>
      </div>
    </form>
  </div>

  {{-- Table --}}
  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Status','Name','User Id','Email','Role','Menu','Sub Menu','Created By','Created At','Updated By','Updated At'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($userList as $index => $user)
          <tr class="clickable-row"
              data-id="{{ $user->id }}"
              data-name="{{ $user->name }}"
              data-email="{{ $user->email }}"
              data-address="{{ $user->address }}"
              data-roleID="{{ $user->role_id }}"
              data-mobileNo="{{ $user->mobile_no }}"
              data-notify="{{ $user->notify }}"
              data-voice="{{ $user->voice }}"
              data-privilege="{{ $user->privilege }}">
            <td>
              <div class="circle-btn">
                <i class="mdi mdi-eye view-details" title="View / Edit"></i>
                <i class="mdi mdi-key password-details" title="Change Password"></i>
                <i class="mdi mdi-shield-key privilege-details" title="Privilege"></i>
              </div>
            </td>
            <td>{{ $userList->firstItem() + $index }}</td>
            <td>
              <span class="badge status-badge" style="background-color: {{ $user->statusInfo?->color }};"
                    onclick="openStatusModal('{{ $user->id }}','{{ $user->status }}')">
                {{ $user->statusInfo?->name }}
              </span>
            </td>
            <td>
              <a href="#" title="Double click to edit" class="hover-link"
                 onclick="handleClick(event, '{{ route('account-settings', ['id' => $user->id]) }}')">{{ $user->name }}</a>
            </td>
            <td>{{ $user->user_id }}</td>
            <td>{{ $user->email }}</td>
            <td>{{ $user->roleInfo?->role }}</td>
            <td style="min-width:200px;">{{ $user->menuNames }}</td>
            <td style="min-width:200px;">{{ $user->subMenuNames }}</td>
            <td>{{ $user->createdByInfo?->name }}</td>
            <td>{{ $user->created_at ? Carbon::parse($user->created_at)->format($settings->dateFormate) : '' }}</td>
            <td>{{ $user->updatedByInfo?->name }}</td>
            <td>{{ $user->updated_at ? Carbon::parse($user->updated_at)->format($settings->dateFormate) : '' }}</td>
          </tr>
        @empty
          <tr><td colspan="13" class="text-center py-4">No users found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Pagination (keeps the filters) --}}
  @php
    $userList->appends(request()->query());
    $currentPage = $userList->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($userList->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $userList->firstItem() ?? 0 }}</strong> to <strong>{{ $userList->lastItem() ?? 0 }}</strong> of <strong>{{ $userList->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $userList->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $userList->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $userList->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $userList->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $userList->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Status modal --}}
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
          <input type="hidden" name="user_id" id="status-id" value="0">
          <label for="user-status" class="form-label">Status</label>
          <select id="user-status" name="status" class="form-select">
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

{{-- Add and Edit modals --}}
@foreach ([
  ['tenantRegistrationModal', 'tenant-form', '', 'User Creation', 'Submit'],
  ['userModal', 'user-form', 'edit_', 'User Updation', 'Update'],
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
            <input type="hidden" id="id" name="id" value="0">
          @endif

          <div class="input-group input-group-merge mb-4">
            <span class="input-group-text"><i class="mdi mdi-account"></i></span>
            <input type="text" class="form-control" id="{{ $prefix }}name" name="name" placeholder="Name" required>
          </div>

          <div class="input-group input-group-merge mb-4">
            <span class="input-group-text"><i class="mdi mdi-phone"></i></span>
            <input type="text" class="form-control" id="{{ $prefix }}mobile_no" name="mobile" placeholder="Mobile Number" required
                   pattern="\d{10}" maxlength="10" minlength="10" title="Enter exactly 10 digits"
                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);">
          </div>

          <div class="input-group input-group-merge mb-4">
            <span class="input-group-text"><i class="mdi mdi-email"></i></span>
            <input type="email" class="form-control" id="{{ $prefix }}email" name="email" placeholder="example@gmail.com">
          </div>

          <select id="{{ $prefix }}role" name="role" class="form-select mb-4" required>
            <option value="" disabled selected>Select Role</option>
            @foreach($roles as $role)
              <option value="{{ $role->id }}">{{ $role->role }}</option>
            @endforeach
          </select>

          <label for="{{ $prefix }}address" class="form-label">Address</label>
          <textarea id="{{ $prefix }}address" name="address" class="form-control" rows="3" placeholder="Enter Address"></textarea>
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

{{-- Password modal --}}
<div class="modal fade" id="passwordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Change Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="password-form">
          @csrf
          <input type="hidden" name="id" id="password_id" value="0">
          @foreach (['new_password' => 'New Password', 'confirm_password' => 'Confirm Password'] as $field => $label)
            <div class="mb-4">
              <label for="{{ $field }}" class="form-label">{{ $label }}</label>
              <div class="input-group">
                <input type="password" id="{{ $field }}" name="{{ $field }}" class="form-control" placeholder="****" required>
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="{{ $field }}"><i class="mdi mdi-eye-off"></i></button>
              </div>
              <small id="{{ $field }}_error" class="form-text"></small>
            </div>
          @endforeach
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="password-form">Update</button>
      </div>
    </div>
  </div>
</div>

{{-- Privilege modal --}}
<div class="modal fade" id="privilegeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Privilege</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="privilege-form">
          @csrf
          <input type="hidden" name="id" id="privilege_id" value="0">
          @foreach (['privilege' => 'Privilege', 'notify' => 'Notification', 'voice' => 'Voice Command'] as $field => $label)
            <div class="mb-3 form-check">
              <input type="hidden" name="{{ $field }}" value="0">
              <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1">
              <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
            </div>
          @endforeach
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" form="privilege-form">Update</button>
      </div>
    </div>
  </div>
</div>

@include('content.alert.alert')
@endsection

@section('page-script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const filterForm = document.getElementById('filterForm');
const byId = id => document.getElementById(id);

function resetFilters() {
    byId('user_role').value = '0';
    byId('FilterTransaction').value = '0';
    byId('filterDateRange').value = '';
    byId('searchInput').value = '';
    filterForm.submit();
}

flatpickr('#filterDateRange', {
    mode: 'range',
    dateFormat: 'Y-m-d',
    onClose: () => filterForm.submit()
});

let debounceTimer;
byId('searchInput').addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => filterForm.submit(), 1000);
});

// Double click on name opens the account page
let clickTimer = null;
function handleClick(event, url) {
    event.preventDefault();
    if (clickTimer) {
        clearTimeout(clickTimer);
        clickTimer = null;
        window.location = url;
    } else {
        clickTimer = setTimeout(() => clickTimer = null, 300);
    }
}

function openModal(id) {
    bootstrap.Modal.getOrCreateInstance(byId(id)).show();
}

function openStatusModal(userId, status) {
    byId('status-id').value = userId;
    byId('user-status').value = status;
    openModal('statusModal');
}

// Action icons
document.querySelectorAll('.clickable-row').forEach(row => {
    const data = name => row.getAttribute('data-' + name);

    row.querySelector('.view-details').addEventListener('click', () => {
        byId('id').value = data('id');
        byId('edit_name').value = data('name');
        byId('edit_mobile_no').value = data('mobileNo');
        byId('edit_email').value = data('email');
        byId('edit_role').value = data('roleID');
        byId('edit_address').value = data('address');
        openModal('userModal');
    });

    row.querySelector('.password-details').addEventListener('click', () => {
        byId('password-form').reset();
        byId('password_id').value = data('id');
        openModal('passwordModal');
    });

    row.querySelector('.privilege-details').addEventListener('click', () => {
        byId('privilege_id').value = data('id');
        ['privilege', 'notify', 'voice'].forEach(name => byId(name).checked = data(name) == '1');
        openModal('privilegeModal');
    });
});

// Password validation
const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_\-+=<>?{}~]).{8,}$/;

function showResult(id, ok, message) {
    byId(id).classList.toggle('is-valid', ok);
    byId(id).classList.toggle('is-invalid', !ok);
    byId(id + '_error').textContent = message;
    byId(id + '_error').style.color = ok ? 'green' : 'red';
    return ok;
}

function validateNewPassword() {
    const ok = passwordRegex.test(byId('new_password').value.trim());
    return showResult('new_password', ok, ok ? 'Password format looks good' : 'Must contain uppercase, lowercase, number, special char, and min 8 characters.');
}

function validateConfirmPassword() {
    const value = byId('confirm_password').value.trim();
    const ok = value !== '' && value === byId('new_password').value.trim();
    return showResult('confirm_password', ok, ok ? 'Passwords match' : 'Passwords do not match');
}

byId('new_password').addEventListener('input', validateNewPassword);
byId('confirm_password').addEventListener('input', validateConfirmPassword);

document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', () => {
        const input = byId(button.dataset.target);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.querySelector('i').className = 'mdi ' + (show ? 'mdi-eye' : 'mdi-eye-off');
    });
});

// Form submits
$(function () {
    const forms = [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('user-create') }}"],
        ['#user-form', '#userModal', "{{ route('user-update') }}"],
        ['#password-form', '#passwordModal', "{{ route('user-change-password') }}"],
        ['#privilege-form', '#privilegeModal', "{{ route('user-privilege-update') }}"],
        ['#status-form', '#statusModal', "{{ route('user-status-update') }}"]
    ];

    forms.forEach(([form, modal, url]) => {
        $(form).on('submit', function (e) {
            e.preventDefault();
            if (form === '#password-form' && !(validateNewPassword() && validateConfirmPassword())) return;
            $(modal).modal('hide');
            confirmAndSubmit(form, url);
        });
    });
});
</script>
@endsection