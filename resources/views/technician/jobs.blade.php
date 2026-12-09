<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My assigned jobs · Triple-M3</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/triple-m3.css') }}" rel="stylesheet">
    <link href="{{ asset('css/triple-m3-theme.css') }}" rel="stylesheet">
    <style>
        body { padding: 24px; }
        .dashboard { width: min(100%, 980px); margin: 24px auto; }
        .dashboard-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin: 28px 0; }
        .dashboard-head h1 { margin: 8px 0 0; font-size: clamp(28px, 5vw, 46px); letter-spacing: -.05em; }
        .job-list { display: grid; gap: 14px; }
        .job { display: grid; grid-template-columns: 190px 1fr auto; gap: 22px; align-items: center; padding: 22px; }
        .job-parts { grid-column: 1 / -1; border-top: 1px solid #e2e8f0; padding-top: 16px; }
        .job-parts-list { display: grid; gap: 8px; margin: 10px 0 14px; }
        .job-part { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 13px; }
        .job-part-remove { border: 0; background: transparent; color: #be123c; font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
        .part-form { display: flex; flex-wrap: wrap; gap: 8px; }
        .part-form select, .part-form input { min-height: 40px; border: 1px solid #d5dddc; border-radius: 8px; padding: 8px 10px; font: inherit; font-size: 12px; }
        .part-form select { flex: 1 1 220px; }
        .part-form input { width: 90px; }
        .part-form button { border: 0; border-radius: 8px; background: #0f766e; color: #fff; padding: 8px 12px; font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
        .job-date { font-size: 17px; font-weight: 800; line-height: 1.4; }
        .job-time, .job-details { margin-top: 5px; font-size: 13px; line-height: 1.6; opacity: .68; }
        .job h2 { margin: 0 0 7px; font-size: 16px; }
        .status { display: inline-block; padding: 7px 10px; border-radius: 999px; background: rgba(136, 115, 109, .1); color: var(--teal); font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; white-space: nowrap; }
        .complete { border: 0; border-radius: 9px; background: #0f766e; color: #fff; padding: 10px 14px; font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
        .empty { padding: 42px 24px; text-align: center; }
        .flash { margin-bottom: 16px; padding: 12px 14px; border-radius: 10px; font-size: 14px; font-weight: 700; }
        .flash.success { background: #ecfdf5; color: #065f46; }
        .flash.error { background: #fff1f2; color: #be123c; }
        .availability { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0 0 22px; padding: 16px 18px; }
        .availability form { display: flex; align-items: center; gap: 8px; }
        .availability button { border: 1px solid #d5dddc; border-radius: 8px; background: #fff; color: #334155; padding: 9px 12px; font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
        .availability button[aria-pressed="true"] { border-color: #0f766e; background: #0f766e; color: #fff; }
        .availability-status { border-radius: 999px; padding: 6px 10px; background: #ecfdf5; color: #065f46; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .availability-status.unavailable { background: #fff1f2; color: #be123c; }
        .pagination { margin-top: 20px; }
        @media(max-width:680px) { .dashboard-head { display: block; } .job { grid-template-columns: 1fr; gap: 14px; } .job-parts { grid-column: auto; } }
    </style>
</head>

<body>
    <main class="dashboard">
        <a href="{{ route('technician.jobs') }}" style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:800;color:var(--teal)"><img src="{{ asset('images/triplem3.jpg') }}" alt="" style="width:32px;height:32px;object-fit:contain;border-radius:50%">TRIPLE-M3</a>
        <div class="dashboard-head">
            <div>
                <p class="tm-eyebrow" style="margin-top:20px">TECHNICIAN DASHBOARD</p>
                <h1>My assigned jobs</h1>
                <p style="margin-top:12px;opacity:.68">Review your assignments, update your availability, and mark completed work.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="tm-button">Sign out</button>
            </form>
        </div>

        @if(session('success'))
            <div class="flash success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="flash error">{{ $errors->first() }}</div>
        @endif

        @php($currentStatus = auth()->user()->availability_status ?? 'available')
        <section class="tm-card availability" aria-label="Update your availability">
            <strong>Your availability</strong>
            <span class="availability-status {{ $currentStatus }}{{ $currentStatus === 'unavailable' ? ' unavailable' : '' }}">
                {{ ucfirst($currentStatus) }}
            </span>
            <form method="POST" action="{{ route('technician.availability') }}">
                @csrf
                @method('PATCH')
                <button type="submit" name="availability_status" value="available" aria-pressed="{{ $currentStatus === 'available' ? 'true' : 'false' }}">Available</button>
                <button type="submit" name="availability_status" value="unavailable" aria-pressed="{{ $currentStatus === 'unavailable' ? 'true' : 'false' }}">Unavailable</button>
            </form>
            <span style="font-size:12px;opacity:.68">Unavailable technicians cannot receive new job assignments.</span>
        </section>

        @if($jobs->isEmpty())
            <section class="tm-card empty">
                <h2 style="margin:0;font-size:21px">No assigned jobs</h2>
                <p style="margin:10px auto 0;max-width:420px;line-height:1.7;opacity:.68">New assignments will appear here.</p>
            </section>
        @else
            <section class="job-list" aria-label="Assigned service jobs">
                @foreach($jobs as $job)
                    <article class="tm-card job">
                        <div>
                            <div class="job-date">{{ $job->scheduled_at->format('D, M j, Y') }}</div>
                            <div class="job-time">{{ $job->scheduled_at->format('g:i A') }} - {{ $job->scheduled_at->copy()->addMinutes($job->duration_minutes)->format('g:i A') }}</div>
                        </div>
                        <div>
                            <h2>{{ $job->service_type }} · {{ $job->job_number }}</h2>
                            <p class="job-details">
                                Customer: {{ $job->customer?->name ?? 'Unknown customer' }}<br>
                                Phone: {{ $job->customer?->phone ?: 'No phone number' }}<br>
                                Address: {{ $job->customer?->address ?: 'No address provided' }}<br>
                                Notes: {{ $job->notes ?: 'No additional notes' }}
                            </p>
                        </div>
                        <div>
                            <span class="status">{{ $job->status }}</span>
                            @if(in_array($job->status, ['Pending', 'Dispatched'], true))
                                <form method="POST" action="{{ route('technician.jobs.status', $job) }}" style="margin-top:12px">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="In Progress">
                                    <button type="submit" class="complete">Start job</button>
                                </form>
                            @elseif($job->status === 'In Progress')
                                <form method="POST" action="{{ route('technician.jobs.status', $job) }}" style="margin-top:12px">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Completed">
                                    <button type="submit" class="complete">Mark complete</button>
                                </form>
                            @endif
                        </div>
                        <section class="job-parts" aria-label="Inventory items to consume for {{ $job->job_number }}">
                            <strong>Inventory items to consume</strong>
                            <p class="job-details">Select each item and quantity used on this job. Inventory is deducted when you mark the job complete.</p>
                            @if($job->parts->isNotEmpty())
                                <div class="job-parts-list">
                                    @foreach($job->parts as $part)
                                        <div class="job-part">
                                            <span>{{ $part->item?->name ?? 'Inventory item' }} · Qty {{ $part->quantity }}</span>
                                            @if(in_array($job->status, \App\Models\ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true))
                                                <form method="POST" action="{{ route('technician.jobs.parts.delete', [$job, $part]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="job-part-remove">Remove</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if(in_array($job->status, \App\Models\ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true))
                                @if($inventoryItems->isNotEmpty())
                                    <form method="POST" action="{{ route('technician.jobs.parts.store', $job) }}" class="part-form">
                                        @csrf
                                        <select name="inventory_item_id" aria-label="Inventory item to consume" required>
                                            <option value="">Select an inventory item</option>
                                            @foreach($inventoryItems as $item)
                                                <option value="{{ $item->id }}" @disabled($item->stock < 1)>
                                                    {{ $item->name }} ({{ $item->stock }} in stock)
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="quantity" min="1" value="1" aria-label="Quantity to consume" required>
                                        <button type="submit">Add item to job</button>
                                    </form>
                                @else
                                    <p class="job-details">No inventory items are available to record.</p>
                                @endif
                            @endif
                        </section>
                    </article>
                @endforeach
            </section>
            <div class="pagination">{{ $jobs->links() }}</div>
        @endif
    </main>
</body>

</html>
