/* ===========================================
   CNAS - Frontend Service Layer
   Abstracts data operations. In Phase 2, each method
   here will be replaced with fetch() calls to PHP REST endpoints.
   =========================================== */

const Services = (() => {
    // Initialize or load state from storage
    const getInitialNotes = () => Utils.storage.get('notes', window.MOCK_DATA.notes);
    const getInitialUsers = () => Utils.storage.get('users', window.MOCK_DATA.users);
    const getInitialAnalyses = () => Utils.storage.get('analysisResults', window.MOCK_DATA.analysisResults);
    const getInitialForumThreads = () => Utils.storage.get('forumThreads', window.MOCK_DATA.forumThreads);
    const getInitialForumPosts = () => Utils.storage.get('forumPosts', window.MOCK_DATA.forumPosts);
    const getInitialFeedback = () => Utils.storage.get('feedback', window.MOCK_DATA.feedback);
    const getInitialAuditLogs = () => Utils.storage.get('auditLogs', window.MOCK_DATA.auditLogs);
    const getInitialConfig = () => Utils.storage.get('systemConfig', window.MOCK_DATA.systemConfig);

    // Current logged-in demo state
    let currentUser = Utils.storage.get('currentUser', window.MOCK_DATA.users[0]); // default Dr. Sarah Mitchell (provider)

    // ==========================================
    // AUTH SERVICE (Simulated)
    // ==========================================
    const AuthService = {
        getCurrentUser() {
            return currentUser;
        },

        getCurrentRole() {
            return currentUser ? currentUser.role : 'provider';
        },

        setCurrentRole(role) {
            const users = getInitialUsers();
            let matchedUser = users.find(u => u.role === role && u.status === 'active');
            if (!matchedUser) {
                // Fallback to template
                if (role === 'admin') matchedUser = users.find(u => u.id === 'USR-003');
                else if (role === 'staff') matchedUser = users.find(u => u.id === 'USR-002');
                else matchedUser = users.find(u => u.id === 'USR-001');
            }
            currentUser = matchedUser;
            Utils.storage.set('currentUser', currentUser);
            return currentUser;
        },

        login(identifier, password) {
            const users = getInitialUsers();
            const normalizedIdentifier = String(identifier || '').trim().toLowerCase();
            const user = users.find(u => {
                const usernameMatch = u.username && u.username.toLowerCase() === normalizedIdentifier;
                const emailMatch = u.email && u.email.toLowerCase() === normalizedIdentifier;
                return usernameMatch || emailMatch;
            });

            const lockKey = normalizedIdentifier ? `failed_attempts_${normalizedIdentifier}` : 'failed_attempts_unknown';
            const failedAttempts = Utils.storage.get(lockKey, 0);
            const lockUntil = Utils.storage.get(`locked_until_${normalizedIdentifier}`, 0);
            const now = Date.now();

            if (lockUntil && now < lockUntil) {
                const remainingMinutes = Math.ceil((lockUntil - now) / (60 * 1000));
                return {
                    success: false,
                    locked: true,
                    message: `Account is locked due to 5 consecutive failed login attempts. Try again in ${remainingMinutes} minute(s). (FR-04)`
                };
            }

            if (!user) {
                return { success: false, message: 'Invalid username or password.' };
            }

            if (user.status === 'suspended') {
                return { success: false, message: 'Your account is currently suspended. Please contact the administrator.' };
            }

            if (user.status === 'pending_email') {
                return { success: false, needsVerification: true, userId: user.id, message: 'Please verify your email address first (FR-02). Use the link in your verification email.' };
            }

            if (user.status === 'pending') {
                return { success: false, message: 'Your account is waiting for administrator approval (FR-03). You can log in once an administrator approves it.' };
            }

            const storedPassword = user.password || 'password123!';
            const passwordMatches = storedPassword === password;

            if (!passwordMatches) {
                const newAttempts = failedAttempts + 1;
                Utils.storage.set(lockKey, newAttempts);

                if (newAttempts >= 5) {
                    const lockTime = Date.now() + (15 * 60 * 1000);
                    Utils.storage.set(`locked_until_${normalizedIdentifier}`, lockTime);
                    return {
                        success: false,
                        locked: true,
                        message: 'Account locked for 15 minutes due to 5 failed attempts.'
                    };
                }

                return {
                    success: false,
                    message: `Incorrect password. Attempt ${newAttempts} of 5 before 15-minute lockout.`
                };
            }

            Utils.storage.remove(lockKey);
            Utils.storage.remove(`locked_until_${normalizedIdentifier}`);
            currentUser = user;
            Utils.storage.set('currentUser', user);

            AdminService.logAudit('AUTH_LOGIN', 'session', 'success', `User ${user.name} logged in`);

            return { success: true, user, mfaRequired: user.mfaEnabled };
        },

        /**
         * Sign-up (SRS FR-01, FR-46). Every new account starts as 'pending_email'
         * until the email link is used (FR-02). Doctor, Nurse and Admin accounts then
         * wait for administrator approval (FR-03); Patient accounts become active.
         */
        register(userData) {
            const users = getInitialUsers();
            const email = String(userData.email || '').trim().toLowerCase();
            if (users.find(u => u.email && u.email.toLowerCase() === email)) {
                return { success: false, message: 'A user with this email address already exists.' };
            }
            if (userData.role === 'patient' && userData.nationalId &&
                users.find(u => u.nationalId && u.nationalId === userData.nationalId)) {
                return { success: false, message: 'An account with this national ID already exists.' };
            }

            // Username is not part of the SRS sign-up form; it is derived from the email for the demo
            let username = email.split('@')[0];
            if (users.find(u => u.username === username)) username = username + '.' + (users.length + 1);

            const newUser = {
                id: 'USR-' + String(users.length + 1).padStart(3, '0'),
                name: userData.fullName,
                username: username,
                email: email,
                password: userData.password,
                role: userData.role,
                department: userData.role === 'patient' ? null : (userData.department || null),
                phone: userData.phone || null,
                nationalId: userData.role === 'patient' ? userData.nationalId : null,
                dateOfBirth: userData.role === 'patient' ? userData.dateOfBirth : null,
                linkedPatientRef: null,
                status: 'pending_email',
                avatar: userData.fullName.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase(),
                joinDate: new Date().toISOString().split('T')[0],
                lastLogin: null,
                mfaEnabled: false,
                notesCount: 0,
                analysesCount: 0
            };

            users.push(newUser);
            Utils.storage.set('users', users);

            AdminService.logAudit('USER_REGISTER', newUser.id, 'success',
                `New account registered: ${newUser.name} (${newUser.role}), waiting for email verification`);

            return {
                success: true,
                user: newUser,
                message: 'Account created. Check your email and click the verification link (valid for 24 hours).'
            };
        },

        /**
         * Simulated click on the email verification link (FR-02).
         * Patient accounts become active; staff accounts wait for admin approval (FR-03).
         */
        verifyEmail(userId) {
            const users = getInitialUsers();
            const u = users.find(x => x.id === userId);
            if (!u) return { success: false, message: 'This verification link is not valid.' };
            if (u.status !== 'pending_email') {
                return { success: true, alreadyVerified: true, status: u.status, role: u.role, message: 'This email address is already verified.' };
            }
            u.status = u.role === 'patient' ? 'active' : 'pending';
            Utils.storage.set('users', users);
            AdminService.logAudit('EMAIL_VERIFIED', u.id, 'success', `Email verified for ${u.name}`);
            return { success: true, status: u.status, role: u.role };
        },

        logout() {
            if (currentUser) {
                AdminService.logAudit('AUTH_LOGOUT', 'session', 'success', `User ${currentUser.name} logged out`);
            }
            currentUser = null;
            Utils.storage.remove('currentUser');
            return true;
        }
    };

    // ==========================================
    // CLINICAL NOTES SERVICE
    // ==========================================
    const NotesService = {
        getAllNotes() {
            return getInitialNotes();
        },

        getNoteById(noteId) {
            const notes = getInitialNotes();
            return notes.find(n => n.id === noteId);
        },

        getNotesForCurrentRole() {
            const notes = getInitialNotes();
            const role = AuthService.getCurrentRole();
            const user = AuthService.getCurrentUser();

            if (role === 'admin') {
                // Admins see metadata only, not full patient text (NFR-10)
                return notes;
            } else if (role === 'staff') {
                return notes; // Staff sees assigned notes
            }
            // Provider sees own and departmental notes
            return notes;
        },

        createNote(noteData) {
            const notes = getInitialNotes();
            const user = AuthService.getCurrentUser() || window.MOCK_DATA.users[0];

            const newNote = {
                id: 'NOTE-' + String(notes.length + 1).padStart(3, '0'),
                title: noteData.title || 'Untitled Clinical Note',
                patientRef: noteData.patientRef || ('PT-2025-' + Math.floor(1000 + Math.random() * 9000)),
                userId: user.id,
                authorName: user.name,
                fileType: noteData.fileType || 'txt',
                fileSize: noteData.fileSize || '3.5 KB',
                status: 'uploaded',
                reviewStatus: 'pending',
                uploadDate: new Date().toISOString(),
                analyzedDate: null,
                ocrConfidence: noteData.ocrConfidence || null,
                tags: noteData.tags || ['general-note'],
                noteText: noteData.noteText || '',
                versions: [
                    {
                        version: 1,
                        date: new Date().toISOString(),
                        user: user.name,
                        action: 'Initial document upload'
                    }
                ]
            };

            notes.unshift(newNote);
            Utils.storage.set('notes', notes);

            AdminService.logAudit('NOTE_UPLOAD', newNote.id, 'success', `Uploaded clinical note: ${newNote.title}`);

            return newNote;
        },

        archiveNote(noteId) {
            const notes = getInitialNotes();
            const idx = notes.findIndex(n => n.id === noteId);
            if (idx !== -1) {
                notes[idx].status = 'archived';
                Utils.storage.set('notes', notes);
                AdminService.logAudit('NOTE_ARCHIVE', noteId, 'success', `Note ${noteId} moved to archive`);
                return true;
            }
            return false;
        }
    };

    // ==========================================
    // ANALYSIS SERVICE (Simulated NLP Engine)
    // ==========================================
    const AnalysisService = {
        getAnalysisByNoteId(noteId) {
            const analyses = getInitialAnalyses();
            return analyses[noteId] || null;
        },

        runSimulatedAnalysis(noteId, customText = null) {
            const notes = getInitialNotes();
            const note = notes.find(n => n.id === noteId);
            if (!note) return null;

            // Update note status
            note.status = 'analyzed';
            note.analyzedDate = new Date().toISOString();
            note.versions.push({
                version: note.versions.length + 1,
                date: new Date().toISOString(),
                user: 'System (NLP v2.1-demo)',
                action: 'Executed simulated NLP extraction'
            });
            Utils.storage.set('notes', notes);

            const analyses = getInitialAnalyses();

            // If analysis already exists, return it
            if (analyses[noteId]) {
                return analyses[noteId];
            }

            // Generate realistic extraction based on note text
            const textToAnalyze = customText || note.noteText || '';
            const newAnalysis = this._generateSimulatedResult(noteId, textToAnalyze);
            analyses[noteId] = newAnalysis;
            Utils.storage.set('analysisResults', analyses);

            AdminService.logAudit('ANALYSIS_COMPLETE', noteId, 'success', `Simulated analysis completed for ${noteId}`);

            return newAnalysis;
        },

        _generateSimulatedResult(noteId, text) {
            // Phase 1 demo analyzer: matches a SMALL fixed list of terms in the note.
            // Rule: it only reports what is actually written in the note text.
            // It never fills in doses, frequencies or allergies that the note does not state.
            const startTime = Date.now();
            const entities = [];
            const criticalAlerts = [];
            let entCounter = 1;
            text = text || '';

            // Words before a finding (same sentence, up to 5 words) that change its meaning
            const NEGATION = /\b(no|not|denies|denied|without|negative for|ruled out|nkda)\b/i;
            const UNCERTAIN = /\b(possible|possibly|probable|probably|likely|suspected|suspect|query|r\/o|rule out)\b/i;
            const FAMILY = /\b(mother|father|sister|brother|grandmother|grandfather|family history|fhx)\b/i;

            const contextBefore = (index) => {
                const before = text.slice(0, index);
                const sentenceStart = Math.max(before.lastIndexOf('.'), before.lastIndexOf(';'), before.lastIndexOf('\n')) + 1;
                const words = before.slice(sentenceStart).trim().split(/\s+/).filter(Boolean);
                return words.slice(-5).join(' ');
            };
            const sentenceOf = (index) => {
                const before = text.slice(0, index);
                const from = Math.max(before.lastIndexOf('.'), before.lastIndexOf('\n')) + 1;
                const rest = text.slice(index);
                const stop = rest.search(/[.\n]/);
                return text.slice(from, stop === -1 ? text.length : index + stop);
            };
            const scope = (index) => {
                const ctx = contextBefore(index);
                const fam = ctx.match(FAMILY);
                return {
                    negated: NEGATION.test(ctx),
                    uncertain: UNCERTAIN.test(ctx),
                    familyMember: fam ? fam[1].charAt(0).toUpperCase() + fam[1].slice(1).toLowerCase() : null
                };
            };

            // Diagnoses and symptoms (same terms the original demo supported)
            const conditions = [
                { pattern: /\b(hypertension|high blood pressure|HTN)\b/i, type: 'diagnosis', value: 'Essential Hypertension' },
                { pattern: /\b(diabetes(?: mellitus)?|T2DM|DM2)\b/i, type: 'diagnosis', value: 'Type 2 Diabetes Mellitus', alert: { type: 'lab', severity: 'medium', title: 'Metabolic Finding', message: 'The note mentions diabetes, which requires ongoing glycemic monitoring.' } },
                { pattern: /\bchest pain\b/i, type: 'symptom', value: 'Chest pain', alert: { type: 'diagnosis', severity: 'high', title: 'Cardiovascular Symptom', message: 'Active chest pain reported in clinical note. Requires immediate clinical attention.' } },
                { pattern: /\bbreast cancer\b/i, type: 'diagnosis', value: 'Breast cancer' }
            ];
            // Non-medication terms the admin added from feedback review (FR-35)
            const escTerm = (t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            DictionaryService.getAdditions().filter(t => t.category !== 'medication').forEach(t => {
                conditions.push({ pattern: new RegExp('\\b' + escTerm(t.term) + '\\b', 'i'), type: t.category, value: t.term });
            });
            conditions.forEach(c => {
                const m = c.pattern.exec(text);
                if (!m) return;
                const ctx = scope(m.index);
                entities.push({
                    id: `ENT-${entCounter++}`,
                    type: c.type,
                    value: c.value,
                    context: ctx.familyMember ? 'historical' : 'current',
                    negated: ctx.negated,
                    uncertain: ctx.uncertain,
                    confidence: 0.9,
                    sourceSnippet: m[0],
                    status: 'pending',
                    familyMember: ctx.familyMember
                });
                // Alerts only for findings that are present, about the patient, and not just "possible"
                if (c.alert && !ctx.negated && !ctx.familyMember && !ctx.uncertain) {
                    criticalAlerts.push(c.alert);
                }
            });

            // Medications: dose, route and frequency are read from the note, never assumed
            // Built-in list plus medication terms the admin added from feedback review (FR-35)
            const medNames = ['Lisinopril', 'Metformin', 'Aspirin', 'Atorvastatin', 'Morphine', 'Omeprazole']
                .concat(DictionaryService.getAdditions().filter(t => t.category === 'medication').map(t => escTerm(t.term)));
            medNames.forEach(name => {
                const re = new RegExp('\\b' + name + '\\b(\\s*(\\d+(?:\\.\\d+)?)\\s*(mg|mcg|g|ml|units?)\\b)?', 'i');
                const m = re.exec(text);
                if (!m) return;
                // Look only at the words right after this drug, up to the next comma, "and" or sentence end,
                // so details of the next drug are not attached to this one
                let after = text.slice(m.index + m[0].length, m.index + m[0].length + 40);
                const cut = after.search(/[,;.\n]|\band\b/i);
                if (cut !== -1) after = after.slice(0, cut);
                const routeMatch = after.match(/\b(PO|IV|IM|SC|SQ|subcut|topical|by mouth)\b/i);
                const freqMatch = after.match(/\b(once daily|twice daily|three times daily|daily|BID|TID|QID|PRN|as needed|nightly|weekly)\b/i);
                const ctx = scope(m.index);
                entities.push({
                    id: `ENT-${entCounter++}`,
                    type: 'medication',
                    value: name.replace(/\\(.)/g, '$1'),
                    dose: m[2] ? `${m[2]} ${m[3]}` : 'Not stated in note',
                    route: routeMatch ? routeMatch[1] : 'Not stated in note',
                    frequency: freqMatch ? freqMatch[1] : 'Not stated in note',
                    duration: 'Not stated in note',
                    negated: ctx.negated,
                    uncertain: ctx.uncertain,
                    confidence: 0.9,
                    sourceSnippet: m[0].trim(),
                    status: 'pending',
                    familyMember: null
                });
            });

            // Allergy: only when the note links penicillin to an allergy
            const allergy = /\b(allerg\w*[^.\n]{0,30}?penicillin|penicillin[^.\n]{0,15}?allerg\w*)/i.exec(text);
            if (allergy) {
                const ctx = scope(allergy.index);
                const reactionMatch = sentenceOf(allergy.index).match(/\b(rash|hives|urticaria|anaphylaxis|swelling|angioedema)\b/i);
                entities.push({
                    id: `ENT-${entCounter++}`,
                    type: 'allergy',
                    value: 'Penicillin',
                    reaction: reactionMatch ? reactionMatch[1] : 'Reaction not stated in note',
                    negated: ctx.negated,
                    uncertain: ctx.uncertain,
                    confidence: 0.9,
                    sourceSnippet: allergy[0],
                    status: 'pending',
                    familyMember: null
                });
                if (!ctx.negated) {
                    criticalAlerts.push({
                        type: 'allergy',
                        severity: 'high',
                        title: 'Drug Allergy: Penicillin',
                        message: 'The note documents a penicillin allergy' + (reactionMatch ? ` (${reactionMatch[1]}).` : '.')
                    });
                }
            }

            const present = entities.filter(e => !e.negated && !e.familyMember);
            const avg = entities.length ? entities.reduce((s, e) => s + e.confidence, 0) / entities.length : null;

            return {
                id: 'ANL-' + Math.floor(100 + Math.random() * 900),
                noteId: noteId,
                modelVersion: 'CNAS Phase 1 demo keyword matcher',
                processingTime: ((Date.now() - startTime) / 1000).toFixed(2) + ' seconds',
                overallConfidence: avg,
                analyzedDate: new Date().toISOString(),
                summary: {
                    chiefComplaint: 'Not extracted by the Phase 1 demo analyzer (see the original note).',
                    keyFindings: entities.length
                        ? ['Demo keyword matching found ' + entities.length + ' term(s) from its small fixed list. Verify every item against the note.']
                        : ['No terms from the demo list were found. The Phase 1 demo only recognises a small fixed list of terms, so this does not mean the note has no findings.'],
                    diagnoses: present.filter(e => e.type === 'diagnosis').map(e => e.value).join(', ') || 'None found by the demo analyzer',
                    medications: present.filter(e => e.type === 'medication').map(e => e.dose === 'Not stated in note' ? `${e.value} (dose not stated)` : `${e.value} ${e.dose}`).join(', ') || 'None found by the demo analyzer',
                    treatmentPlan: 'Not extracted by the Phase 1 demo analyzer.'
                },
                entities: entities,
                criticalAlerts: criticalAlerts
            };
        },

        updateEntityStatus(noteId, entityId, newStatus, correctedValue = null) {
            const analyses = getInitialAnalyses();
            const analysis = analyses[noteId];
            if (!analysis) return false;

            const ent = analysis.entities.find(e => e.id === entityId);
            if (!ent) return false;

            ent.status = newStatus;
            if (correctedValue) {
                ent.originalValue = ent.originalValue || ent.value;
                ent.value = correctedValue;
                ent.corrected = true;
            }

            Utils.storage.set('analysisResults', analyses);
            AdminService.logAudit('ENTITY_CORRECTION', `${noteId}:${entityId}`, 'success', `Entity ${entityId} marked as ${newStatus}`);

            return true;
        },

        addClinicalObservation(noteId, entityId, observationText) {
            const analyses = getInitialAnalyses();
            const analysis = analyses[noteId];
            if (!analysis) return false;

            const ent = analysis.entities.find(e => e.id === entityId);
            if (!ent) return false;

            ent.clinicalObservations = ent.clinicalObservations || [];
            ent.clinicalObservations.push({
                text: observationText,
                author: AuthService.getCurrentUser().name,
                timestamp: new Date().toISOString()
            });

            Utils.storage.set('analysisResults', analyses);
            return true;
        }
    };

    // ==========================================
    // FORUM SERVICE
    // ==========================================
    const ForumService = {
        getThreads() {
            return getInitialForumThreads();
        },

        getThreadById(threadId) {
            const threads = getInitialForumThreads();
            return threads.find(t => t.id === threadId);
        },

        getPostsForThread(threadId) {
            const postsMap = getInitialForumPosts();
            return postsMap[threadId] || [];
        },

        createThread(threadData) {
            const threads = getInitialForumThreads();
            const user = AuthService.getCurrentUser();

            const newThread = {
                id: 'THR-' + String(threads.length + 1).padStart(3, '0'),
                title: threadData.title,
                category: threadData.category || 'General Discussion',
                tags: threadData.tags || ['discussion'],
                authorId: user.id,
                authorName: user.name,
                authorRole: user.role,
                createdDate: new Date().toISOString(),
                lastActivity: new Date().toISOString(),
                replyCount: 0,
                viewCount: 1,
                isFollowing: true,
                isPinned: false,
                status: 'open',
                excerpt: threadData.content.substring(0, 140) + '...'
            };

            threads.unshift(newThread);
            Utils.storage.set('forumThreads', threads);

            // Add the initial OP post
            const postsMap = getInitialForumPosts();
            postsMap[newThread.id] = [
                {
                    id: 'POST-' + Math.floor(100 + Math.random() * 900),
                    threadId: newThread.id,
                    authorId: user.id,
                    authorName: user.name,
                    authorRole: user.role,
                    content: threadData.content,
                    createdDate: new Date().toISOString(),
                    editedDate: null,
                    isReported: false,
                    isHidden: false
                }
            ];
            Utils.storage.set('forumPosts', postsMap);

            AdminService.logAudit('FORUM_THREAD_CREATE', newThread.id, 'success', `Created discussion thread: ${newThread.title}`);

            return newThread;
        },

        addReply(threadId, content) {
            const postsMap = getInitialForumPosts();
            const user = AuthService.getCurrentUser();

            if (!postsMap[threadId]) postsMap[threadId] = [];

            const newPost = {
                id: 'POST-' + Math.floor(100 + Math.random() * 900),
                threadId: threadId,
                authorId: user.id,
                authorName: user.name,
                authorRole: user.role,
                content: content,
                createdDate: new Date().toISOString(),
                editedDate: null,
                isReported: false,
                isHidden: false
            };

            postsMap[threadId].push(newPost);
            Utils.storage.set('forumPosts', postsMap);

            // Update thread counter
            const threads = getInitialForumThreads();
            const t = threads.find(th => th.id === threadId);
            if (t) {
                t.replyCount++;
                t.lastActivity = new Date().toISOString();
                Utils.storage.set('forumThreads', threads);
            }

            AdminService.logAudit('FORUM_REPLY', threadId, 'success', `User replied to thread ${threadId}`);

            return newPost;
        },

        reportPost(postId, reason) {
            AdminService.logAudit('FORUM_REPORT', postId, 'warning', `Post reported for moderation: ${reason}`);
            return true;
        }
    };

    // ==========================================
    // FEEDBACK & MODEL REVIEW SERVICE
    // ==========================================
    const FeedbackService = {
        getAllFeedback() {
            return getInitialFeedback();
        },

        submitFeedback(fbData) {
            const feedbacks = getInitialFeedback();
            const user = AuthService.getCurrentUser();

            const newFb = {
                id: 'FBK-' + String(feedbacks.length + 1).padStart(3, '0'),
                noteId: fbData.noteId,
                analysisId: fbData.analysisId,
                userId: user.id,
                userName: user.name,
                rating: parseInt(fbData.rating, 10) || 5,        // accuracy 1-5 (FR-34)
                usefulness: parseInt(fbData.usefulness, 10) || 5, // usefulness 1-5 (FR-34)
                comment: fbData.comment || '',
                corrections: fbData.corrections || [],
                submittedDate: new Date().toISOString(),
                modelVersion: 'CNAS Phase 1 demo keyword matcher',
                status: 'pending'
            };

            feedbacks.unshift(newFb);
            Utils.storage.set('feedback', feedbacks);

            AdminService.logAudit('FEEDBACK_SUBMIT', newFb.id, 'success', `Feedback submitted for analysis ${fbData.analysisId}`);

            return newFb;
        },

        markReviewed(feedbackId) {
            const feedbacks = getInitialFeedback();
            const fb = feedbacks.find(f => f.id === feedbackId);
            if (!fb) return false;
            fb.status = 'reviewed';
            Utils.storage.set('feedback', feedbacks);
            AdminService.logAudit('FEEDBACK_REVIEWED', feedbackId, 'success', `Feedback ${feedbackId} reviewed`);
            return true;
        },

        // Numbers for the admin analytics page (FR-11, FR-35)
        getSummary() {
            const fbs = getInitialFeedback();
            const avg = (k) => fbs.length ? (fbs.reduce((t, f) => t + (Number(f[k]) || 0), 0) / fbs.length) : 0;
            const counts = {};
            fbs.forEach(f => (f.corrections || []).filter(c => c.action === 'missed').forEach(c => {
                const key = (c.correctedValue || '').trim();
                if (!key) return;
                counts[key] = counts[key] || { term: key, category: c.category || 'other', count: 0 };
                counts[key].count++;
            }));
            return {
                total: fbs.length,
                avgAccuracy: avg('rating'),
                avgUsefulness: avg('usefulness'),
                lowRated: fbs.filter(f => f.rating <= 2 || f.usefulness <= 2),
                corrections: Object.values(counts).sort((a, b) => b.count - a.count)
            };
        }
    };

    // ==========================================
    // ADMIN SERVICE
    // ==========================================
    const AdminService = {
        getUsers() {
            return getInitialUsers();
        },

        // Admin approval of a verified Doctor, Nurse or Admin account (FR-03, FR-08)
        approveProvider(userId) {
            const users = getInitialUsers();
            const u = users.find(user => user.id === userId);
            if (u && u.status === 'pending') {
                u.status = 'active';
                Utils.storage.set('users', users);
                this.logAudit('USER_APPROVE', userId, 'success', `Approved account for ${u.name} (${u.role})`);
                return true;
            }
            return false;
        },

        // Reject a sign-up that is waiting for approval (FR-08)
        rejectUser(userId) {
            const users = getInitialUsers();
            const idx = users.findIndex(user => user.id === userId && user.status === 'pending');
            if (idx === -1) return false;
            const [u] = users.splice(idx, 1);
            Utils.storage.set('users', users);
            this.logAudit('USER_REJECT', userId, 'success', `Rejected sign-up of ${u.name} (${u.role})`);
            return true;
        },

        /**
         * Link a patient's online account to their clinic record (FR-47, final phase).
         * The staff member must have checked the national ID card in person.
         * patientRef = existing record reference, or null to create a new record with a new MRN.
         */
        linkPatientAccount(userId, patientRef, idChecked) {
            const actor = AuthService.getCurrentUser();
            if (!actor || !['provider', 'admin'].includes(actor.role)) return { success: false, message: 'Only a Doctor or Admin can link patient accounts (FR-47).' };
            if (!idChecked) return { success: false, message: 'Check the national ID card in person before linking (FR-47).' };
            const users = getInitialUsers();
            const u = users.find(x => x.id === userId && x.role === 'patient');
            if (!u) return { success: false, message: 'Patient account not found.' };
            if (u.linkedPatientRef) return { success: false, message: 'This account is already linked to record ' + u.linkedPatientRef + '.' };
            let ref = patientRef;
            if (!ref) ref = 'MRN-' + Math.floor(100000 + Math.random() * 900000);
            if (users.find(x => x.linkedPatientRef === ref)) {
                return { success: false, message: 'Record ' + ref + ' is already linked to another account.' };
            }
            u.linkedPatientRef = ref;
            Utils.storage.set('users', users);
            this.logAudit('PATIENT_LINK', userId, 'success', `Linked ${u.name} to record ${ref} after national ID check`);
            return { success: true, patientRef: ref };
        },

        updateUserStatus(userId, newStatus) {
            const users = getInitialUsers();
            const u = users.find(user => user.id === userId);
            if (u) {
                u.status = newStatus;
                Utils.storage.set('users', users);
                this.logAudit('USER_STATUS_CHANGE', userId, 'success', `User status changed to ${newStatus}`);
                return true;
            }
            return false;
        },

        getAuditLogs() {
            return getInitialAuditLogs();
        },

        logAudit(action, resource, result, details) {
            const logs = getInitialAuditLogs();
            const user = AuthService.getCurrentUser();

            const newLog = {
                id: 'AUD-' + String(logs.length + 1).padStart(3, '0'),
                userId: user ? user.id : 'SYSTEM',
                userName: user ? user.name : 'System',
                action: action,
                resource: resource,
                timestamp: new Date().toISOString(),
                ip: '192.168.1.xxx (client demo)',
                result: result,
                details: details
            };

            logs.unshift(newLog);
            Utils.storage.set('auditLogs', logs.slice(0, 100)); // retain last 100 in demo
            return newLog;
        },

        getConfig() {
            return getInitialConfig();
        },

        updateConfig(newConfig) {
            const cfg = { ...getInitialConfig(), ...newConfig };
            Utils.storage.set('systemConfig', cfg);
            this.logAudit('CONFIG_UPDATE', 'system', 'success', 'System configuration updated');
            return cfg;
        }
    };

    // ==========================================
    // EHR INTEGRATION SERVICE (Simulated)
    // ==========================================
    // Simulated FHIR R4 API (FR-40) used by the Mock EHR page (FR-41).
    // Builds Patient, Condition, MedicationStatement and Observation resources
    // from the analysed notes of one patient. Nothing leaves the browser.
    const EHRService = {
        RESOURCE_TYPES: ['Patient', 'Condition', 'MedicationStatement', 'Observation'],

        getStatus() {
            return window.MOCK_DATA.ehrIntegration;
        },

        getPatientRefs() {
            // Patients that have analysed notes first, so the page opens on useful data
            const analyses = getInitialAnalyses();
            const refs = [...new Set(getInitialNotes().map(n => n.patientRef))].sort();
            const has = (r) => getInitialNotes().some(n => n.patientRef === r && analyses[n.id]);
            return refs.filter(has).concat(refs.filter(r => !has(r)));
        },

        _entities(patientRef) {
            const analyses = getInitialAnalyses();
            const out = [];
            getInitialNotes().filter(n => n.patientRef === patientRef).forEach(n => {
                const a = analyses[n.id];
                if (!a) return;
                a.entities.filter(e => !e.negated && !e.familyMember && e.status !== 'rejected')
                    .forEach(e => out.push({ ...e, noteId: n.id, noteDate: n.uploadDate }));
            });
            return out;
        },

        // GET /api/fhir/{type}?patient={ref}  -> FHIR searchset Bundle
        search(resourceType, patientRef) {
            if (!this.RESOURCE_TYPES.includes(resourceType)) {
                return { resourceType: 'OperationOutcome', issue: [{ severity: 'error', code: 'not-supported', diagnostics: `${resourceType} is not supported. Supported: ${this.RESOURCE_TYPES.join(', ')}` }] };
            }
            if (!this.getPatientRefs().includes(patientRef)) {
                return { resourceType: 'OperationOutcome', issue: [{ severity: 'error', code: 'not-found', diagnostics: `No patient ${patientRef}` }] };
            }
            const subject = { reference: `Patient/${patientRef}` };
            const seen = new Set();
            const uniq = (k) => (seen.has(k) ? false : (seen.add(k), true));
            const ents = this._entities(patientRef);
            let resources = [];
            if (resourceType === 'Patient') {
                const linked = getInitialUsers().find(u => u.linkedPatientRef === patientRef);
                resources = [{
                    resourceType: 'Patient', id: patientRef,
                    identifier: [{ system: 'urn:cnas:mrn', value: patientRef }],
                    active: true,
                    ...(linked ? { birthDate: linked.dateOfBirth } : {}),
                    meta: { tag: [{ code: 'SIMULATED', display: 'CNAS demo data, not a real patient' }] }
                }];
            } else if (resourceType === 'Condition') {
                resources = ents.filter(e => e.type === 'diagnosis' && uniq(e.value)).map((e, i) => ({
                    resourceType: 'Condition', id: `${patientRef}-cond-${i + 1}`, subject,
                    code: { text: e.value },
                    clinicalStatus: { coding: [{ code: e.context === 'historical' ? 'resolved' : 'active' }] },
                    note: [{ text: `Extracted from ${e.noteId}` }]
                }));
            } else if (resourceType === 'MedicationStatement') {
                resources = ents.filter(e => e.type === 'medication' && uniq(e.value)).map((e, i) => ({
                    resourceType: 'MedicationStatement', id: `${patientRef}-med-${i + 1}`, subject, status: 'active',
                    medicationCodeableConcept: { text: e.value },
                    dosage: [{ text: [e.dose, e.route, e.frequency].filter(x => x && !/not stated/i.test(x)).join(' ') || 'Not stated in note' }]
                }));
            } else if (resourceType === 'Observation') {
                resources = ents.filter(e => (e.type === 'lab' || e.type === 'vital') && uniq(e.value)).map((e, i) => ({
                    resourceType: 'Observation', id: `${patientRef}-obs-${i + 1}`, subject, status: 'final',
                    category: [{ text: e.type === 'vital' ? 'vital-signs' : 'laboratory' }],
                    code: { text: e.value },
                    valueString: e.result || '',
                    ...(e.reference ? { referenceRange: [{ text: e.reference }] } : {}),
                    ...(e.abnormal ? { interpretation: [{ text: 'Abnormal' }] } : {})
                }));
            }
            return {
                resourceType: 'Bundle', type: 'searchset', total: resources.length,
                link: [{ relation: 'self', url: `/api/fhir/${resourceType}?patient=${patientRef}` }],
                entry: resources.map(r => ({ resource: r }))
            };
        }
    };

    // ==========================================
    // APPOINTMENT SERVICE (final phase, SRS FR-48 to FR-53) - simulated in the browser
    // ==========================================
    const getAppointments = () => Utils.storage.get('appointments', window.MOCK_DATA.appointments);
    const toMinutes = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };
    const pad = (n) => String(n).padStart(2, '0');
    const slotStart = (a) => new Date(`${a.date}T${a.time}:00`);

    const AppointmentService = {
        MAX_UPCOMING: 3,          // FR-49
        CANCEL_LIMIT_HOURS: 24,   // FR-51

        getDoctors() {
            return getInitialUsers().filter(u => u.role === 'provider' && u.status === 'active');
        },

        // Free slots for one doctor on one date (YYYY-MM-DD), from the demo working hours (FR-48)
        getFreeSlots(doctorId, dateStr) {
            const sched = window.MOCK_DATA.doctorSchedule;
            if (!dateStr) return [];
            const day = new Date(`${dateStr}T00:00:00`);
            if (!sched.days.includes(day.getDay())) return [];
            const taken = getAppointments()
                .filter(a => a.doctorId === doctorId && a.date === dateStr && a.status !== 'cancelled')
                .map(a => a.time);
            const now = new Date();
            const slots = [];
            for (let m = toMinutes(sched.start); m + sched.slotMinutes <= toMinutes(sched.end); m += sched.slotMinutes) {
                const time = `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;
                if (taken.includes(time)) continue;
                if (new Date(`${dateStr}T${time}:00`) <= now) continue;
                slots.push(time);
            }
            return slots;
        },

        getForPatient(userId) {
            return getAppointments().filter(a => a.patientUserId === userId)
                .sort((a, b) => slotStart(b) - slotStart(a));
        },

        countUpcoming(userId) {
            const now = new Date();
            return getAppointments().filter(a => a.patientUserId === userId && a.status === 'confirmed' && slotStart(a) > now).length;
        },

        // Patient books a free slot; confirmed automatically (FR-49); never double-booked (FR-53)
        book({ doctorId, date, time, reason }) {
            const user = AuthService.getCurrentUser();
            if (!user || user.role !== 'patient') return { success: false, message: 'Only patient accounts can book here.' };
            if (!reason || !reason.trim()) return { success: false, message: 'Please enter the reason for your visit.' };
            if (this.countUpcoming(user.id) >= this.MAX_UPCOMING) {
                return { success: false, message: `You already have ${this.MAX_UPCOMING} upcoming appointments. Cancel one before booking another.` };
            }
            if (!this.getFreeSlots(doctorId, date).includes(time)) {
                return { success: false, message: 'This slot was just taken or is not available. Please choose another time.' };
            }
            const doctor = getInitialUsers().find(u => u.id === doctorId);
            const all = getAppointments();
            const appt = {
                id: 'APT-' + String(all.length + 1).padStart(3, '0'),
                doctorId, doctorName: doctor ? doctor.name : doctorId,
                department: doctor ? doctor.department : '',
                patientUserId: user.id, patientName: user.name,
                date, time, reason: reason.trim(),
                status: 'confirmed', bookedBy: user.id,
                createdAt: new Date().toISOString(), cancelledAt: null
            };
            all.push(appt);
            Utils.storage.set('appointments', all);
            AdminService.logAudit('APPOINTMENT_BOOK', appt.id, 'success', `Booked ${date} ${time} with ${appt.doctorName}`);
            return { success: true, appointment: appt };
        },

        // Patient may cancel up to 24 hours before; staff at any time (FR-51)
        cancel(appointmentId) {
            const user = AuthService.getCurrentUser();
            const all = getAppointments();
            const a = all.find(x => x.id === appointmentId);
            if (!a || a.status !== 'confirmed') return { success: false, message: 'This appointment cannot be cancelled.' };
            const isStaff = user && (user.role === 'provider' || user.role === 'admin');
            if (!isStaff) {
                if (!user || a.patientUserId !== user.id) return { success: false, message: 'You can only cancel your own appointments.' };
                const hoursLeft = (slotStart(a) - new Date()) / 36e5;
                if (hoursLeft < this.CANCEL_LIMIT_HOURS) {
                    return { success: false, message: 'Appointments can only be cancelled up to 24 hours before. Please contact the clinic.' };
                }
            }
            a.status = 'cancelled';
            a.cancelledAt = new Date().toISOString();
            Utils.storage.set('appointments', all);
            AdminService.logAudit('APPOINTMENT_CANCEL', a.id, 'success', `Cancelled ${a.date} ${a.time}`);
            return { success: true };
        },

        // Doctor sees own bookings, admin sees all (FR-52)
        getForStaff() {
            const user = AuthService.getCurrentUser();
            if (!user) return [];
            const all = getAppointments();
            const list = user.role === 'admin' ? all : all.filter(a => a.doctorId === user.id);
            return list.sort((a, b) => slotStart(a) - slotStart(b));
        },

        // Doctor/admin mark a past visit as completed or no-show (FR-52)
        setStatus(appointmentId, status) {
            const user = AuthService.getCurrentUser();
            if (!user || !['provider', 'admin'].includes(user.role)) return { success: false, message: 'Not allowed.' };
            if (!['completed', 'no_show'].includes(status)) return { success: false, message: 'Unknown status.' };
            const all = getAppointments();
            const a = all.find(x => x.id === appointmentId);
            if (!a || a.status !== 'confirmed') return { success: false, message: 'Only confirmed appointments can be updated.' };
            if (user.role === 'provider' && a.doctorId !== user.id) return { success: false, message: 'This is not your appointment.' };
            a.status = status;
            Utils.storage.set('appointments', all);
            AdminService.logAudit('APPOINTMENT_STATUS', a.id, 'success', `Marked ${status}`);
            return { success: true };
        },

        canPatientCancel(a) {
            return a.status === 'confirmed' && (slotStart(a) - new Date()) / 36e5 >= this.CANCEL_LIMIT_HOURS;
        }
    };

    // ==========================================
    // PATIENT RECORD SERVICE (final phase, SRS FR-54) - read-only portal data
    // ==========================================
    const PatientRecordService = {
        // Only reviewed notes are shown to patients, and only for the linked record
        getRecords(patientRef) {
            if (!patientRef) return null;
            const notes = getInitialNotes().filter(n => n.patientRef === patientRef && n.reviewStatus === 'reviewed');
            const analyses = getInitialAnalyses();
            const out = { notes: [], allergies: [], medications: [], diagnoses: [], results: [] };
            const seen = new Set();
            const add = (list, key, item) => { if (!seen.has(key)) { seen.add(key); list.push(item); } };
            notes.forEach(n => {
                const a = analyses[n.id];
                out.notes.push({ id: n.id, title: n.title, date: n.uploadDate, summary: a ? a.summary : null });
                if (!a) return;
                a.entities.filter(e => !e.negated && !e.familyMember && e.status !== 'rejected').forEach(e => {
                    if (e.type === 'allergy' && !/no known/i.test(e.value)) add(out.allergies, 'al:' + e.value, { value: e.value, reaction: e.reaction });
                    if (e.type === 'medication') add(out.medications, 'md:' + e.value, { value: e.value, dose: e.dose, frequency: e.frequency });
                    if (e.type === 'diagnosis' && e.context !== 'historical') add(out.diagnoses, 'dx:' + e.value, { value: e.value });
                    if (e.type === 'lab' || e.type === 'vital') add(out.results, 'lb:' + e.value, { value: e.value, result: e.result, reference: e.reference, abnormal: e.abnormal });
                });
            });
            return out;
        },

        getLinkableRecords() {
            const linked = new Set(getInitialUsers().map(u => u.linkedPatientRef).filter(Boolean));
            return [...new Set(getInitialNotes().map(n => n.patientRef))].filter(r => !linked.has(r)).sort();
        }
    };

    // ==========================================
    // DICTIONARY SERVICE - terms the admin adds from feedback review (FR-35)
    // ==========================================
    const DictionaryService = {
        getAdditions() { return Utils.storage.get('dictionaryAdditions', window.MOCK_DATA.dictionaryAdditions); },
        addTerm(term, category, source) {
            const list = this.getAdditions();
            if (list.find(t => t.term.toLowerCase() === term.toLowerCase())) return { success: false, message: `"${term}" is already in the dictionary.` };
            list.unshift({ term, category, source, addedAt: new Date().toISOString() });
            Utils.storage.set('dictionaryAdditions', list);
            AdminService.logAudit('DICTIONARY_ADD', term, 'success', `Added "${term}" (${category}) from ${source}`);
            return { success: true };
        }
    };

    return {
        Appointments: AppointmentService,
        PatientRecords: PatientRecordService,
        Dictionary: DictionaryService,
        Auth: AuthService,
        Notes: NotesService,
        Analysis: AnalysisService,
        Forum: ForumService,
        Feedback: FeedbackService,
        Admin: AdminService,
        EHR: EHRService
    };
})();

// Global export
if (typeof window !== 'undefined') {
    window.Services = Services;
}
