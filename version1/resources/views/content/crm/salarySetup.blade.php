@extends('layouts/contentNavbarLayout')
@section('title', 'Salary Setup')
@section('ui', 'new-ui')
@section('content')

<div class="row">
  <div class="col-xl-10">
    <form id="salary-setup-form">
      @csrf

      @foreach ([
        ['Salary Structure', 'cash-multiple', [
          ['basic_salary_percentage', 'Basic Salary', 50, true],
          ['da_percentage', 'DA', 40, true],
        ]],
        ['Provident Fund (PF)', 'shield-account-outline', [
          ['pf_wageceiling', 'PF Wage Ceiling', 0, false],
          ['pf_caps', 'PF Cap Amount', 0, false],
          ['epf_percentage', 'EPF', 12, true],
        ]],
        ['Employee State Insurance (ESI)', 'medical-bag', [
          ['esi_wageceiling', 'ESI Wage Ceiling', 0, false],
          ['esi_percentage', 'ESI', 0.75, true],
        ]],
      ] as [$title, $icon, $fields])
        <div class="card mb-4">
          <div class="card-header border-bottom">
            <h5 class="mb-0"><i class="mdi mdi-{{ $icon }} me-2"></i>{{ $title }}</h5>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">
              @foreach ($fields as [$field, $label, $default, $isPercent])
                <div class="col-md-4">
                  <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                  <div class="input-group input-group-merge">
                    <span class="input-group-text"><i class="mdi mdi-{{ $isPercent ? 'percent' : 'currency-inr' }}"></i></span>
                    <input type="number" step="0.01" min="0" @if ($isPercent) max="100" @endif
                           class="form-control" id="{{ $field }}" name="{{ $field }}"
                           value="{{ $salarySetting->$field ?? $default }}" required>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach

      <div class="text-end">
        <button type="submit" class="btn btn-primary">
          <i class="mdi mdi-content-save me-1"></i> Save Salary Setup
        </button>
      </div>
    </form>
  </div>
</div>

@include('content.alert.alert')
@endsection

@section('page-script')
<script>
$(function () {
    $('#salary-setup-form').on('submit', function (e) {
        e.preventDefault();
        confirmAndSubmit('#salary-setup-form', "{{ route('salary-setup-update') }}");
    });
});
</script>
@endsection