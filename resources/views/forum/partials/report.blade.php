{{-- "Report" with a reason (FR-44). Shown to doctors and nurses on others' writing. --}}
@if ($reported)
    <span class="text-small text-secondary">You reported this {{ $what }}.</span>
@else
    <details class="inline-details">
        <summary class="btn btn-ghost btn-sm">Report</summary>
        <form method="POST" action="{{ $action }}" class="forum-edit-form">
            @csrf
            <label for="reason-{{ $id }}" class="form-label">Why should a moderator look at this {{ $what }}?</label>
            <input type="text" id="reason-{{ $id }}" name="reason" maxlength="255" required class="form-input"
                   placeholder="For example, it names the patient">
            <button type="submit" class="btn btn-secondary btn-sm">Send report</button>
        </form>
    </details>
@endif
