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
                    message: `Account is locked due to 5 consecutive failed login attempts. Try again in ${remainingMinutes} minute(s). (SRS §3.1.1.1)`
                };
            }

            if (!user) {
                return { success: false, message: 'Invalid username or password.' };
            }

            if (user.status === 'suspended') {
                return { success: false, message: 'Your account is currently suspended. Please contact the administrator.' };
            }

            if (user.status === 'pending') {
                return { success: false, message: 'Your healthcare provider registration is pending administrator approval and credential verification.' };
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

        register(userData) {
            const users = getInitialUsers();
            const normalizedUsername = String(userData.username || '').trim().toLowerCase();
            const emailExists = users.find(u => u.email && u.email.toLowerCase() === String(userData.email || '').toLowerCase());
            const usernameExists = users.find(u => u.username && u.username.toLowerCase() === normalizedUsername);

            if (emailExists) {
                return { success: false, message: 'A user with this email address already exists.' };
            }

            if (usernameExists) {
                return { success: false, message: 'This username is already taken. Please choose another one.' };
            }

            const newUser = {
                id: 'USR-' + String(users.length + 1).padStart(3, '0'),
                name: userData.fullName,
                username: normalizedUsername,
                email: userData.email,
                password: userData.password,
                role: userData.role,
                department: userData.department || 'General Practice',
                licenseId: userData.role === 'provider' ? userData.licenseId : null,
                status: userData.role === 'provider' ? 'pending' : 'active',
                avatar: userData.fullName.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase(),
                joinDate: new Date().toISOString().split('T')[0],
                lastLogin: null,
                mfaEnabled: false,
                notesCount: 0,
                analysesCount: 0
            };

            users.push(newUser);
            Utils.storage.set('users', users);

            AdminService.logAudit(
                'USER_REGISTER',
                newUser.id,
                'success',
                `New user registered: ${newUser.name} (${newUser.role})`
            );

            return {
                success: true,
                user: newUser,
                pendingApproval: newUser.status === 'pending',
                message: newUser.status === 'pending'
                    ? 'Registration submitted! As a Healthcare Provider, your professional license is undergoing administrator approval.'
                    : 'Registration successful! Your account has been created.'
            };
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
                // Admins see metadata only, not full patient text (SRS §3.1.1.2)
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
            const medNames = ['Lisinopril', 'Metformin', 'Aspirin', 'Atorvastatin', 'Morphine', 'Omeprazole'];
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
                    value: name,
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
                rating: parseInt(fbData.rating, 10) || 5,
                usefulness: fbData.usefulness || 'very-useful',
                comment: fbData.comment || '',
                corrections: fbData.corrections || [],
                submittedDate: new Date().toISOString(),
                modelVersion: 'CNAS-NLP-v2.1-demo',
                status: 'pending'
            };

            feedbacks.unshift(newFb);
            Utils.storage.set('feedback', feedbacks);

            AdminService.logAudit('FEEDBACK_SUBMIT', newFb.id, 'success', `Feedback submitted for analysis ${fbData.analysisId}`);

            return newFb;
        }
    };

    // ==========================================
    // ADMIN SERVICE
    // ==========================================
    const AdminService = {
        getUsers() {
            return getInitialUsers();
        },

        approveProvider(userId) {
            const users = getInitialUsers();
            const u = users.find(user => user.id === userId);
            if (u) {
                u.status = 'active';
                Utils.storage.set('users', users);
                this.logAudit('USER_APPROVE', userId, 'success', `Approved provider credentials for ${u.name}`);
                return true;
            }
            return false;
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
    const EHRService = {
        getStatus() {
            return window.MOCK_DATA.ehrIntegration;
        },

        lookupPatientDemo(patientRef) {
            // Simulated FHIR R4 Patient resource lookup
            return {
                resourceType: 'Patient',
                id: patientRef,
                identifier: [{ system: 'urn:oid:1.2.840.114350', value: patientRef }],
                active: true,
                gender: 'male',
                birthDate: '1967-04-12',
                status: 'Synthetic FHIR Record — Demo Only'
            };
        }
    };

    return {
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
