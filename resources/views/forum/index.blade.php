{{-- Discussion forum (SDD screen 12, FR-42): every discussion, latest activity first. --}}
@php $canWrite = ! auth()->user()->isAdmin(); @endphp
<x-app-layout title="Discussion Forum">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Discussion forum</h1>
            <p>Doctors and nurses discuss notes and the analysis. An attached analysis never shows who the patient is.</p>
        </div>
    </div>

    @if ($canWrite)
        <div class="flex gap-sm mb-md">
            <a href="{{ route('forum.create') }}" class="btn btn-primary"><x-icon name="forum" /> Start a discussion</a>
        </div>
    @endif

    <section class="card" aria-labelledby="threads-title">
        <div class="card-header">
            <div>
                <h3 id="threads-title">Discussions</h3>
                <p>{{ $threads->count() }} {{ Str::plural('discussion', $threads->count()) }}{{ $q !== '' ? " matching \"$q\"" : '' }}.</p>
            </div>
            <form method="GET" action="{{ route('forum.index') }}" class="flex gap-sm" role="search">
                <label for="q" class="sr-only">Search discussions</label>
                <input type="search" id="q" name="q" value="{{ $q }}" class="form-input" placeholder="Search titles and messages">
                <button type="submit" class="btn btn-secondary">Search</button>
            </form>
        </div>
        <div class="card-body">
            @forelse ($threads as $thread)
                <article class="thread-item">
                    <div class="thread-item-main">
                        <h4><a href="{{ route('forum.show', $thread) }}">{{ $thread->title }}</a></h4>
                        <p class="text-secondary">{{ Str::limit($thread->body, 170) }}</p>
                        <p class="text-small text-secondary">
                            {{ $thread->author->full_name }}, {{ $thread->author->role->label() }}. Started {{ $thread->created_at->format('j M Y') }}.
                        </p>
                    </div>
                    <div class="thread-item-side">
                        <span class="thread-replies"><strong>{{ $thread->posts_count }}</strong> {{ Str::plural('reply', $thread->posts_count) }}</span>
                        <div class="flex gap-xs">
                            @if ($thread->attached_note_id)<span class="badge badge-info">Analysis attached</span>@endif
                            @if ($thread->status === 'locked')<span class="badge badge-neutral">Locked</span>@endif
                            @if ($thread->status === 'hidden')<span class="badge badge-warning">Hidden</span>@endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    @if ($q !== '')
                        <p>No discussion matches "{{ $q }}". <a href="{{ route('forum.index') }}">Show all discussions</a>.</p>
                    @else
                        <p>No discussions yet. @if ($canWrite)<a href="{{ route('forum.create') }}">Start the first one</a>.@endif</p>
                    @endif
                </div>
            @endforelse
        </div>
    </section>
</x-app-layout>
