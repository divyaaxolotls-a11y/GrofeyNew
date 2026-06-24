@extends('layouts.admin.app', ['page' => $menuAdmin['reports']['active'] ?? '', 'sub_page' => 'order_report'])

@section('title', 'Order Report')

@section('header_data')
    @php
        $page_title = 'Order Report';
        $page_pretitle = __('labels.admin') . ' ' . 'Reports';
    @endphp
@endsection

@php
    $breadcrumbs = [
        ['title' => __('labels.home'), 'url' => route('admin.dashboard')],
        ['title' => 'Reports', 'url' => route('admin.orders.report')],
        ['title' => 'Order Report', 'url' => '']
    ];
@endphp

@section('admin-content')
    <div class="page-wrapper">
        <div class="page-body">
            <div class="row row-cards">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h3 class="card-title">Order Report</h3>
                                <p class="text-muted mb-0">Track delivered, pending and date-based order metrics.</p>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Back to Orders</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="get" class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label">Report Period</label>
                                    <select name="period" class="form-select">
                                        @foreach($periodOptions as $key => $label)
                                            <option value="{{ $key }}" {{ $period === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">From</label>
                                    <input type="date" name="from" class="form-control" value="{{ $from ?? $report['start_date'] }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">To</label>
                                    <input type="date" name="to" class="form-control" value="{{ $to ?? $report['end_date'] }}">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row row-cards">
                <div class="col-sm-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-uppercase text-muted mb-2">Total Orders</h6>
                                    <h2 class="mb-0">{{ $report['total_orders'] }}</h2>
                                </div>
                                <span class="badge bg-primary">Total</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-uppercase text-muted mb-2">Delivered Orders</h6>
                                    <h2 class="mb-0 text-success">{{ $report['delivered'] }}</h2>
                                </div>
                                <span class="badge bg-success">Delivered</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-uppercase text-muted mb-2">Pending Orders</h6>
                                    <h2 class="mb-0 text-warning">{{ $report['pending'] }}</h2>
                                </div>
                                <span class="badge bg-warning">Pending</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row row-cards">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Status Breakdown</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Status</th>
                                            <th class="text-end">Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($report['status_counts'] as $status => $count)
                                            <tr>
                                                <td>{{ ucfirst(str_replace('_', ' ', $status)) }}</td>
                                                <td class="text-end">{{ $count }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Date-wise Orders</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Period</th>
                                            <th class="text-end">Delivered</th>
                                            <th class="text-end">Pending</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($report['trend'] as $row)
                                            <tr>
                                                <td>{{ $row['label'] }}</td>
                                                <td class="text-end">{{ $row['delivered'] }}</td>
                                                <td class="text-end">{{ $row['pending'] }}</td>
                                                <td class="text-end">{{ $row['total'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center">No data available for this range.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
