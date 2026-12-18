{{--
    Forum moderation (SDD screen 20 and sequence diagram 6.5, FR-45): open reports, oldest first, with
    the reported writing and what the admin can do about it. Acting on a report closes every open
    report on the same writing.
--}}
@php use App\Models\User; @endphp
<x-app-layout title="Forum Moderation">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Forum moderation</h1>
            <p>Reports from doctors and nurses. Hide or delete what breaks the rules, lock a discussion that has run its course, or suspend an author.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid mb-md">
        <div class="stat-card span-4">
            <div class="stat-card-label">Open reports</div>
            <div class="stat-card-value">{{ $open->count() }} @if ($open->isNotEmpty())<span class="badge badge-warning">to handle</span>@endif</div>
            <p class="stat-card-note">Oldest first.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Hidden</div>
            <div class="stat-card-value">{{ $hiddenPosts + $hiddenThreads }}</div>
            <p class="stat-card-note">{{ $hiddenThreads }} {{ Str::plural('discussion', $hiddenThreads) }} and {{ $hiddenPosts }} {{ Str::plural('reply', $hiddenPosts) }}.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Locked discussions</div>
            <div class="stat-card-value">{{ $lockedThreads }}</div>
            <p class="stat-card-note">Readable, but no new replies.</p>
        </div>
    </div>

    <div class="dash-grid">
        <section class="card span-8" aria-labelledby="queue-title">
            <div class="card-header">
                <div>
                    <h3 id="queue-title">Reports to handle</h3>
                    <p>Each one shows the reported writing and the reporter's reason.</p>
                </div>
            </div>
            <div class="card-body">
                @forelse ($open as $report)
                    @php
                        $post = $report->post;
                        $thread = $post?->thread ?? $report->thread;
                        $author = $post?->author ?? $thread->author;
                        $text = $post?->body ?? $thread->body;
                    @endphp
                    <article class="report-item">
                        <div class="report-item-head">
                            <div>
                                <strong>{{ $post ? 'Reply' : 'Discussion' }} by {{ $author->full_name }}</strong>
                                <span class="text-secondary">in <a href="{{ route('forum.show', $thread) }}{{ $post ? "#post-{$post->id}" : '' }}">{{ $thread->title }}</a></span>
                            </div>
                            <span class="text-small text-secondary">{{ $report->created_at->format('j M Y, H:i') }}</span>
                        </div>
                        <blockquote class="report-quote">{{ Str::limit($text, 400) }}</blockquote>
                        <p class="report-reason"><strong>{{ $report->reporter->full_name }}:</strong> {{ $report->reason }}</p>

                        <div class="flex gap-sm flex-wrap">
                            @if ($post)
                                <form method="POST" action="{{ route('admin.moderation.posts.toggle', $post) }}">
                                    @csrf <input type="hidden" name="report" value="{{ $report->id }}">
                                    <button type="submit" class="btn btn-primary btn-sm">{{ $post->is_hidden ? 'Show the reply again' : 'Hide the reply' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.moderation.posts.destroy', $post) }}" onsubmit="return confirm('Delete this reply? This cannot be undone.')">
                                    @csrf @method('DELETE') <input type="hidden" name="report" value="{{ $report->id }}">
                                    <button type="submit" class="btn btn-secondary btn-sm">Delete the reply</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.moderation.threads.status', $thread) }}">
                                    @csrf <input type="hidden" name="report" value="{{ $report->id }}"><input type="hidden" name="status" value="hidden">
                                    <button type="submit" class="btn btn-primary btn-sm">Hide the discussion</button>
                                </form>
                            @endif
                            @if ($thread->status !== 'locked')
                                <form method="POST" action="{{ route('admin.moderation.threads.status', $thread) }}">
                                    @csrf <input type="hidden" name="report" value="{{ $report->id }}"><input type="hidden" name="status" value="locked">
                                    <button type="submit" class="btn btn-secondary btn-sm">Lock the discussion</button>
                                </form>
                            @endif
                            @if ($author->status === User::STATUS_ACTIVE && ! $author->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.moderation.users.suspend', $author) }}" onsubmit="return confirm('Suspend {{ $author->full_name }}? They will not be able to log in until reactivated.')">
                                    @csrf <input type="hidden" name="report" value="{{ $report->id }}">
                                    <button type="submit" class="btn btn-secondary btn-sm">Suspend {{ $author->full_name }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.moderation.reports.resolve', $report) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">Close with no action</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">
                        <p>No reports to handle. When a doctor or nurse reports a discussion or a reply, it appears here.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card span-4" aria-labelledby="handled-title">
            <div class="card-header">
                <div>
                    <h3 id="handled-title">Recently handled</h3>
                    <p>The last 10 closed reports.</p>
                </div>
            </div>
            <div class="card-body">
                @forelse ($handled as $report)
                    @php $thread = $report->post?->thread ?? $report->thread; @endphp
                    <div class="feedback-item">
                        <strong>{{ $report->post ? 'Reply' : 'Discussion' }}{{ $thread ? ' in '.Str::limit($thread->title, 50) : ' since deleted' }}</strong>
                        <p class="text-small text-secondary">Reported for "{{ Str::limit($report->reason, 80) }}". Closed by {{ $report->handler?->full_name ?? 'an admin' }}.</p>
                    </div>
                @empty
                    <p class="text-secondary">Nothing handled yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
