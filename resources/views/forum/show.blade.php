{{--
    One discussion (SDD screen 12, FR-42 to FR-45): the opening message, an attached analysis without
    patient identifiers, the replies, and a reply box. Authors edit and delete their own writing,
    others report it, and the admin moderates from here or from the moderation queue.
--}}
@php
    $me = auth()->user();
    $isAdmin = $me->isAdmin();
    $canWrite = ! $isAdmin;
    $locked = $thread->status === 'locked';
    $visiblePosts = $isAdmin ? $thread->posts : $thread->posts->filter(fn ($p) => ! $p->is_hidden || $p->author_id === $me->id);
    $hiddenCount = $thread->posts->count() - $visiblePosts->count();
@endphp
<x-app-layout title="Discussion">
    <div class="page-header">
        <div class="page-header-left">
            <p class="text-small"><a href="{{ route('forum.index') }}">Discussion forum</a></p>
            <h1>{{ $thread->title }}</h1>
            <p>
                Started by {{ $thread->author->full_name }}, {{ $thread->author->role->label() }}, on {{ $thread->created_at->format('j M Y, H:i') }}.
                {{ $thread->posts->count() }} {{ Str::plural('reply', $thread->posts->count()) }}.
            </p>
        </div>
    </div>

    @include('partials.form-errors')

    @if ($locked)
        <div class="alert alert-info mb-md" role="note"><div class="alert-content">This discussion is locked by a moderator. You can read it, but it takes no new replies or edits.</div></div>
    @elseif ($thread->status === 'hidden')
        <div class="alert alert-warning mb-md" role="note"><div class="alert-content">This discussion is hidden: doctors and nurses can't see it.</div></div>
    @endif

    @if ($isAdmin)
        <section class="card mb-md moderation-bar" aria-label="Moderation">
            <div class="card-body flex gap-sm flex-wrap items-center">
                <span class="text-secondary">
                    Moderation.
                    @if ($openReports)<a href="{{ route('admin.moderation') }}">{{ $openReports }} open {{ Str::plural('report', $openReports) }}</a> on this discussion.@else No open reports here.@endif
                </span>
                <form method="POST" action="{{ route('admin.moderation.threads.status', $thread) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $locked ? 'open' : 'locked' }}">
                    <button type="submit" class="btn btn-secondary btn-sm">{{ $locked ? 'Unlock' : 'Lock' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.moderation.threads.status', $thread) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $thread->status === 'hidden' ? 'open' : 'hidden' }}">
                    <button type="submit" class="btn btn-secondary btn-sm">{{ $thread->status === 'hidden' ? 'Show again' : 'Hide' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.moderation.threads.destroy', $thread) }}" onsubmit="return confirm('Delete this discussion and all its replies? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Delete discussion</button>
                </form>
            </div>
        </section>
    @endif

    <article class="card forum-post forum-opening" aria-label="Opening message">
        <div class="card-body">
            <div class="forum-post-body">{!! nl2br(e($thread->body)) !!}</div>

            @if ($thread->attachedNote)
                @include('forum.partials.analysis', ['note' => $thread->attachedNote])
            @endif

            <div class="forum-post-actions">
                @if ($thread->author_id === $me->id && ! $locked)
                    <details class="inline-details">
                        <summary class="btn btn-ghost btn-sm">Edit</summary>
                        <form method="POST" action="{{ route('forum.update', $thread) }}" class="forum-edit-form">
                            @csrf @method('PATCH')
                            <label for="edit-title" class="form-label">Title</label>
                            <input type="text" id="edit-title" name="title" value="{{ $thread->title }}" maxlength="150" required class="form-input">
                            <label for="edit-body" class="form-label">Message</label>
                            <textarea id="edit-body" name="body" rows="6" required class="form-textarea">{{ $thread->body }}</textarea>
                            <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('forum.destroy', $thread) }}" onsubmit="return confirm('Delete your discussion? This cannot be undone.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm">Delete</button>
                    </form>
                @elseif ($canWrite && $thread->author_id !== $me->id)
                    @include('forum.partials.report', ['action' => route('forum.report', $thread), 'reported' => $reportedThread, 'what' => 'discussion', 'id' => 'thread'])
                @endif
                @if ($isAdmin && $thread->author->status === \App\Models\User::STATUS_ACTIVE && ! $thread->author->is($me))
                    <form method="POST" action="{{ route('admin.moderation.users.suspend', $thread->author) }}" onsubmit="return confirm('Suspend {{ $thread->author->full_name }}? They will not be able to log in until reactivated.')">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Suspend the author</button>
                    </form>
                @endif
            </div>
        </div>
    </article>

    <section class="forum-replies" aria-labelledby="replies-title">
        <h2 id="replies-title" class="section-title">Replies</h2>

        @forelse ($visiblePosts as $post)
            <article class="card forum-post {{ $post->is_hidden ? 'is-hidden' : '' }}" id="post-{{ $post->id }}">
                <div class="card-body">
                    <div class="forum-post-head">
                        <div>
                            <strong>{{ $post->author->full_name }}</strong>
                            <span class="text-secondary">{{ $post->author->role->label() }}, {{ $post->created_at->format('j M Y, H:i') }}{{ $post->edited_at ? ', edited' : '' }}.</span>
                        </div>
                        @if ($post->is_hidden)<span class="badge badge-warning">Hidden by a moderator</span>@endif
                    </div>
                    <div class="forum-post-body">{!! nl2br(e($post->body)) !!}</div>

                    <div class="forum-post-actions">
                        @if ($post->author_id === $me->id && ! $locked)
                            <details class="inline-details">
                                <summary class="btn btn-ghost btn-sm">Edit</summary>
                                <form method="POST" action="{{ route('forum.posts.update', $post) }}" class="forum-edit-form">
                                    @csrf @method('PATCH')
                                    <label for="edit-post-{{ $post->id }}" class="form-label">Your reply</label>
                                    <textarea id="edit-post-{{ $post->id }}" name="body" rows="4" required class="form-textarea">{{ $post->body }}</textarea>
                                    <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('forum.posts.destroy', $post) }}" onsubmit="return confirm('Delete your reply? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-sm">Delete</button>
                            </form>
                        @elseif ($canWrite && $post->author_id !== $me->id)
                            @include('forum.partials.report', ['action' => route('forum.posts.report', $post), 'reported' => in_array($post->id, $reportedPosts, true), 'what' => 'reply', 'id' => "post-{$post->id}"])
                        @endif

                        @if ($isAdmin)
                            <form method="POST" action="{{ route('admin.moderation.posts.toggle', $post) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">{{ $post->is_hidden ? 'Show again' : 'Hide' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.moderation.posts.destroy', $post) }}" onsubmit="return confirm('Delete this reply? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-sm">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="text-secondary">No replies yet.@if ($canWrite && ! $locked) Be the first to reply.@endif</p>
        @endforelse

        @if ($hiddenCount)
            <p class="text-secondary text-small">{{ $hiddenCount }} {{ Str::plural('reply', $hiddenCount) }} hidden by a moderator.</p>
        @endif

        @if ($canWrite && ! $locked)
            <section class="card" aria-labelledby="reply-title">
                <div class="card-header"><h3 id="reply-title">Reply</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('forum.reply', $thread) }}">
                        @csrf
                        <label for="reply" class="sr-only">Your reply</label>
                        <textarea id="reply" name="body" rows="4" required class="form-textarea" placeholder="Share what you think. Don't name the patient.">{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-primary mt-sm">Post reply</button>
                    </form>
                </div>
            </section>
        @endif
    </section>
</x-app-layout>
