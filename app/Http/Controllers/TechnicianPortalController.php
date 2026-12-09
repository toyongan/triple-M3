<?php

namespace App\Http\Controllers;

use App\Actions\CompleteServiceJob;
use App\Models\InventoryItem;
use App\Models\JobPart;
use App\Models\ServiceJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TechnicianPortalController extends Controller
{
    public function updateAvailability(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'availability_status' => ['required', 'in:available,unavailable'],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Your availability has been updated.');
    }

    public function jobs(Request $request): View
    {
        $jobs = ServiceJob::with(['customer', 'parts.item'])
            ->where('technician_id', $request->user()->id)
            ->latest('scheduled_at')
            ->paginate(12);

        return view('technician.jobs', [
            'jobs' => $jobs,
            'inventoryItems' => InventoryItem::orderBy('name')->get(),
        ]);
    }

    public function updateJobStatus(Request $request, ServiceJob $job, CompleteServiceJob $completeServiceJob): RedirectResponse
    {
        abort_unless($job->technician_id === $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['In Progress', 'Completed'])],
        ]);

        if (! in_array($job->status, ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true)) {
            return back()->withErrors(['job' => 'This job can no longer be updated.']);
        }

        if ($data['status'] === 'Completed') {
            $completeServiceJob->complete($job);

            return back()->with('success', 'Job marked complete.');
        }

        $job->update(['status' => 'In Progress']);

        return back()->with('success', 'Job started.');
    }

    public function storePart(Request $request, ServiceJob $job): RedirectResponse
    {
        abort_unless($job->technician_id === $request->user()->id, 403);

        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($job, $data): void {
            $lockedJob = ServiceJob::query()->lockForUpdate()->findOrFail($job->id);
            if (! in_array($lockedJob->status, ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true)) {
                throw ValidationException::withMessages(['job' => 'Parts can only be added to an active job.']);
            }

            $item = InventoryItem::query()->lockForUpdate()->findOrFail($data['inventory_item_id']);
            $alreadyUsed = $lockedJob->parts()->where('inventory_item_id', $item->id)->sum('quantity');
            if ($item->stock < $alreadyUsed + $data['quantity']) {
                throw ValidationException::withMessages([
                    'inventory' => "There is not enough stock for {$item->name}.",
                ]);
            }

            JobPart::create([
                'service_job_id' => $lockedJob->id,
                'inventory_item_id' => $item->id,
                'quantity' => $data['quantity'],
                'unit_price' => $item->unit_price,
            ]);
        });

        return back()->with('success', 'Part recorded for this job. Stock will be deducted when the job is completed.');
    }

    public function deletePart(Request $request, ServiceJob $job, JobPart $part): RedirectResponse
    {
        abort_unless($job->technician_id === $request->user()->id, 403);
        abort_unless($part->service_job_id === $job->id, 404);

        if (! in_array($job->status, ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true)) {
            return back()->withErrors(['job' => 'Parts can only be removed from an active job.']);
        }

        $part->delete();

        return back()->with('success', 'Part removed from this job.');
    }

    public function completeJob(Request $request, ServiceJob $job, CompleteServiceJob $completeServiceJob): RedirectResponse
    {
        abort_unless($job->technician_id === $request->user()->id, 403);

        if (! in_array($job->status, ServiceJob::ACTIVE_ASSIGNMENT_STATUSES, true)) {
            return back()->withErrors(['job' => 'Only active assigned jobs can be marked complete.']);
        }

        $completeServiceJob->complete($job);

        return back()->with('success', 'Job marked complete.');
    }
}
