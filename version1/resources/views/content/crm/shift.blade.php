@php
use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')
@section('title', 'Shift')
@section('ui', 'new-ui')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.status-badge { cursor:pointer; }
.new-ui .u-toolbar .form-control { width:220px; }
@media (max-width:576px) { .new-ui .u-toolbar > *, .new-ui .u-toolbar .form-control { width:100%; } }
</style>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach ([
    ['Total Shift', $totalCount, 'clock-outline', 'primary'],
    ['Active Shift', $activeCount, 'clock-check-outline', 'success'],
    ['Inactive Shift', $inActiveCount, 'clock-remove-outline', 'danger'],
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
    <form method="GET" action="{{ route('config-shift') }}" id="filterForm">
      <input type="search" name="search" id="searchInput" value="{{ request('search') }}" class="form-control" placeholder="Search shift">
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenantRegistrationModal">
      <i class="mdi mdi-plus me-1"></i> Create New Shift
    </button>
  </div>

  <div class="card-datatable table-responsive" style="max-height:500px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th></th>
          @foreach (['S.No','Status','Shift','Work-Hr','Break-Hr','Work From-To','Created By','Created At','Updated By','Updated At'] as $heading)
            <th>{{ $heading }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($shiftList as $index => $shift)
          <tr class="clickable-row"
              data-id="{{ $shift->id }}"
              data-shift="{{ $shift->shift }}"
              data-work_hours="{{ $shift->work_hours }}"
              data-break_hours="{{ $shift->break_hours }}"
              data-min_hours="{{ $shift->min_time }}"
              data-work_from="{{ $shift->work_from }}"
              data-work_to="{{ $shift->work_to }}"
              data-grace_before_start="{{ $shift->grace_before_start }}"
              data-grace_after_start="{{ $shift->grace_after_start }}"
              data-grace_before_end="{{ $shift->grace_before_end }}"
              data-grace_after_end="{{ $shift->grace_after_end }}">
            <td>
              <div class="circle-btn"><i class="mdi mdi-eye view-details" title="View / Edit"></i></div>
            </td>
            <td>{{ $shiftList->firstItem() + $index }}</td>
            <td>
              <span class="badge status-badge" style="background-color: {{ $shift->statusInfo?->color }};"
                    onclick="openStatusModal('{{ $shift->id }}','{{ $shift->status }}')">
                {{ $shift->statusInfo?->name }}
              </span>
            </td>
            <td class="text-nowrap fw-semibold">{{ $shift->shift }}</td>
            <td class="text-nowrap">{{ $shift->work_hours ? Carbon::parse($shift->work_hours)->format('H:i').' hours' : '' }}</td>
            <td class="text-nowrap">{{ $shift->break_hours ? Carbon::parse($shift->break_hours)->format('H:i').' hours' : '' }}</td>
            <td class="text-nowrap">
              <span class="badge bg-label-primary">
                {{ $shift->work_from ? Carbon::parse($shift->work_from)->format('g:i A') : '' }} -
                {{ $shift->work_to ? Carbon::parse($shift->work_to)->format('g:i A') : '' }}
              </span>
            </td>
            <td>{{ $shift->createdByInfo?->name }}</td>
            <td class="text-nowrap">{{ $shift->created_at ? Carbon::parse($shift->created_at)->format($settings->dateFormate) : '' }}</td>
            <td>{{ $shift->updatedByInfo?->name }}</td>
            <td class="text-nowrap">{{ $shift->updated_at ? Carbon::parse($shift->updated_at)->format($settings->dateFormate) : '' }}</td>
          </tr>
        @empty
          <tr><td colspan="11" class="text-center py-4">No shift found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @php
    $shiftList->appends(request()->query());
    $currentPage = $shiftList->currentPage();
    $start = max(1, $currentPage - 4);
    $end = min($shiftList->lastPage(), $start + 9);
  @endphp
  <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top">
    <div>Showing <strong>{{ $shiftList->firstItem() ?? 0 }}</strong> to <strong>{{ $shiftList->lastItem() ?? 0 }}</strong> of <strong>{{ $shiftList->total() }}</strong> entries</div>
    <nav aria-label="Page navigation">
      <ul class="pagination mb-0">
        <li class="page-item {{ $shiftList->onFirstPage() ? 'disabled' : '' }}">
          <a class="page-link" href="{{ $shiftList->previousPageUrl() }}">&laquo;</a>
        </li>
        @for ($page = $start; $page <= $end; $page++)
          <li class="page-item {{ $page == $currentPage ? 'active' : '' }}">
            <a class="page-link" href="{{ $shiftList->url($page) }}">{{ $page }}</a>
          </li>
        @endfor
        <li class="page-item {{ $shiftList->hasMorePages() ? '' : 'disabled' }}">
          <a class="page-link" href="{{ $shiftList->nextPageUrl() }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
</div>

{{-- Add and Edit popups --}}
@foreach ([
  ['tenantRegistrationModal', 'tenant-form', '', 'Shift Creation', 'Submit'],
  ['shiftModal', 'shift-form', 'edit_', 'Shift Updation', 'Update'],
] as [$modalId, $formId, $prefix, $title, $button])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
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

          <label for="{{ $prefix }}shift" class="form-label">Shift Name</label>
          <input type="text" class="form-control mb-3" id="{{ $prefix }}shift" name="shift" required>

          <div class="row">
            @foreach (['work_hours' => 'Work Hours/Day', 'break_hours' => 'Break Hours/Day', 'min_hours' => 'Min Hours/Day'] as $field => $label)
              <div class="col-md-4 mb-3">
                <label for="{{ $prefix }}{{ $field }}" class="form-label">{{ $label }}</label>
                <input type="text" class="form-control duration" id="{{ $prefix }}{{ $field }}" name="{{ $field }}" placeholder="HH:MM" required>
              </div>
            @endforeach

            @foreach (['work_from' => 'Work From', 'work_to' => 'Work To'] as $field => $label)
              <div class="col-md-6 mb-3">
                <label for="{{ $prefix }}{{ $field }}" class="form-label">{{ $label }}</label>
                <input type="time" class="form-control" id="{{ $prefix }}{{ $field }}" name="{{ $field }}" required>
              </div>
            @endforeach

            @foreach (['grace_before_start' => 'Before Start', 'grace_after_start' => 'After Start', 'grace_before_end' => 'Before End', 'grace_after_end' => 'After End'] as $field => $label)
              <div class="col-6 col-md-3 mb-3">
                <label for="{{ $prefix }}{{ $field }}" class="form-label">{{ $label }}</label>
                <input type="number" min="0" class="form-control" id="{{ $prefix }}{{ $field }}" name="{{ $field }}" placeholder="Minutes" required>
              </div>
            @endforeach
          </div>

          <small class="text-muted">Grace time is in minutes, for early or late punches around shift start and end.</small>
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
          <input type="hidden" name="shift_id" id="status-id" value="0">
          <label for="shift-status" class="form-label">Status</label>
          <select id="shift-status" name="status" class="form-select">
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
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const byId = id => document.getElementById(id);
const openModal = id => bootstrap.Modal.getOrCreateInstance(byId(id)).show();

flatpickr('.duration', {
    enableTime: true,
    noCalendar: true,
    dateFormat: 'H:i',
    time_24hr: true,
    allowInput: true
});

let debounceTimer;
byId('searchInput').addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => byId('filterForm').submit(), 1000);
});

function openStatusModal(shiftId, status) {
    byId('status-id').value = shiftId;
    byId('shift-status').value = status;
    openModal('statusModal');
}

const timeFields = ['work_hours', 'break_hours', 'min_hours', 'work_from', 'work_to'];
const otherFields = ['shift', 'grace_before_start', 'grace_after_start', 'grace_before_end', 'grace_after_end'];

document.querySelectorAll('.view-details').forEach(icon => {
    icon.addEventListener('click', () => {
        const row = icon.closest('tr').dataset;
        byId('id').value = row.id;
        timeFields.forEach(field => byId('edit_' + field).value = (row[field] || '').slice(0, 5));
        otherFields.forEach(field => byId('edit_' + field).value = row[field]);
        openModal('shiftModal');
    });
});

// Form submits (confirmAndSubmit is in commonMaster)
$(function () {
    [
        ['#tenant-form', '#tenantRegistrationModal', "{{ route('shift-create') }}"],
        ['#shift-form', '#shiftModal', "{{ route('shift-update') }}"],
        ['#status-form', '#statusModal', "{{ route('shift-status-update') }}"]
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