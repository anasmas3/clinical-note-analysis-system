<?php

namespace App\Http\Controllers;

use App\Models\ClinicalNote;
use App\Models\ForumPost;
use App\Models\ForumReport;
use App\Models\ForumThread;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The discussion forum (SDD screens 12 and 20, FR-42 to FR-45, sequence diagram 6.5).
 * Doctors and nurses write; the admin reads and moderates. An attached analysis is shown
 * without patient identifiers (NFR-11).
 */
class ForumController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    // ------------------------------------------------------------- reading

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $threads = ForumThread::query()
            ->with('author.role')
            ->withCount(['posts' => fn (Builder $p) => $p->where('is_hidden', false)])
            ->withMax('posts', 'created_at')
            ->when(! $request->user()->isAdmin(), fn (Builder $t) => $t->where('status', '!=', 'hidden'))
            ->when($q !== '', fn (Builder $t) => $t->where(fn (Builder $w) => $w->where('title', 'like', "%$q%")->orWhere('body', 'like', "%$q%")))
            ->get()
            // Latest activity first: the newest reply, or the thread itself when it has none
            ->sortByDesc(fn (ForumThread $t) => max((string) $t->created_at, (string) $t->posts_max_created_at))
            ->values();

        return view('forum.index', [
            'threads' => $threads,
            'q' => $q,
            'myNotes' => $this->attachableNotes($request->user()),
        ]);
    }

    public function show(Request $request, ForumThread $thread): View
    {
        abort_if($thread->status === 'hidden' && ! $request->user()->isAdmin(), 404);

        $thread->load(['author.role', 'posts.author.role', 'attachedNote.patient', 'attachedNote.entities.term', 'attachedNote.vitalSigns', 'attachedNote.alerts']);
        $myReports = ForumReport::where('reporter_id', $request->user()->id)->where('status', 'open')->get();

        return view('forum.show', [
            'thread' => $thread,
            'reportedThread' => $myReports->contains('thread_id', $thread->id),
            'reportedPosts' => $myReports->pluck('post_id')->filter()->all(),
            'openReports' => $request->user()->isAdmin() ? ForumReport::where('status', 'open')->where(fn ($r) => $r->where('thread_id', $thread->id)->orWhereIn('post_id', $thread->posts->pluck('id')))->count() : 0,
        ]);
    }

    /** "Discuss in forum" from the review page opens this with the analysis attached (FR-43). */
    public function create(Request $request): View
    {
        $note = $request->filled('note') ? $this->attachable($request->integer('note')) : null;

        return view('forum.create', [
            'note' => $note?->load(['patient', 'entities.term', 'vitalSigns', 'alerts']),
            'myNotes' => $this->attachableNotes($request->user()),
        ]);
    }

    // ------------------------------------------------------------- writing (doctors and nurses, FR-42)

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
            'attached_note_id' => ['nullable', 'integer'],
        ], [], ['body' => 'message']);
        if (! empty($data['attached_note_id'])) {
            $this->attachable((int) $data['attached_note_id']);
        }

        $thread = ForumThread::create($data + ['author_id' => $request->user()->id, 'status' => 'open']);
        $this->audit->log('create', $thread);

        return redirect()->route('forum.show', $thread)->with('status', 'Your discussion is posted.');
    }

    public function update(Request $request, ForumThread $thread): RedirectResponse
    {
        $this->authorOnly($request, $thread->author_id, $thread);
        $data = $request->validate(['title' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:10000']], [], ['body' => 'message']);

        $thread->update($data);
        $this->audit->log('update', $thread);

        return back()->with('status', 'Your discussion is updated.');
    }

    public function destroy(Request $request, ForumThread $thread): RedirectResponse
    {
        abort_unless($thread->author_id === $request->user()->id, 403);
        if ($thread->posts()->where('author_id', '!=', $thread->author_id)->exists()) {
            return back()->withErrors(['thread' => 'Others have replied, so this discussion stays. You can edit it, or report it if it should come down.']);
        }

        $this->audit->log('delete', $thread);
        $thread->delete();

        return redirect()->route('forum.index')->with('status', 'Your discussion is deleted.');
    }

    public function reply(Request $request, ForumThread $thread): RedirectResponse
    {
        abort_if($thread->status === 'hidden', 404);
        if ($thread->status === 'locked') {
            return back()->withErrors(['body' => 'This discussion is locked, so it takes no new replies.']);
        }
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']], [], ['body' => 'reply']);

        $post = $thread->posts()->create($data + ['author_id' => $request->user()->id]);
        $this->audit->log('create', $post);

        return redirect()->to(route('forum.show', $thread)."#post-{$post->id}")->with('status', 'Your reply is posted.');
    }

    public function updatePost(Request $request, ForumPost $post): RedirectResponse
    {
        $this->authorOnly($request, $post->author_id, $post->thread);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']], [], ['body' => 'reply']);

        $post->update($data + ['edited_at' => now()]);
        $this->audit->log('update', $post);

        return redirect()->to(route('forum.show', $post->thread_id)."#post-{$post->id}")->with('status', 'Your reply is updated.');
    }

    public function destroyPost(Request $request, ForumPost $post): RedirectResponse
    {
        abort_unless($post->author_id === $request->user()->id, 403);

        $this->audit->log('delete', $post);
        $post->delete();

        return redirect()->route('forum.show', $post->thread_id)->with('status', 'Your reply is deleted.');
    }

    // ------------------------------------------------------------- reporting (FR-44)

    public function reportThread(Request $request, ForumThread $thread): RedirectResponse
    {
        return $this->report($request, $thread->author_id, ['thread_id' => $thread->id], $thread);
    }

    public function reportPost(Request $request, ForumPost $post): RedirectResponse
    {
        return $this->report($request, $post->author_id, ['post_id' => $post->id], $post->thread);
    }

    private function report(Request $request, int $authorId, array $target, ForumThread $thread): RedirectResponse
    {
        abort_if($thread->status === 'hidden', 404);
        abort_if($authorId === $request->user()->id, 403, 'You cannot report your own writing.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $exists = ForumReport::where($target)->where('reporter_id', $request->user()->id)->where('status', 'open')->exists();
        if (! $exists) {
            $report = ForumReport::create($target + $data + ['reporter_id' => $request->user()->id, 'status' => 'open']);
            $this->audit->log('report', $report);
        }

        return back()->with('status', 'Thank you. A moderator will look at your report.');
    }

    // ------------------------------------------------------------- moderation (admin, FR-45)

    public function moderation(): View
    {
        $load = ['reporter', 'thread.author', 'post.author', 'post.thread'];

        return view('admin.moderation', [
            'open' => ForumReport::with($load)->where('status', 'open')->orderBy('created_at')->orderBy('id')->get(),
            'handled' => ForumReport::with([...$load, 'handler'])->where('status', 'resolved')->latest('id')->limit(10)->get(),
            'hiddenPosts' => ForumPost::where('is_hidden', true)->count(),
            'lockedThreads' => ForumThread::where('status', 'locked')->count(),
            'hiddenThreads' => ForumThread::where('status', 'hidden')->count(),
        ]);
    }

    public function togglePost(Request $request, ForumPost $post): RedirectResponse
    {
        $post->update(['is_hidden' => ! $post->is_hidden]);
        $this->audit->log($post->is_hidden ? 'hide' : 'unhide', $post);
        $this->resolveReports($request, ['post_id' => $post->id]);

        return back()->with('status', $post->is_hidden ? 'The reply is hidden. Its author and the admins can still see it.' : 'The reply is visible again.');
    }

    public function moderateDeletePost(Request $request, ForumPost $post): RedirectResponse
    {
        $this->resolveReports($request, ['post_id' => $post->id]);
        $this->audit->log('delete', $post);
        $post->delete();

        return back()->with('status', 'The reply is deleted.');
    }

    /** Lock, unlock, hide or show a thread: $status is the thread's new status. */
    public function setThreadStatus(Request $request, ForumThread $thread): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:'.implode(',', ForumThread::STATUSES)]])['status'];
        $action = match (true) {
            $status === 'locked' => 'lock',
            $status === 'hidden' => 'hide',
            $thread->status === 'locked' => 'unlock',
            default => 'unhide',
        };

        $thread->update(['status' => $status]);
        $this->audit->log($action, $thread);
        $this->resolveReports($request, ['thread_id' => $thread->id]);

        return back()->with('status', match ($action) {
            'lock' => 'The discussion is locked: people can read it but not reply.',
            'hide' => 'The discussion is hidden from doctors and nurses.',
            default => 'The discussion is open again.',
        });
    }

    public function moderateDeleteThread(Request $request, ForumThread $thread): RedirectResponse
    {
        $this->resolveReports($request, ['thread_id' => $thread->id]);
        $this->audit->log('delete', $thread);
        $thread->delete();

        return redirect()->route('admin.moderation')->with('status', 'The discussion and its replies are deleted.');
    }

    public function suspendAuthor(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot suspend your own account.');
        if ($user->status !== User::STATUS_ACTIVE) {
            return back()->withErrors(['user' => "{$user->full_name}'s account is not active, so it cannot be suspended."]);
        }

        $user->suspend();
        $this->audit->log('suspend', $user);
        $this->resolveReports($request, null);

        return back()->with('status', "{$user->full_name} is suspended and can no longer log in. User management can reactivate the account.");
    }

    /** Close a report with no action. */
    public function resolve(Request $request, ForumReport $report): RedirectResponse
    {
        $report->update(['status' => 'resolved', 'handled_by' => $request->user()->id]);
        $this->audit->log('resolve', $report);

        return back()->with('status', 'The report is closed with no action.');
    }

    /** Close the open reports on what was just moderated, and the report the admin acted from. */
    private function resolveReports(Request $request, ?array $target): void
    {
        $query = ForumReport::where('status', 'open');
        if ($target) {
            $query->where($target);
            if ($request->filled('report')) {
                $query->orWhere(fn ($q) => $q->where('id', $request->integer('report'))->where('status', 'open'));
            }
        } elseif ($request->filled('report')) {
            $query->where('id', $request->integer('report'));
        } else {
            return;
        }
        $query->update(['status' => 'resolved', 'handled_by' => $request->user()->id]);
    }

    // ------------------------------------------------------------- helpers

    /** Only the author edits, and not in a locked or hidden thread. */
    private function authorOnly(Request $request, int $authorId, ForumThread $thread): void
    {
        abort_unless($authorId === $request->user()->id, 403);
        abort_if($thread->status === 'hidden', 404);
        abort_if($thread->status === 'locked', 403, 'This discussion is locked.');
    }

    /** An analysis can be attached once the note has been analysed. */
    private function attachable(int $noteId): ClinicalNote
    {
        $note = ClinicalNote::find($noteId);
        abort_unless($note && in_array($note->status, [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED], true), 422, 'Only an analysed note can be attached.');

        return $note;
    }

    /** The user's own analysed notes, newest first, for the "attach an analysis" list. */
    private function attachableNotes(User $user)
    {
        return ClinicalNote::where('author_id', $user->id)
            ->whereIn('status', [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED])
            ->latest('created_at')->limit(30)->get(['id', 'note_type', 'created_at']);
    }
}
