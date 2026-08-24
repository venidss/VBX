
        const topics = null;
        const completedProblems = null;
        const isTeacher = null;
        let editor;
        let currentTopic = null;
        let currentProblem = null;
        
        // Tab Switch State
        let tabSwitchCount = 0;
        let isCodingLocked = false;
        window.devMode = false;
        
        // ── Tab Switch Anti-Cheat ──
        document.addEventListener('visibilitychange', function() {
            if (document.hidden && currentProblem && isCodingLocked) {
                if (!isTeacher) { // Only count for students
                    tabSwitchCount++;
                    sessionStorage.setItem('sim_tabSwitches', tabSwitchCount);
                    document.getElementById('timerText').textContent = tabSwitchCount;
                    document.getElementById('codingTimer').style.background = '#e11d48'; // Flash red
                    setTimeout(() => {
                        if (isCodingLocked) document.getElementById('codingTimer').style.background = 'rgba(255,255,255,0.2)';
                    }, 1000);
                }
            }
        });
        
        // Load solution into editor for teachers
        function loadSolutionIntoEditor() {
            if (!currentProblem || !currentProblem.solution_code) {
                showCustomAlert('No solution code available for this problem.');
                return;
            }
            // Switch to editor view if in brief view
            document.getElementById('problemBrief').style.display = 'none';
            document.getElementById('editorWrapper').style.display = 'flex';
            document.getElementById('problemDesc').style.display = 'block';
            
            editor.setValue(currentProblem.solution_code);
            setTimeout(() => { editor.refresh(); }, 100);
            showCustomAlert('Loaded official Right Answer Solution into the editor!');
        }

        // Custom Alert Functions
        function showCustomAlert(msg) {
            document.getElementById('customAlertText').textContent = msg;
            document.getElementById('customAlertOverlay').classList.add('active');
        }
        function closeCustomAlert() {
            document.getElementById('customAlertOverlay').classList.remove('active');
        }
        
        // Initialize CodeMirror
        editor = CodeMirror.fromTextArea(document.getElementById('codeEditor'), {
            lineNumbers: true,
            mode: 'text/x-vb',
            theme: 'visual-studio',
            indentUnit: 4,
            indentWithTabs: false,
            lineWrapping: true,
            matchBrackets: true,
            autoCloseBrackets: true
        });
        
        // Prevent copying and pasting for students (allow for teachers)
        editor.on('beforeChange', function(cm, change) {
            if (false) {
                change.cancel();
                alert('Pasting is disabled. Please type the code manually to practice!');
            }
        });
        
        // Prevent copy/cut from the editor DOM element
        editor.getWrapperElement().addEventListener('copy', function(e) {
            if (false) { e.preventDefault();
            alert('Copying is disabled.'); } 
        });
        editor.getWrapperElement().addEventListener('cut', function(e) {
            if (false) { e.preventDefault();
            alert('Cutting is disabled.'); } 
        });
        
        // Progression Lock Helpers
        function isTopicUnlocked(topicKey) {
            if (isTeacher) return true; // Teachers can access all topics
            const keys = Object.keys(topics);
            const idx = keys.indexOf(topicKey);
            if (idx === 0) return true;
            
            // Check if all problems in the previous topic are completed
            const prevTopicKey = keys[idx - 1];
            const prevTopic = topics[prevTopicKey];
            return prevTopic.problems.every(p => completedProblems[p.id]);
        }
        
        function isProblemUnlocked(topicKey, problemId) {
            if (isTeacher) return true; // Teachers can access all problems
            if (!isTopicUnlocked(topicKey)) return false;
            
            const topic = topics[topicKey];
            const idx = topic.problems.findIndex(p => p.id === problemId);
            if (idx === 0) return true; // First problem in unlocked topic is unlocked
            
            // Check if the previous problem is completed
            const prevProblem = topic.problems[idx - 1];
            return !!completedProblems[prevProblem.id];
        }
        
        // Initialize UI
        function initializeUI() {
            const container = document.getElementById('topicsContainer');
            for (const [key, topic] of Object.entries(topics)) {
                const btn = document.createElement('button');
                btn.className = 'topic-btn';
                
                if (isTopicUnlocked(key)) {
                    btn.innerHTML = `<strong>${topic.title}</strong><br><small style="color:#999;">${topic.difficulty}</small>`;
                    btn.onclick = () => selectTopic(key);
                } else {
                    btn.className += ' locked-item';
                    btn.innerHTML = `<i class="fas fa-lock" style="margin-right:5px;"></i> <strong>${topic.title}</strong><br><small style="color:#999;">Locked</small>`;
                    btn.onclick = () => alert('Please complete all problems in the previous topic first!');
                }
                
                container.appendChild(btn);
            }
        }
        
        // Select topic
        function selectTopic(topicKey) {
            if (isCodingLocked) return;
            
            currentTopic = topicKey;
            const topic = topics[topicKey];
            
            // Update header
            document.getElementById('topicTitle').textContent = topic.title;
            document.getElementById('topicDesc').textContent = topic.description;
            
            const difficultyBadge = document.getElementById('difficultyBadge');
            difficultyBadge.textContent = topic.difficulty;
            difficultyBadge.className = `difficulty-badge difficulty-${topic.difficulty.toLowerCase()}`;
            difficultyBadge.style.display = 'inline-block';
            
            // Update topic buttons
            document.querySelectorAll('.topic-btn').forEach((btn, idx) => {
                btn.classList.toggle('active', Object.keys(topics)[idx] === topicKey);
            });
            
            // Populate problems list
            const problemsList = document.getElementById('problemsList');
            problemsList.innerHTML = '';
            problemsList.style.display = 'block';
            
            topic.problems.forEach((problem, idx) => {
                const item = document.createElement('div');
                item.className = 'problem-item' + (idx === 0 ? ' active' : '');
                
                // Mark as completed, unlocked, or locked
                if (completedProblems[problem.id]) {
                    item.className += ' completed-problem';
                    item.innerHTML = `<i class="fas fa-check-circle" style="margin-right:5px;"></i> ${problem.title}`;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                } else if (isProblemUnlocked(topicKey, problem.id)) {
                    item.textContent = problem.title;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                } else {
                    item.className += ' locked-item';
                    item.innerHTML = `<i class="fas fa-lock" style="margin-right:5px; font-size:10px;"></i> ${problem.title}`;
                    item.onclick = () => showCustomAlert('Please complete the previous problem first!');
                }
                
                problemsList.appendChild(item);
            });
            
            // Select first available problem to work on
            const firstUnsolved = topic.problems.find(p => isProblemUnlocked(topicKey, p.id) && !completedProblems[p.id]);
            if (firstUnsolved) {
                selectProblem(topicKey, firstUnsolved.id);
            } else if (topic.problems.length > 0) {
                selectProblem(topicKey, topic.problems[0].id); // fallback
            }
        }
        
        // Select problem
        function selectProblem(topicKey, problemId) {
            if (isCodingLocked) return;
            
            const topic = topics[topicKey];
            const problem = topic.problems.find(p => p.id === problemId);
            if (!problem) return;
            
            currentProblem = problem;
            
            // Populate teacher solution text if in teacher mode
            if (isTeacher) {
                const teacherSolText = document.getElementById('teacherBriefSolutionText');
                if (teacherSolText) {
                    teacherSolText.textContent = problem.solution_code || '\' No solution code specified';
                }
            }
            
            // Set up Problem Brief view
            document.getElementById('briefTitle').textContent = problem.title;
            document.getElementById('briefDesc').textContent = problem.description;
            document.getElementById('briefExpected').textContent = problem.expected_output || 'Interactive GUI output';
            
            // Reset editor state
            editor.setOption("readOnly", false);
            const validateBtn = document.querySelector('.btn-validate');
            if (validateBtn) validateBtn.style.display = 'inline-block';
            
            // Setup start button based on completion
            const btnStart = document.querySelector('.btn-start-coding');
            if (completedProblems[problem.id]) {
                editor.setValue(completedProblems[problem.id]);
                // Automatically go to review mode
                setTimeout(() => startCoding(), 50);
            } else if (isTeacher) {
                // Preload solution and bypass brief screen for teachers/admins
                editor.setValue(problem.solution_code || problem.starter_code);
                document.getElementById('problemBrief').style.display = 'none';
                document.getElementById('problemDesc').innerHTML = `<strong>${problem.title} <span style="color:#22c55e;">(Teacher Test Mode)</span></strong><br><br>${problem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';
                setTimeout(() => { editor.refresh(); }, 50);
            } else {
                // Hide editor, show brief
                document.getElementById('editorWrapper').style.display = 'none';
                document.getElementById('problemDesc').style.display = 'none';
                document.getElementById('problemBrief').style.display = 'flex';
                
                btnStart.innerHTML = '<i class="fas fa-play"></i> Start Solving';
                btnStart.style.background = 'linear-gradient(135deg,#6A5AE0,#4F8CFF)';
                btnStart.style.color = 'white';
                editor.setValue(problem.starter_code);
            }
            
            // Update active problem
            document.querySelectorAll('.problem-item').forEach(item => {
                item.classList.toggle('active', item.textContent === problem.title);
            });
            
            // Show/hide GUI preview
            const guiPreview = document.getElementById('guiPreview');
            const guiPreviewContent = document.getElementById('guiPreviewContent');
            
            if (problem.gui_preview) {
                guiPreviewContent.innerHTML = problem.gui_preview;
                guiPreview.classList.add('active');
                
                // Reset and disable demo button when selecting new problem
                const demoBtn = document.getElementById('demoBtn');
                if (demoBtn) {
                    demoBtn.disabled = true;
                    demoBtn.title = 'Run your code first to enable demo';
                }
                
                // Add interactive functionality to GUI preview
                setTimeout(() => {
                    setupGUIInteractivity(problem.id);
                }, 100);
            } else {
                guiPreview.classList.remove('active');
                guiPreviewContent.innerHTML = '';
            }
            
            clearOutput();
        }
        
        // Start Coding transition
        function startCoding(isRestoring = false) {
            document.getElementById('problemBrief').style.display = 'none';
            
            if (completedProblems[currentProblem.id] && !isTeacher) {
                // --- REVIEW MODE ---
                isCodingLocked = false;
                
                const problem = currentProblem;
                document.getElementById('problemDesc').innerHTML = `<strong>${problem.title} <span style="color:var(--success);">(Completed)</span></strong><br><br>${problem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';
                
                // Make editor read-only
                editor.setOption("readOnly", "nocursor");
                
                // Disable validation button so they can't retake it
                const validateBtn = document.querySelector('.btn-validate');
                if (validateBtn) validateBtn.style.display = 'none';
                
                setTimeout(() => {
                    editor.refresh();
                }, 50);
                
                clearOutput();
                document.getElementById('outputContent').innerHTML = '<span style="color:var(--success);">This problem is already completed. You are in Review Mode.</span>';
                
                return; // Exit here, don't lock or start timer
            }
            
            // --- TEACHER MODE: No timer, no locking ---
            if (isTeacher) {
                isCodingLocked = false;
                document.getElementById('problemBrief').style.display = 'none';
                const tProblem = currentProblem;
                document.getElementById('problemDesc').innerHTML = `<strong>${tProblem.title}</strong><br><br>${tProblem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';
                const tValidateBtn = document.querySelector('.btn-validate');
                if (tValidateBtn) tValidateBtn.style.display = '';
                setTimeout(() => { editor.refresh(); editor.focus(); }, 50);
                return;
            }
            
            // --- NORMAL CODING MODE (student) ---
            isCodingLocked = true;
            
            // Lock UI elements completely
            document.querySelector('.topics-sidebar').classList.add('sidebar-locked');
            document.getElementById('problemsList').classList.add('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'none'; // Hide back/logout buttons
            
            // Show Tab Switch Counter
            document.getElementById('codingTimer').style.display = 'inline-flex';
            
            // Save state to sessionStorage to prevent reload escapes
            sessionStorage.setItem('sim_activeProblem', currentProblem.id);
            sessionStorage.setItem('sim_activeTopic', currentTopic);
            
            // Restore Tab Switches
            if (!isRestoring) {
                tabSwitchCount = 0;
                sessionStorage.setItem('sim_tabSwitches', 0);
            } else {
                const saved = sessionStorage.getItem('sim_tabSwitches');
                if (saved) tabSwitchCount = parseInt(saved, 10);
            }
            document.getElementById('timerText').textContent = tabSwitchCount;
        
            document.getElementById('problemBrief').style.display = 'none';
            
            // Show the standard problem description header
            const problem = currentProblem;
            document.getElementById('problemDesc').innerHTML = `<strong>${problem.title}</strong><br><br>${problem.description}`;
            document.getElementById('problemDesc').style.display = 'block';
            
            // Show the editor wrapper
            document.getElementById('editorWrapper').style.display = 'flex';
            
            // Refresh CodeMirror to fix rendering issues when initialized while hidden
            setTimeout(() => {
                editor.refresh();
                editor.focus();
            }, 50);
        }
        
        // Unlock Coding UI
        function unlockCoding() {
            isCodingLocked = false;
            document.querySelector('.topics-sidebar').classList.remove('sidebar-locked');
            document.getElementById('problemsList').classList.remove('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'flex'; // Restore topbar links
            
            // Keep counter visible, but change color
            document.getElementById('codingTimer').style.background = 'var(--success)';
            document.getElementById('codingTimer').style.color = '#000';
            
            // Clear session storage lock
            sessionStorage.removeItem('sim_activeProblem');
            sessionStorage.removeItem('sim_activeTopic');
            sessionStorage.removeItem('sim_tabSwitches');
        }
        
        // Warn before leaving page if locked
        window.addEventListener('beforeunload', function (e) {
            if (isCodingLocked) {
                // Cancel the event and show generic browser warning
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        // Prevent keyboard shortcuts for reload during active simulation
        window.addEventListener('keydown', function (e) {
            if (isCodingLocked) {
                // Prevent F5
                if (e.key === 'F5') {
                    // e.preventDefault();
                    // showCustomAlert('Reloading is disabled...');
                }
                // Prevent Ctrl+R or Cmd+R
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'r') {
                    // e.preventDefault();
                    // showCustomAlert('Reloading is disabled...');
                }
            }
        });
        
        // Setup GUI preview interactivity
        function setupGUIInteractivity(problemId) {
            const container = document.getElementById('guiPreviewContent');
            if (!container) return;
            
            // Buttons inside preview
            const buttons = container.querySelectorAll('button, .gui-button');
            buttons.forEach(btn => {
                const origOnClick = btn.onclick;
                btn.onclick = (e) => {
                    if (origOnClick) {
                        try { origOnClick.call(btn, e); } catch (err) {}
                    }
                    // Run student code execution to validate & update UI state
                    runCode();
                };
            });
            
            // Checkboxes inside preview
            const checkboxes = container.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(chk => {
                chk.onchange = () => {
                    runCode();
                };
            });
            
            // ListBox item selection
            const listItems = container.querySelectorAll('.gui-listbox-item');
            listItems.forEach(item => {
                item.onclick = () => {
                    listItems.forEach(i => i.classList.remove('selected'));
                    item.classList.add('selected');
                };
            });
            
            // Text inputs
            const textInputs = container.querySelectorAll('input[type="text"]');
            textInputs.forEach(input => {
                input.oninput = () => {
                    input.setAttribute('value', input.value);
                };
            });
        }
        
        // Run code
        function runCode(retryCount = 0) {
            const code = editor.getValue();
            const outputContent = document.getElementById('outputContent');

            // Client-side validation
            if (!currentTopic || !currentProblem) {
                outputContent.innerHTML = `<div class="output-error">No topic or problem selected.</div>`;
                return;
            }

            if (code.trim() === '') {
                outputContent.innerHTML = `<div class="output-error">Please enter some code before running.</div>`;
                return;
            }

            showVicenteChecking(retryCount > 0 ? `AI is busy. Retrying automatically (${retryCount}/2)...` : 'Prof. Vicente is evaluating your code & output logic...');

            if (retryCount > 0) {
                outputContent.innerHTML = `<span style="color:#ffb703;">AI checker is busy. Retrying automatically (${retryCount}/2)...</span>`;
            } else {
                outputContent.innerHTML = '<span style="color:#999;">Executing...</span>';
            }

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=execute_problem&topic=${encodeURIComponent(currentTopic)}&problem_id=${encodeURIComponent(currentProblem.id)}&code=${encodeURIComponent(code)}`
            })
            .then(r => {
                if (!r.ok) throw new Error('Network response error: ' + r.status);
                return r.json();
            })
            .then(data => {
                let html = '';
                
                const demoBtn = document.getElementById('demoBtn');
                
                // Update GUI preview if present
                if (data.output && data.output.includes('GUI_STATE:')) {
                    updateGUIPreview(data.output);
                }
                
                if (data.success) {
                    showVicenteSuccess('✓ Great job! Prof. Vicente approved your solution!');
                    const isAlreadyCompleted = !!(completedProblems[currentProblem.id]);
                    const timeTaken = document.getElementById('timerText').textContent;
                    
                    html += `<div class="validation-result validation-success">${data.message} ${!isAlreadyCompleted ? `<br><strong>Tab Switches: ${timeTaken}</strong>` : ''}</div>`;
                    html += `<div style="margin-top: 10px; color: #fff;">Output:</div>`;
                    html += `<pre class="output-success">${escapeHtml(cleanOutput(data.output))}</pre>`;
                    
                    if (!isAlreadyCompleted) {
                        unlockCoding(); // Stop counter and unlock UI on initial success
                        
                        // Show Success Modal on first completion
                        document.getElementById('modalTimeText').textContent = timeTaken;
                        document.getElementById('successModal').classList.add('active');
                    }
                    
                    // Enable demo button on success
                    if (demoBtn) {
                        demoBtn.disabled = false;
                        demoBtn.title = 'Click to see the result';
                    }
                } else {
                    if (data.message && data.message.includes('temporarily unavailable') && retryCount < 2) {
                        setTimeout(() => runCode(retryCount + 1), 1000);
                        return;
                    }
                    hideVicenteChecking();
                    html += `<div class="validation-result validation-error">${data.message}</div>`;
                    if (data.output) {
                        html += `<div style="margin-top: 10px; color: #fff;">Your Output:</div>`;
                        html += `<pre class="output-warning">${escapeHtml(cleanOutput(data.output))}</pre>`;
                    }
                    if (data.expected) {
                        html += `<div style="margin-top: 10px; color: #fff;">Expected Output:</div>`;
                        html += `<pre class="output-success">${escapeHtml(data.expected)}</pre>`;
                    }
                    
                    // Disable demo button on error
                    if (demoBtn) {
                        demoBtn.disabled = true;
                        demoBtn.title = 'Fix your code errors first';
                    }
                }
                outputContent.innerHTML = html;
                if (data.success && !completedProblems[currentProblem.id]) {
                    saveCode();
                }
            })
            .catch(err => {
                hideVicenteChecking();
                outputContent.innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;
                
                // Disable demo button on error
                const demoBtn = document.getElementById('demoBtn');
                if (demoBtn) {
                    demoBtn.disabled = true;
                    demoBtn.title = 'Fix your code errors first';
                }
            });
        }
        
        // Clean output by removing GUI_STATE line
        function cleanOutput(output) {
            if (!output) return '';
            return output.split('\n').filter(line => !line.startsWith('GUI_STATE:')).join('\n');
        }
        
        // Update GUI preview with execution results
        function updateGUIPreview(output) {
            if (!output || !output.includes('GUI_STATE:')) return;
            
            const guiStateLine = output.split('\n').find(line => line.startsWith('GUI_STATE:'));
            if (!guiStateLine) return;
            
            try {
                const guiStateJson = guiStateLine.substring('GUI_STATE:'.length);
                const guiState = JSON.parse(guiStateJson);
                const container = document.getElementById('guiPreviewContent');
                
                // Update all GUI components based on their state
                for (const [name, state] of Object.entries(guiState)) {
                    const dynEl = document.getElementById('dyn-' + name);
                    
                    if (state.type === 'Label' && state.Text !== undefined) {
                        const previewLabel = dynEl 
                            || (container ? container.querySelector('[id^="preview-lbl"]') : null)
                            || document.getElementById('preview-lbl');
                        if (previewLabel) {
                            previewLabel.textContent = state.Text;
                            previewLabel.style.background = state.Text ? '#fff' : '#f0f0f0';
                        }
                    }
                    
                    if (state.type === 'TextBox' && state.Text !== undefined) {
                        const previewTxt = dynEl 
                            || (container ? container.querySelector('[id^="preview-txt"]') : null)
                            || document.getElementById('preview-txt');
                        if (previewTxt) {
                            previewTxt.value = state.Text;
                        }
                    }
                    
                    if (state.type === 'CheckBox' && state.Checked !== undefined) {
                        const previewChk = dynEl 
                            || (container ? container.querySelector('[id^="preview-chk"]') : null)
                            || document.getElementById('preview-chk');
                        if (previewChk) {
                            previewChk.checked = state.Checked;
                        }
                    }
                    
                    if (state.type === 'Button' && state.Text !== undefined) {
                        const previewBtn = dynEl 
                            || (container ? container.querySelector('[id^="preview-btn"]') : null)
                            || document.getElementById('preview-btn');
                        if (previewBtn) {
                            previewBtn.textContent = state.Text;
                        }
                    }
                    
                    if (state.type === 'ListBox' && Array.isArray(state.Items)) {
                        const previewLst = dynEl 
                            || (container ? container.querySelector('[id^="preview-lst"], select') : null);
                        if (previewLst) {
                            previewLst.innerHTML = '';
                            state.Items.forEach(item => {
                                const opt = document.createElement('option');
                                opt.value = item;
                                opt.textContent = item;
                                previewLst.appendChild(opt);
                            });
                        }
                    }
                }
            } catch (e) {
                console.error('Failed to parse GUI state:', e);
            }
        }
        
                // LIVE BUILDER FUNCTIONS
        let componentCounters = { Button: 0, TextBox: 0, Label: 0, CheckBox: 0 };
        function addGuiComponent(type) {
            if (!editor) return;
            componentCounters[type] = (componentCounters[type] || 0) + 1;
            let varName = (type === 'Button' ? 'btn' : (type === 'TextBox' ? 'txt' : (type === 'CheckBox' ? 'chk' : 'lbl'))) + componentCounters[type];
            let currentCode = editor.getValue();
            let codeToInsert = `Dim ${varName} As ${type}\n`;
            if (type === 'Button') codeToInsert += `${varName}.Text = "Button"\n`;
            if (type === 'Label') codeToInsert += `${varName}.Text = "Label"\n`;
            editor.setValue(codeToInsert + currentCode);
        }

                function renderLivePreview() {
            if (!currentTopic || !currentProblem) return;
            // Only do live preview for GUI topics
            const topicObj = topics[currentTopic]; if (!topicObj || !topicObj.title || !topicObj.title.toLowerCase().includes('gui')) return;
            
            let code = editor.getValue();
            let regex = /Dim\s+(\w+)\s+As\s+(Button|Label|TextBox|CheckBox|RadioButton|ComboBox|ListBox)/gi;
            let match;
            let html = '<div class="gui-form" style="position:relative; min-height:300px;">';
            html += '<div class="gui-form-title">Live Designer</div>';
            
            let foundAny = false;
            while ((match = regex.exec(code)) !== null) {
                foundAny = true;
                let name = match[1];
                let type = match[2].toLowerCase();
                if (type === 'button') {
                    html += `<button class="gui-button" id="dyn-${name}" onclick="triggerGuiEvent('${name}_Click')" style="display:block; margin:5px; padding:5px 15px; cursor:pointer;">${name}</button>`;
                } else if (type === 'textbox') {
                    html += `<input type="text" class="gui-textbox" id="dyn-${name}" placeholder="${name}" style="display:block; margin:5px;">`;
                } else if (type === 'label') {
                    html += `<label class="gui-label" id="dyn-${name}" style="display:block; margin:5px; background:#fff; padding:2px 5px; border:1px dashed #ccc; min-height: 20px;">${name}</label>`;
                } else if (type === 'checkbox') {
                    html += `<div class="gui-checkbox"><input type="checkbox" id="dyn-${name}"><label>${name}</label></div>`;
                } else if (type === 'combobox' || type === 'listbox') {
                    html += `<select class="gui-textbox" id="dyn-${name}" style="display:block; margin:5px;"><option>${name}</option></select>`;
                } else if (type === 'radiobutton') {
                    html += `<div class="gui-radio"><input type="radio" id="dyn-${name}"><label>${name}</label></div>`;
                }
            }
            html += '</div>';
            
            if (foundAny) {
                // If it already exists, only update elements that aren't inputs to preserve typed data
                const container = document.getElementById('guiPreviewContent');
                if (container.innerHTML.includes('dyn-')) {
                    // Update only non-input things or append missing...
                    // For simplicity, we just rerender if they change the code, but we shouldn't wipe out inputs on every keystroke!
                    // Wait, CodeMirror change event fires on every keystroke, wiping out inputs!
                    // Let's only render if component structure changed!
                    let prevKeys = container.dataset.keys || '';
                    let newKeys = [...code.matchAll(/Dim\s+(\w+)\s+As/gi)].map(m => m[1]).join(',');
                    if (prevKeys !== newKeys) {
                        container.innerHTML = html;
                        container.dataset.keys = newKeys;
                    }
                } else {
                    container.innerHTML = html;
                    container.dataset.keys = [...code.matchAll(/Dim\s+(\w+)\s+As/gi)].map(m => m[1]).join(',');
                }
            } else if (currentProblem.gui_preview) {
                document.getElementById('guiPreviewContent').innerHTML = currentProblem.gui_preview;
            }
        }

        // TRIGGER BACKEND VB.NET SUBROUTINE ON CLICK!
        function triggerGuiEvent(eventName) {
            let code = editor.getValue();
            let state = {};
            
            // Gather state of all dynamic inputs
            document.querySelectorAll('[id^="dyn-"]').forEach(el => {
                let name = el.id.substring(4);
                if (el.tagName === 'INPUT' && el.type === 'text') {
                    state[name] = { Text: el.value };
                } else if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                    state[name] = { Checked: el.checked };
                } else if (el.tagName === 'INPUT' && el.type === 'radio') {
                    state[name] = { Checked: el.checked };
                } else if (el.tagName === 'SELECT') {
                    state[name] = { SelectedItem: el.value };
                }
            });
            
            // Show loading
            document.getElementById('outputContent').innerHTML = '<span style="color:#999;">Executing ' + eventName + '...</span>';
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'execute_gui_event',
                    code: code,
                    event: eventName,
                    state: JSON.stringify(state)
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    let output = escapeHtml(cleanOutput(data.output));
                    document.getElementById('outputContent').innerHTML = `<div class="output-success">✓ ${eventName} Executed</div><pre>${output}</pre>`;
                    updateGUIPreview(data.output);
                } else {
                    document.getElementById('outputContent').innerHTML = `<div class="output-error">Error: ${escapeHtml(data.message)}</div>`;
                }
            });
        }

        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        // Run GUI demo to show expected behavior
        function runGUIDemo() {
            if (!currentProblem || !currentProblem.id) return;
            
            const demoBtn = document.getElementById('demoBtn');
            if (demoBtn && demoBtn.disabled) {
                return; // Don't run if button is disabled
            }
            
            const previewLbl = document.getElementById('preview-lbl');
            const previewTxt = document.getElementById('preview-txt');
            const previewChk = document.getElementById('preview-chk');
            const previewBtn = document.getElementById('preview-btn');
            
            // Don't reset - show current state from code execution
            // This way demo just highlights what already happened
            
            // Show notification that demo is showing the result
            const outputContent = document.getElementById('outputContent');
            const currentHtml = outputContent.innerHTML;
            
            // Add demo notification at the top
            if (currentHtml && !currentHtml.includes('Demo is now showing')) {
                outputContent.innerHTML = '<div class="validation-result validation-success" style="background: rgba(206, 145, 120, 0.1); border-color: var(--warning); color: var(--warning);">💡 Demo is now showing the result of your successful code execution!</div><hr style="border-color: #454545; margin: 10px 0;">' + currentHtml;
            }
        }
        
        // Modal helpers
        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('active');
        }
        
        function goToNextProblem() {
            closeSuccessModal();
            if (!currentTopic || !currentProblem) return;
            const topic = topics[currentTopic];
            if (!topic || !topic.problems) return;
            
            const currentIndex = topic.problems.findIndex(p => p.id === currentProblem.id);
            if (currentIndex !== -1 && currentIndex + 1 < topic.problems.length) {
                const nextProb = topic.problems[currentIndex + 1];
                selectProblem(currentTopic, nextProb.id);
            } else {
                // Find next topic if available
                const topicKeys = Object.keys(topics);
                const currentTopicIdx = topicKeys.indexOf(currentTopic);
                if (currentTopicIdx !== -1 && currentTopicIdx + 1 < topicKeys.length) {
                    const nextTopicKey = topicKeys[currentTopicIdx + 1];
                    selectTopic(nextTopicKey);
                } else {
                    showCustomAlert('🎉 Congratulations! You have completed all problems in this curriculum!');
                }
            }
        }
        
        // ── Clear Output ──
        function clearOutput() {
            document.getElementById('outputContent').innerHTML = 'Ready to execute...';
        }
        
        // ── Validate Code (AJAX to backend) ──
        function validateCode(retryCount = 0) {
            if (!currentTopic || !currentProblem) {
                document.getElementById('outputContent').innerHTML = `<div class="output-error">No topic or problem selected.</div>`;
                return;
            }
            const code = editor.getValue();
            if (code.trim() === '') {
                document.getElementById('outputContent').innerHTML = `<div class="output-error">Please enter some code before validating.</div>`;
                return;
            }
            
            showVicenteChecking(retryCount > 0 ? `AI is busy. Retrying automatically (${retryCount}/2)...` : 'Prof. Vicente is validating your VB.NET code & rules...');

            if (retryCount > 0) {
                document.getElementById('outputContent').innerHTML = `<span style="color:#ffb703;">AI checker is busy. Retrying automatically (${retryCount}/2)...</span>`;
            } else {
                document.getElementById('outputContent').innerHTML = '<span style="color:#999;">Validating...</span>';
            }
            
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=validate_code&topic=${encodeURIComponent(currentTopic)}&problem_id=${encodeURIComponent(currentProblem.id)}&code=${encodeURIComponent(code)}`
            })
            .then(r => {
                if (!r.ok) throw new Error('Network response error: ' + r.status);
                return r.json();
            })
            .then(data => {
                if (data.success) {
                    showVicenteSuccess('✓ Great job! Your code syntax and rules passed Prof. Vicente\'s check!');
                    document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-success">${data.message}</div>`;
                } else {
                    if (data.message && data.message.includes('temporarily unavailable') && retryCount < 2) {
                        setTimeout(() => validateCode(retryCount + 1), 1000);
                        return;
                    }
                    hideVicenteChecking();
                    document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-error">${data.message}</div>`;
                }
            })
            .catch(err => {
                hideVicenteChecking();
                document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;
            });
        }
        
        // ── Save Code + Unlock Next Problem ──
        function saveCode() {
            if (!currentProblem) return;
            const code = editor.getValue();
            const problemId = currentProblem.id;
            
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=save_code&problem_id=${encodeURIComponent(problemId)}&code=${encodeURIComponent(code)}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.ok) {
                    // Update in-memory completion state immediately
                    completedProblems[problemId] = code;
                    
                    // Re-render the topic sidebar to reflect new unlocks
                    refreshTopicsSidebar();
                    
                    // Re-render the problems list for the current topic
                    if (currentTopic) {
                        refreshProblemsList(currentTopic);
                    }
                    
                    console.log('✓ Code saved and next problem unlocked!');
                } else {
                    console.error('Save failed:', data.message);
                }
            })
            .catch(err => {
                console.error('Save error:', err);
            });
        }
        
        // Re-render the topics sidebar to update lock/unlock states
        function refreshTopicsSidebar() {
            const container = document.getElementById('topicsContainer');
            container.innerHTML = '';
            for (const [key, topic] of Object.entries(topics)) {
                const btn = document.createElement('button');
                btn.className = 'topic-btn';
                
                if (isTopicUnlocked(key)) {
                    btn.innerHTML = `<strong>${topic.title}</strong><br><small style="color:#999;">${topic.difficulty}</small>`;
                    btn.onclick = () => selectTopic(key);
                    if (key === currentTopic) btn.classList.add('active');
                    
                    // Show checkmark if all problems completed
                    const allDone = topic.problems.every(p => completedProblems[p.id]);
                    if (allDone) {
                        btn.innerHTML = `<i class="fas fa-check-circle" style="color:var(--success);margin-right:5px;"></i><strong>${topic.title}</strong><br><small style="color:var(--success);">Completed</small>`;
                    }
                } else {
                    btn.className += ' locked-item';
                    btn.innerHTML = `<i class="fas fa-lock" style="margin-right:5px;"></i> <strong>${topic.title}</strong><br><small style="color:#999;">Locked</small>`;
                    btn.onclick = () => showCustomAlert('Please complete all problems in the previous topic first!');
                }
                
                container.appendChild(btn);
            }
        }
        
        // Re-render problems list for a given topic
        function refreshProblemsList(topicKey) {
            const topic = topics[topicKey];
            if (!topic) return;
            
            const problemsList = document.getElementById('problemsList');
            problemsList.innerHTML = '';
            
            topic.problems.forEach((problem, idx) => {
                const item = document.createElement('div');
                item.className = 'problem-item';
                
                if (completedProblems[problem.id]) {
                    item.className += ' completed-problem';
                    item.innerHTML = `<i class="fas fa-check-circle" style="margin-right:5px;"></i> ${problem.title}`;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                    if (currentProblem && currentProblem.id === problem.id) item.classList.add('active');
                } else if (isProblemUnlocked(topicKey, problem.id)) {
                    item.textContent = problem.title;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                    if (currentProblem && currentProblem.id === problem.id) item.classList.add('active');
                } else {
                    item.className += ' locked-item';
                    item.innerHTML = `<i class="fas fa-lock" style="margin-right:5px; font-size:10px;"></i> ${problem.title}`;
                    item.onclick = () => showCustomAlert('Please complete the previous problem first!');
                }
                
                problemsList.appendChild(item);
            });
        }
        
        // ── Prof. Vicente Checking Overlay Functions ──
        function showVicenteChecking(msg = 'Please wait while I analyze your code and output...') {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            const img = document.getElementById('vicenteCheckingImg');
            const title = document.getElementById('vicenteCheckingTitle');
            const text = document.getElementById('vicenteCheckingText');
            if (overlay && img && title && text) {
                img.src = '/capstone/assets/characters/char_thinking.png';
                title.innerHTML = '<span>🔍</span> Prof. Vicente is checking...';
                text.innerHTML = msg;
                overlay.classList.add('active');
            }
        }

        function showVicenteSuccess(msg = 'Great job! Prof. Vicente approved your code!') {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            const img = document.getElementById('vicenteCheckingImg');
            const title = document.getElementById('vicenteCheckingTitle');
            const text = document.getElementById('vicenteCheckingText');
            if (overlay && img && title && text) {
                img.src = '/capstone/assets/characters/char_waving.png';
                title.innerHTML = '<span>🎉</span> Prof. Vicente is happy!';
                text.innerHTML = msg;
                overlay.classList.add('active');
                setTimeout(() => {
                    overlay.classList.remove('active');
                }, 1800);
            }
        }

        function hideVicenteChecking() {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            if (overlay) {
                overlay.classList.remove('active');
            }
        }

        function closeVicenteChecking(e) {
            if (e.target === document.getElementById('vicenteCheckingOverlay')) {
                hideVicenteChecking();
            }
        }

        // ── Hint System (Prof. Vicente Comic Popup) ──
        function toggleHint() {
            if (!currentProblem || !currentProblem.hints) {
                showCustomAlert('No hint available for this problem.');
                return;
            }
            showHintComic(currentProblem.hints);
        }
        
        function showHintComic(hintText) {
            document.getElementById('hintComicText').innerHTML = hintText;
            document.getElementById('hintComicOverlay').classList.add('active');
        }
        
        function hideHintComic() {
            document.getElementById('hintComicOverlay').classList.remove('active');
        }
        
        function closeHintComic(event) {
            // Close only if clicking the overlay background, not the content
            if (event.target === document.getElementById('hintComicOverlay')) {
                hideHintComic();
            }
        }
        
        // ── Developer / Test Functions ──
        function toggleDevMode() {
            window.devMode = !window.devMode;
            const btn = document.getElementById('devModeBtn');
            if (window.devMode) {
                btn.innerHTML = '🛠️ Dev Mode: ON';
                btn.style.background = '#10b981'; // Green
                showCustomAlert('Dev Mode Enabled. You can now copy/paste freely.');
            } else {
                btn.innerHTML = '🛠️ Dev Mode: OFF';
                btn.style.background = '#5A5980'; // Default gray-purple
                showCustomAlert('Dev Mode Disabled. Copy/paste is restricted again.');
            }
        }
        
        function resetCode() {
            if (!currentProblem) {
                showCustomAlert('Please select a problem first.');
                return;
            }
            
            // Optimistic Instant Reset
            editor.setValue(currentProblem.starter_code);
            editor.setOption("readOnly", false); // Unlock editor if it was in review mode
            
            // Clear the output panel
            const outputContent = document.getElementById('outputContent');
            if (outputContent) {
                outputContent.innerHTML = 'Ready to execute...';
            }
            
            // Delete from backend in the background
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=reset_code&problem_id=${encodeURIComponent(currentProblem.id)}`
            })
            .then(r => r.json())
            .then(data => {
                // Remove from completion state
                if (completedProblems[currentProblem.id]) {
                    delete completedProblems[currentProblem.id];
                    // Re-render UI to enforce locks
                    refreshTopicsSidebar();
                    if (currentTopic) {
                        refreshProblemsList(currentTopic);
                    }
                }
            })
            .catch(err => {
                console.error('Reset error:', err);
            });
        }
        
        // Initialize on load
        initializeUI();
        
        // Check for active session upon reload (Anti-escape feature)
        setTimeout(() => {
            const activeProblemId = sessionStorage.getItem('sim_activeProblem');
            const activeTopicKey = sessionStorage.getItem('sim_activeTopic');
            
            if (activeProblemId && activeTopicKey) {
                // If the problem was already completed in another tab or earlier, unlock it
                if (completedProblems[activeProblemId]) {
                    sessionStorage.removeItem('sim_activeProblem');
                    sessionStorage.removeItem('sim_activeTopic');
                    sessionStorage.removeItem('sim_activeTimer');
                } else {
                    // Restore timer
                    codingSeconds = parseInt(sessionStorage.getItem('sim_activeTimer')) || 0;
                    
                    // Select topic and problem to recreate the state
                    selectTopic(activeTopicKey);
                    selectProblem(activeTopicKey, activeProblemId);
                    
                    // Alert the user that they can't escape
                    showCustomAlert('You reloaded the page during an active simulation. You have been placed back into the problem where you left off.');
                    
                    // Auto start coding in restore mode
                    startCoding(true);
                    return;
                }
            }

            // Check URL parameters if no active session is loaded
            const urlParams = new URLSearchParams(window.location.search);
            const urlTopic = urlParams.get('topic');
            const urlProblem = urlParams.get('problem');
            
            if (urlTopic && urlProblem && topics[urlTopic]) {
                const problemExists = topics[urlTopic].problems.some(p => p.id === urlProblem);
                if (problemExists) {
                    selectTopic(urlTopic);
                    selectProblem(urlTopic, urlProblem);
                    return;
                }
            }

            // Default fallback: select the first topic on load if nothing is selected
            const firstTopicKey = Object.keys(topics)[0];
            if (firstTopicKey) {
                selectTopic(firstTopicKey);
            }
        }, 300); // Slight delay to ensure UI is ready
    