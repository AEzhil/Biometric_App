@extends('layouts/contentNavbarLayout')
@section('title', 'Dashboard')
@section('ui', 'new-ui')
@section('content')
@include('content.alert.alert')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.hr-dash .filter-bar { display:flex; flex-wrap:wrap; gap:12px; justify-content:space-between; align-items:center; padding:16px; margin-bottom:20px; flex-direction:row; }
.hr-dash .ranges { display:flex; flex-wrap:wrap; gap:6px; }
.hr-dash .date-btn { border:1px solid #d9dbe9; border-radius:20px; padding:6px 14px; font-size:13px; }
.hr-dash .date-btn.active { background:var(--primary-color); border-color:var(--primary-color); color:#fff; }
.hr-dash .date-picker { width:250px; }

.hr-dash .stats { display:grid; grid-template-columns:repeat(4, 1fr); gap:16px; }
.hr-dash .stat { flex-direction:row; justify-content:space-between; align-items:center; padding:20px; transition:transform .2s; }
.hr-dash .stat:hover { transform:translateY(-3px); }
.hr-dash .label { font-size:14px; opacity:.75; }
.hr-dash .amount { font-size:30px; font-weight:700; margin:4px 0 0; }
.hr-dash .icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:26px; color:var(--c); background:color-mix(in srgb, var(--c) 14%, transparent); }

@media (max-width:1100px) { .hr-dash .stats { grid-template-columns:repeat(2, 1fr); } }
@media (max-width:576px) { .hr-dash .stats { grid-template-columns:1fr; } }
</style>

@php
$cards = [
  ['sales', 'all', 'today-job', 'Total Employees', 'account-group', '#4f46e5'],
  ['service', 'open', 'open-job', 'Present', 'account-check', '#16a34a'],
  ['online', 'completed', 'completed-job', 'Absent', 'account-off', '#dc2626'],
  ['cash', 'delivered', 'delivered-job', 'Medical Leave', 'medical-bag', '#db2777'],
  ['company-card', 'waiting', 'approval-waiting', 'Casual Leave', 'beach', '#0891b2'],
  ['billing-card', 'approved', 'job-approved', 'Special Circumstances', 'star-circle', '#7c3aed'],
  ['purchase-card', 'return', 'job-return', 'Missed Punch', 'fingerprint-off', '#ea580c'],
  ['billing-profit-card', 'warning', 'warning', 'Over Time', 'clock-plus-outline', '#ca8a04'],
];
@endphp

<div class="hr-dash">
  <div class="card filter-bar">
    <div class="ranges">
      @foreach (['today','yesterday','this-week','last-week','this-month','last-month','this-year','last-year'] as $range)
        <button type="button" class="btn date-btn" data-range="{{ $range }}">{{ ucwords(str_replace('-', ' ', $range)) }}</button>
      @endforeach
    </div>
    <input type="text" id="filterDateRange" name="filter_date_range" class="form-control date-picker" placeholder="Select Date Range">
  </div>

  <div class="stats">
    @foreach ($cards as [$class, $type, $id, $label, $icon, $color])
      <div class="card stat {{ $class }}" data-type="{{ $type }}">
        <div>
          <div class="label">{{ $label }}</div>
          <div class="amount" id="{{ $id }}">...</div>
        </div>
        <div class="icon" style="--c: {{ $color }}"><i class="mdi mdi-{{ $icon }}"></i></div>
      </div>
    @endforeach
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
    const dateBtns = document.querySelectorAll(".date-btn");
    const filterDateRangeInput = document.getElementById("filterDateRange");

    let dailyChart, monthlyChart; // Store chart instances

    // Initialize Flatpickr for custom date range selection
    flatpickr("#filterDateRange", {
        mode: "range",
        dateFormat: "Y-m-d",
        onClose: function (selectedDates) {
            if (selectedDates.length === 2) {
                const startDate = formatDate(selectedDates[0]);
                const endDate = formatDate(selectedDates[1]);
                fetchRevenueData(startDate, endDate);
            }
        }
    });

    // Helper function to format the date as YYYY-MM-DD
    const formatDate = (date) => {
        const d = new Date(date);
        const year = d.getFullYear();
        const month = ("0" + (d.getMonth() + 1)).slice(-2);
        const day = ("0" + d.getDate()).slice(-2);
        return `${year}-${month}-${day}`;
    };

    // Function to set date range based on the selected button
    const setDateRange = (range) => {
        let startDate, endDate;
        const today = new Date();

        switch (range) {
            case "today":
                startDate = new Date(today);
                endDate = new Date(today);
                break;
            case "yesterday":
                startDate = new Date(today);
                startDate.setDate(today.getDate() - 1);
                endDate = new Date(startDate);
                break;
            case "this-week":
                startDate = new Date(today);
                let dayOfWeek = today.getDay(); // 0 (Sunday) to 6 (Saturday)
                let diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek; // Adjust for Monday as start
                startDate.setDate(today.getDate() + diff);
                endDate = new Date(startDate);
                endDate.setDate(startDate.getDate() + 6); // End on Sunday
                break;
            case "last-week":
                startDate = new Date(today);
                let lastWeekDiff = today.getDay() === 0 ? -13 : -6 - today.getDay();
                startDate.setDate(today.getDate() + lastWeekDiff);
                endDate = new Date(startDate);
                endDate.setDate(startDate.getDate() + 6);
                break;
            case "this-month":
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                break;
            case "last-month":
                startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                endDate = new Date(today.getFullYear(), today.getMonth(), 0);
                break;
            case "this-year":
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = new Date(today.getFullYear(), 11, 31);
                break;
            case "last-year":
                startDate = new Date(today.getFullYear() - 1, 0, 1);
                endDate = new Date(today.getFullYear() - 1, 11, 31);
                break;
            default:
                return;
        }


        filterDateRangeInput.value = `${formatDate(startDate)} to ${formatDate(endDate)}`;
        fetchRevenueData(formatDate(startDate), formatDate(endDate));
    };

    // Function to fetch revenue data
    const fetchRevenueData = (startDate, endDate) => {
        fetch("{{ route('dashboard-data') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ start_date: startDate, end_date: endDate })
        })
        .then(response => response.json())
        .then(data => {
            document.querySelector(".sales .amount").textContent = data.todayJob;
            document.querySelector(".service .amount").textContent = data.openJob;
            document.querySelector(".online .amount").textContent = data.completedJob;
            document.querySelector(".cash .amount").textContent = data.deliveredJob;

            document.querySelector(".company-card .amount").textContent = data.approvalWaiting;
            document.querySelector(".billing-card .amount").textContent = data.approvedJob;
            document.querySelector(".purchase-card .amount").textContent = data.returnJob;
            document.querySelector(".billing-profit-card .amount").textContent = data.warning;

        })
        .catch(error => console.error("Error fetching revenue data:", error));
    };


    
    // Add event listeners to date buttons
    dateBtns.forEach((btn) => {
        btn.addEventListener("click", function () {
            dateBtns.forEach((btn) => btn.classList.remove("active"));
            btn.classList.add("active");
            setDateRange(btn.getAttribute("data-range"));
        });
    });

    const todayButton = document.querySelector(".date-btn[data-range='today']");
    todayButton.classList.add("active");
    setDateRange("today");
});

</script>


@endsection

