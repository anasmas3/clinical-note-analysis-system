/* ===========================================
   CNAS - Discussion Forum Controller
   Thread listing, reply stream, PHI privacy warning,
   15-minute edit window, and post reporting.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const threadListContainer = document.getElementById('forumThreadList');
    const searchInput = document.getElementById('forumSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const threadViewContainer = document.getElementById('threadDetailView');
    const threadsListView = document.getElementById('threadsListSection');
    const newThreadForm = document.getElementById('newThreadForm');
    const phiNotice = document.getElementById('phiWarningBox');

    let allThreads = Services.Forum.getThreads();
    let currentViewingThreadId = null;

    function renderThreads() {
        if (!threadListContainer) return;

        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const selectedCat = categoryFilter ? categoryFilter.value : 'all';

        let filtered = allThreads.filter(t => {
            const matchesQuery = !query ||
                t.title.toLowerCase().includes(query) ||
                t.authorName.toLowerCase().includes(query) ||
                (t.tags && t.tags.some(tag => tag.toLowerCase().includes(query)));

            const matchesCat = (selectedCat === 'all') || (t.category === selectedCat);

            return matchesQuery && matchesCat;
        });

        if (filtered.length === 0) {
            threadListContainer.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">💬</div>
                    <h3>No discussion threads found</h3>
                    <p>Try modifying your search query or start a new clinical discussion thread.</p>
                </div>
            `;
            return;
        }

        threadListContainer.innerHTML = filtered.map(thread => {
            const dateStr = Utils.formatDate(thread.createdDate);
            const tagBadges = (thread.tags || []).map(tag => `<span class="tag">#${Utils.escapeHtml(tag)}</span>`).join(' ');

            return `
                <div class="card mb-sm" style="cursor: pointer; transition: all 0.2s;" onclick="openThread('${thread.id}')">
                    <div class="card-body" style="padding: var(--space-md);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-sm);">
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    ${thread.isPinned ? `<span class="badge badge-warning">📌 Pinned</span>` : ''}
                                    <span class="badge badge-teal">${Utils.escapeHtml(thread.category)}</span>
                                    <h3 style="font-size: 1rem; margin-bottom: 0; color: var(--color-dark-navy);">
                                        ${Utils.escapeHtml(thread.title)}
                                    </h3>
                                </div>
                                <p class="text-secondary text-xs" style="margin-bottom: var(--space-xs);">
                                    ${Utils.escapeHtml(thread.excerpt || '')}
                                </p>
                                <div style="display: flex; align-items: center; gap: var(--space-sm); font-size: 0.75rem; color: var(--color-text-secondary);">
                                    <span>By <strong>${Utils.escapeHtml(thread.authorName)}</strong></span> • 
                                    <span>${dateStr}</span> • 
                                    <span>💬 ${thread.replyCount} replies</span> • 
                                    <span>👁️ ${thread.viewCount} views</span>
                                </div>
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px;">
                                <div>${tagBadges}</div>
                                <span class="badge ${thread.isFollowing ? 'badge-primary' : 'badge-neutral'}" style="font-size: 0.7rem;">
                                    ${thread.isFollowing ? 'Following' : 'Follow'}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Open single thread view
    window.openThread = (threadId) => {
        currentViewingThreadId = threadId;
        const thread = Services.Forum.getThreadById(threadId);
        if (!thread) return;

        const posts = Services.Forum.getPostsForThread(threadId);

        document.getElementById('threadViewTitle').textContent = thread.title;
        document.getElementById('threadViewCategory').textContent = thread.category;
        document.getElementById('threadViewAuthor').textContent = thread.authorName;
        document.getElementById('threadViewDate').textContent = Utils.formatDateTime(thread.createdDate);

        // Follow button toggle
        const followBtn = document.getElementById('threadFollowBtn');
        if (followBtn) {
            followBtn.textContent = thread.isFollowing ? 'Following ✓' : '+ Follow Thread';
            followBtn.className = `btn btn-sm ${thread.isFollowing ? 'btn-teal' : 'btn-secondary'}`;
        }

        // Render posts
        const postsContainer = document.getElementById('threadPostsContainer');
        if (postsContainer) {
            postsContainer.innerHTML = posts.map(post => {
                const user = Services.Auth.getCurrentUser();
                const isMyPost = user && (user.id === post.authorId);

                return `
                    <div class="card mb-md" id="post-${post.id}">
                        <div class="card-body" style="padding: var(--space-md);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-sm); border-bottom: 1px solid var(--color-border-light); padding-bottom: 6px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span class="sidebar-avatar" style="width: 28px; height: 28px; font-size: 0.75rem;">${post.authorName.substring(0, 2).toUpperCase()}</span>
                                    <div>
                                        <strong style="font-size: 0.85rem;">${Utils.escapeHtml(post.authorName)}</strong>
                                        <span class="text-xs text-secondary" style="margin-left: 6px;">${Utils.formatDateTime(post.createdDate)}</span>
                                        ${post.editedDate ? `<span class="text-xs text-secondary" style="font-style: italic;"> (edited)</span>` : ''}
                                    </div>
                                </div>
                                <div style="display: flex; gap: 6px;">
                                    ${isMyPost ? `<button type="button" class="btn btn-sm btn-ghost" onclick="editPostDemo('${post.id}')" title="15-minute editing window active (SRS §3.2)">✏️ Edit</button>` : ''}
                                    <button type="button" class="btn btn-sm btn-ghost text-error" onclick="reportPostDemo('${post.id}')" title="Report for moderation">🚩 Report</button>
                                </div>
                            </div>
                            <div style="font-size: 0.9rem; line-height: 1.6; white-space: pre-wrap;">${Utils.escapeHtml(post.content)}</div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        threadsListView.classList.add('hidden');
        threadViewContainer.classList.remove('hidden');
    };

    window.closeThreadView = () => {
        threadViewContainer.classList.add('hidden');
        threadsListView.classList.remove('hidden');
        allThreads = Services.Forum.getThreads();
        renderThreads();
    };

    window.toggleFollowCurrentThread = () => {
        if (!currentViewingThreadId) return;
        const thread = Services.Forum.getThreadById(currentViewingThreadId);
        if (thread) {
            thread.isFollowing = !thread.isFollowing;
            window.openThread(currentViewingThreadId);
            Utils.showToast(thread.isFollowing ? 'Thread added to your monitored discussions.' : 'Unfollowed thread notifications.', 'info');
        }
    };

    // Reply Form
    const replyForm = document.getElementById('postReplyForm');
    if (replyForm) {
        replyForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const textarea = document.getElementById('replyContent');
            const content = textarea.value.trim();

            if (!content) return;

            // Simulated PHI safety check
            if (/\b(john|mary|19\d\d|20\d\d|mr\.|mrs\.)\b/i.test(content) && content.includes('patient')) {
                if (!confirm('PHI Safety Warning: Your post appears to reference identifiable patient details. Ensure all names and medical identifiers are completely de-identified. Proceed?')) {
                    return;
                }
            }

            Services.Forum.addReply(currentViewingThreadId, content);
            textarea.value = '';
            Utils.showToast('Reply published successfully (15-minute edit window active).', 'success');
            window.openThread(currentViewingThreadId);
        });
    }

    // New Thread Modal
    window.openNewThreadModal = () => {
        Utils.showModal('newThreadModal');
    };

    if (newThreadForm) {
        newThreadForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const title = document.getElementById('threadTitle').value.trim();
            const category = document.getElementById('threadCategory').value;
            const content = document.getElementById('threadContent').value.trim();
            const tags = document.getElementById('threadTags').value.split(',').map(t => t.trim()).filter(Boolean);

            if (!title || !content) {
                Utils.showToast('Please provide both a title and topic content.', 'error');
                return;
            }

            const newT = Services.Forum.createThread({ title, category, content, tags });
            Utils.hideModal('newThreadModal');
            newThreadForm.reset();
            allThreads = Services.Forum.getThreads();
            renderThreads();
            Utils.showToast('Discussion thread created successfully!', 'success');
        });
    }

    window.reportPostDemo = (postId) => {
        const reason = prompt('Please specify reason for reporting this clinical post:', 'Potential patient identifiable information (PHI)');
        if (reason) {
            Services.Forum.reportPost(postId, reason);
            Utils.showToast('Post queued for administrator review and moderation.', 'warning');
        }
    };

    window.editPostDemo = (postId) => {
        alert('SRS §3.2 Feature: Post editing is permitted within a 15-minute window following initial publication.');
    };

    if (searchInput) searchInput.addEventListener('input', renderThreads);
    if (categoryFilter) categoryFilter.addEventListener('change', renderThreads);

    renderThreads();
});
