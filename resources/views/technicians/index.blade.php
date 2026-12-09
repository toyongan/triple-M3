<x-layouts.app :heading="'Technicians'">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <section class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="brand">Technician accounts</h2>
                    <p class="mt-1 text-sm text-slate-500">Manage sign-in accounts, skills, and availability.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                    {{ $technicians->count() }} total
                </span>
            </div>

            <div class="mt-5 space-y-3">
                @forelse($technicians as $technician)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-800">{{ $technician->name }}</h3>
                                <p class="mt-1 break-all text-sm text-slate-500">{{ $technician->email }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $technician->phone ?: 'No phone number' }}</p>
                                <p class="mt-2 text-xs text-slate-600">
                                    Services: {{ implode(', ', $technician->serviceTypesList()) ?: 'None assigned' }}
                                </p>
                                @if($busyJob = $busyJobsByTechnician->get($technician->id)?->first())
                                    <p class="mt-2 text-xs font-semibold text-amber-700">
                                        Busy — {{ $busyJob->job_number }} ({{ $busyJob->status }})
                                    </p>
                                @else
                                    <p class="mt-2 text-xs font-semibold {{ ($technician->availability_status ?? 'available') === 'unavailable' ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ ucfirst($technician->availability_status ?? 'available') }}
                                    </p>
                                @endif
                            </div>
                            <form action="{{ route('technicians.delete', $technician) }}" method="POST" onsubmit="return confirm('Delete this technician account?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Delete account
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center">
                        <h3 class="font-bold text-slate-700">No technician accounts yet</h3>
                        <p class="mt-2 text-sm text-slate-500">Create an account using the form to get started.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card h-fit p-6">
            <h2 class="brand">Create technician account</h2>
            <p class="mt-1 text-sm text-slate-500">Provide the technician with their email and password to sign in.</p>

            <form action="{{ route('technicians.store') }}" method="POST" class="mt-5 space-y-4">
                @csrf
                <label class="label">Name
                    <input name="name" class="field mt-1" value="{{ old('name') }}" required>
                </label>
                <label class="label">Phone
                    <input name="phone" class="field mt-1" value="{{ old('phone') }}">
                </label>
                <label class="label">Email
                    <input type="email" name="email" class="field mt-1" value="{{ old('email') }}" required>
                </label>
                <label class="label">Login password
                    <input type="password" name="password" class="field mt-1" minlength="8" autocomplete="new-password" required>
                </label>
                <label class="label">Confirm password
                    <input type="password" name="password_confirmation" class="field mt-1" minlength="8" autocomplete="new-password" required>
                </label>

                <fieldset>
                    <legend class="label">Service types</legend>
                    <div class="mt-2 space-y-2">
                        @foreach($serviceTypes as $serviceType)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700">
                                <input type="checkbox" name="service_types[]" value="{{ $serviceType }}" @checked(in_array($serviceType, old('service_types', []), true))>
                                {{ $serviceType }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-700">
                    Create technician account
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
