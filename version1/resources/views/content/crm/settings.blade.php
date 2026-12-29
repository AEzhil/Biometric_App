@extends('layouts/contentNavbarLayout')
@section('title', 'Settings')
@section('ui', 'new-ui')
@section('content')

@php
  $helpFile = 'help/Application_Help_Illustrated_Final.pdf';
  $hasHelp = file_exists(public_path($helpFile));
@endphp

<div class="row g-4">
  {{-- Left column --}}
  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header border-bottom">
        <h5 class="mb-0"><i class="mdi mdi-information-outline me-2"></i>Basic Info</h5>
        <small class="text-muted">App Settings</small>
      </div>
      <div class="card-body pt-4">
        <form id="basic-info">
          @csrf
          <input type="hidden" id="id" name="id" value="{{ $settings->id ?? 0 }}">
          <div class="row g-3">
            @foreach ([
              ['name', 'Name', 'text', $settings->Name ?? '', 'account-outline'],
              ['company', 'Company', 'text', $settings->company ?? '', 'office-building-outline'],
              ['email', 'Email', 'email', $settings->email ?? '', 'email-outline'],
              ['mobile', 'Phone No', 'text', $settings->mobile ?? '', 'phone'],
              ['website', 'Website', 'text', $settings->website ?? '', 'earth'],
              ['youtube_link', 'YouTube Link', 'text', $settings->youtube_link ?? '', 'youtube'],
            ] as [$field, $label, $type, $value, $icon])
              <div class="col-md-6">
                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                <div class="input-group input-group-merge">
                  <span class="input-group-text"><i class="mdi mdi-{{ $icon }}"></i></span>
                  <input type="{{ $type }}" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}">
                </div>
              </div>
            @endforeach
          </div>
          <div class="text-end mt-4">
            <button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save me-1"></i> Save</button>
          </div>
        </form>
      </div>
    </div>

    @if (auth()->user()->id == 1)
      <div class="card mb-4">
        <div class="card-header border-bottom">
          <h5 class="mb-0"><i class="mdi mdi-fingerprint me-2"></i>API Info</h5>
          <small class="text-muted">BioMetric Settings</small>
        </div>
        <div class="card-body pt-4">
          <form id="api-info">
            @csrf
            <input type="hidden" id="api_id" name="id" value="{{ $settings->id ?? 0 }}">
            <label class="form-label" for="api_url">API Url</label>
            <input type="text" class="form-control mb-3" id="api_url" name="api_url" value="{{ $settings->api_url ?? '' }}" placeholder="https://example.com">

            <label class="form-label" for="api_token">API Token</label>
            <div class="input-group">
              <input type="password" class="form-control" id="api_token" name="api_token" value="{{ $settings->api_token ?? '' }}" autocomplete="new-password">
              <button type="button" class="btn btn-outline-secondary" id="toggle-token" title="Show / Hide"><i class="mdi mdi-eye-off"></i></button>
            </div>
            <div class="text-end mt-4">
              <button type="submit" class="btn btn-primary">Generate</button>
            </div>
          </form>
        </div>
      </div>
    @endif
  </div>

  {{-- Right column --}}
  <div class="col-lg-4">
    <div class="card mb-4 text-center">
      <div class="card-header border-bottom"><h5 class="mb-0">Logo Image</h5></div>
      <div class="card-body pt-4">
        <img id="profile-image-preview"
             src="{{ $settings && $settings->icon_path ? asset('profile_images/' . $settings->icon_path) : asset('imag/avatars/1.png') }}"
             alt="Logo" class="rounded border mb-3" style="width:130px; height:130px; object-fit:contain;">
        <form id="profile-form" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="id" id="settings_id" value="{{ $settings->id ?? 0 }}">
          <label for="upload" class="btn btn-primary mb-2" tabindex="0">
            <i class="mdi mdi-tray-arrow-up me-1"></i> Upload Logo
            <input type="file" id="upload" name="profile_image" hidden accept="image/png, image/jpeg">
          </label>
          <div class="text-muted small">JPG or PNG. Max 800KB</div>
        </form>
      </div>
    </div>

    <div class="card mb-4 text-center">
      <div class="card-header border-bottom"><h5 class="mb-0">Help Document</h5></div>
      <div class="card-body pt-4">
        <iframe id="pdf-preview" src="{{ $hasHelp ? asset($helpFile) : '' }}" class="rounded border w-100 mb-2" style="height:160px;" title="Help PDF Preview"></iframe>
        @unless ($hasHelp)
          <p class="small text-muted">No Help Document</p>
        @endunless

        <form id="help-upload-form" action="{{ route('help.upload') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <label for="upload-help" class="btn btn-outline-primary mb-2" tabindex="0">
            <i class="mdi mdi-file-pdf-box me-1"></i> Choose PDF
            <input type="file" id="upload-help" name="help_pdf" hidden accept="application/pdf" required>
          </label>
          <button type="submit" class="btn btn-success mb-2"><i class="mdi mdi-content-save me-1"></i> Save</button>
          <div class="text-muted small">PDF only. Max 5MB</div>
        </form>

        @if ($hasHelp)
          <a href="{{ asset($helpFile) }}" target="_blank" class="btn btn-link"><i class="mdi mdi-eye me-1"></i> View Help Document</a>
        @endif
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header border-bottom">
        <h5 class="mb-0"><i class="mdi mdi-palette-outline me-2"></i>App Theme</h5>
      </div>
      <div class="card-body pt-4">
        <form id="theme">
          @csrf
          <input type="hidden" name="id" id="settings_id-2" value="{{ $theme->id ?? 0 }}">
          @foreach ([
            ['primary_color', 'Primary Color', $theme->primaryColor ?? '#4f46e5'],
            ['hover_color', 'Hover Color', $theme->hoverColor ?? '#4338ca'],
            ['focus_color', 'Focus Color', $theme->focusColor ?? '#3730a3'],
            ['text_color', 'Text Color', $theme->textColor ?? '#ffffff'],
          ] as [$field, $label, $value])
            <div class="d-flex justify-content-between align-items-center mb-3">
              <label class="form-label mb-0" for="{{ $field }}">{{ $label }}</label>
              <input type="color" class="form-control form-control-color" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}">
            </div>
          @endforeach
          <div class="text-end">
            <button type="submit" class="btn btn-primary">Save Theme</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@include('content.alert.alert')
@endsection

@section('page-script')
<script>
$(function () {
    // Basic info, API info and theme (confirmAndSubmit is in commonMaster)
    [
        ['#basic-info', "{{ route('basicInfo-update') }}"],
        ['#api-info', "{{ route('apiInfo-update') }}"],
        ['#theme', "{{ route('theme-update') }}"]
    ].forEach(([form, url]) => {
        $(form).on('submit', function (e) {
            e.preventDefault();
            confirmAndSubmit(form, url);
        });
    });

    const fail = message => showAlert(message, 'alert-danger', 'mdi mdi-alert-outline');

    // Logo uploads as soon as a file is chosen
    $('#upload').on('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > 800 * 1024) {
            this.value = '';
            return fail('Please select a JPG or PNG image up to 800KB.');
        }

        $('#profile-image-preview').attr('src', URL.createObjectURL(file));
        showLoader();
        $.ajax({
            url: "{{ route('settings-profile-update') }}",
            type: 'POST',
            data: new FormData($('#profile-form')[0]),
            processData: false,
            contentType: false,
            success: response => {
                hideLoader();
                if (!response.success) return fail(response.message);
                showAlert(response.message, 'alert-success', 'mdi mdi-check-circle-outline');
                setTimeout(() => location.reload(), 3000);
            },
            error: xhr => {
                hideLoader();
                fail(xhr.responseJSON?.message || 'An unexpected error occurred.');
            }
        });
    });

    $('#upload-help').on('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (file.type !== 'application/pdf' || file.size > 5 * 1024 * 1024) {
            this.value = '';
            return fail('Please select a PDF file up to 5MB.');
        }
        $('#pdf-preview').attr('src', URL.createObjectURL(file));
    });

    $('#toggle-token').on('click', function () {
        const input = document.getElementById('api_token');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        $(this).find('i').attr('class', 'mdi ' + (show ? 'mdi-eye' : 'mdi-eye-off'));
    });
});
</script>
@endsection