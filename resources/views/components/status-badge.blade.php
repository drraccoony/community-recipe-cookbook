@props(['status'])

@php
    use App\Enums\SubmissionStatus;
@endphp

<span {{ $attributes->class([
    'inline-flex items-center rounded-[4px] px-2 py-0.5 text-sm font-bold',
    'bg-notice text-notice-ink' => in_array($status, [SubmissionStatus::Draft, SubmissionStatus::ChangesRequested], true),
    'bg-brand text-on-brand' => in_array($status, [SubmissionStatus::Submitted, SubmissionStatus::Approved], true),
    'bg-soft text-ink-muted border border-rule' => $status === SubmissionStatus::Rejected,
]) }}>{{ $status->label() }}</span>
