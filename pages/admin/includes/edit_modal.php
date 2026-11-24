<!-- ══ Edit User Modal ══ -->
<div id="editModal" style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center">
  <!-- Backdrop -->
  <div id="editBackdrop" style="position:absolute;inset:0;background:rgba(0,0,0,.45);backdrop-filter:blur(2px)"></div>
  <!-- Dialog -->
  <div
    style="position:relative;background:#fff;border-radius:16px;width:100%;max-width:480px;max-height:calc(100vh - 2rem);overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.2);animation:slideUp .25s ease;margin:1rem">
    <!-- Header -->
    <div
      style="padding:1.2rem 1.5rem;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between">
      <div style="display:flex;align-items:center;gap:.6rem">
        <div
          style="width:34px;height:34px;background:#F3F0FF;border-radius:9px;display:flex;align-items:center;justify-content:center">
          <i class="fas fa-user-edit" style="color:#6A5AE0;font-size:.9rem"></i>
        </div>
        <div>
          <div style="font-weight:700;font-size:.95rem;color:#1a1a2e">Edit User</div>
          <div id="editModalSubtitle" style="font-size:.72rem;color:#9ca3af"></div>
        </div>
      </div>
      <button onclick="closeEditModal()"
        style="width:30px;height:30px;border:none;background:#f3f4f6;border-radius:7px;cursor:pointer;font-size:.85rem;color:#6b7280;display:flex;align-items:center;justify-content:center">✕</button>
    </div>

    <!-- Flash inside modal -->
    <div id="modalFlash"
      style="display:none;margin:1rem 1.5rem 0;padding:.6rem .9rem;border-radius:8px;font-size:.82rem;align-items:center;gap:.5rem">
    </div>

    <!-- Loading state -->
    <div id="modalLoading" style="padding:3rem;text-align:center;color:#9ca3af">
      <i class="fas fa-circle-notch fa-spin" style="font-size:1.4rem;margin-bottom:.6rem;display:block"></i>
      Loading user data...
    </div>

    <!-- ── Main edit form (name / username / password) ── -->
    <form id="editForm" novalidate style="display:none" onsubmit="submitEditForm(event)">
      <input type="hidden" name="id" id="edit_id">
      <div style="padding:1.25rem 1.5rem;display:flex;flex-direction:column;gap:.9rem">

        <!-- Full Name -->
        <div>
          <label
            style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">Full
            Name</label>
          <input type="text" name="fullname" id="edit_fullname" required
            style="width:100%;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;transition:border-color .2s"
            onfocus="this.style.borderColor='#6A5AE0'" onblur="this.style.borderColor='#e5e7eb'">
        </div>

        <!-- Username -->
        <div>
          <label
            style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">Username</label>
          <input type="text" name="username" id="edit_username" required
            style="width:100%;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;transition:border-color .2s"
            onfocus="this.style.borderColor='#6A5AE0'" onblur="this.style.borderColor='#e5e7eb'">
        </div>

        <!-- Password -->
        <div>
          <label
            style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">New
            Password <span style="font-weight:400;color:#9ca3af;text-transform:none;font-size:.7rem">(leave blank to
              keep current)</span></label>
          <div style="position:relative">
            <input type="password" name="password" id="edit_password"
              placeholder="Min 8 chars, uppercase, lowercase, number"
              style="width:100%;padding:.6rem 2.5rem .6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa"
              onfocus="this.style.borderColor='#6A5AE0'" onblur="this.style.borderColor='#e5e7eb'">
            <button type="button" onclick="toggleEditPw()"
              style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;font-size:.85rem">
              <i class="fas fa-eye" id="editPwIcon"></i>
            </button>
          </div>
          <small style="font-size:0.72rem;color:#6b7280;margin-top:3px;display:block;">Must be at least 8 characters with uppercase, lowercase, and a number</small>
        </div>

        <!-- Student-only fields -->
        <div id="studentFields" style="display:none;flex-direction:column;gap:.9rem">
          <div>
            <label
              style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">Student
              Number (12 digits)</label>
            <input type="text" name="student_number" id="edit_student_number" maxlength="12"
              inputmode="numeric"
              style="width:100%;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa"
              onfocus="this.style.borderColor='#6A5AE0'" onblur="this.style.borderColor='#e5e7eb'">
          </div>
          <div>
            <label for="edit_grade_level"
              style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">Grade Level</label>
            <select name="grade_level" id="edit_grade_level"
              style="width:100%;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;cursor:pointer">
              <option value="">-- Select Grade Level --</option>
              <option value="7">Grade 7</option>
              <option value="8">Grade 8</option>
              <option value="9">Grade 9</option>
              <option value="10">Grade 10</option>
            </select>
          </div>
          <div>
            <label
              style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem">Section</label>
            <select name="grade_section" id="edit_grade_section"
              style="width:100%;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;cursor:pointer">
              <option value="">-- Select Section --</option>
              <?php
              $resSec = $conn->query("SELECT name FROM sections ORDER BY name");
              if ($resSec) {
                while ($sRow = $resSec->fetch_assoc()) {
                  echo '<option value="' . htmlspecialchars($sRow['name']) . '">' . htmlspecialchars($sRow['name']) . '</option>';
                }
              }
              ?>
            </select>
          </div>
        </div>

        <!-- ── Email row — shown for teachers only, separate update ── -->
        <div id="emailSection" style="display:none;flex-direction:column;gap:.5rem;border-top:1px solid #f3f4f6;padding-top:.9rem;margin-top:.1rem">
          <label style="display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em">Email Address
            <span style="font-weight:400;color:#9ca3af;text-transform:none;font-size:.7rem">(saved separately)</span>
          </label>
          <div style="display:flex;gap:.5rem;align-items:center">
            <input type="email" id="edit_email_field"
              style="flex:1;padding:.6rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;transition:border-color .2s"
              onfocus="this.style.borderColor='#6A5AE0'" onblur="this.style.borderColor='#e5e7eb'"
              placeholder="teacher@example.com">
            <button type="button" id="saveEmailBtn" onclick="submitEmailChange()"
              style="padding:.6rem 1rem;border:none;border-radius:9px;background:#6A5AE0;color:#fff;font-size:.82rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;white-space:nowrap;display:flex;align-items:center;gap:.35rem">
              <i class="fas fa-envelope"></i> Update Email
            </button>
          </div>
          <div id="emailFlash" style="display:none;font-size:.78rem;padding:.4rem .7rem;border-radius:7px;margin-top:.1rem"></div>
        </div>

      </div>

      <!-- Footer -->
      <div style="padding:1rem 1.5rem;border-top:1px solid #f3f4f6;display:flex;gap:.75rem;justify-content:flex-end">
        <button type="button" onclick="closeEditModal()"
          style="padding:.6rem 1.25rem;border:1.5px solid #e5e7eb;border-radius:9px;background:#fff;font-size:.85rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;color:#374151">
          Cancel
        </button>
        <button type="submit" id="editSubmitBtn"
          style="padding:.6rem 1.4rem;border:none;border-radius:9px;background:linear-gradient(135deg, #6A5AE0, #4F8CFF);color:#fff;font-size:.85rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;display:flex;align-items:center;gap:.4rem">
          <i class="fas fa-save"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<style>
  @keyframes slideUp {
    from {
      opacity: 0;
      transform: translateY(16px)
    }

    to {
      opacity: 1;
      transform: translateY(0)
    }
  }
</style>

<script>
  const BASE_URL = '<?= BASE_URL ?>';

  // Stored original email so we can tell if it changed
  let _editOriginalEmail = '';
  let _editUserId = 0;
  let _editUserRole = '';

  function openEditModal(userId) {
    const modal = document.getElementById('editModal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    // Reset state
    document.getElementById('modalLoading').style.display = 'block';
    document.getElementById('editForm').style.display = 'none';
    document.getElementById('modalFlash').style.display = 'none';
    document.getElementById('emailFlash').style.display = 'none';
    document.getElementById('edit_password').value = '';

    // Fetch user data
    fetch(BASE_URL + 'handlers/get_user.php?id=' + userId)
      .then(r => r.json())
      .then(data => {
        if (data.error) { showModalFlash(data.error, 'error'); return; }

        _editUserId = data.id;
        _editUserRole = data.role;
        _editOriginalEmail = data.email || '';

        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_fullname').value = data.fullname;
        document.getElementById('edit_username').value = data.username;
        document.getElementById('editModalSubtitle').textContent =
          data.role.charAt(0).toUpperCase() + data.role.slice(1) + ' — ID #' + data.id;

        // Email section: show for all roles but label it separately
        const emailSection = document.getElementById('emailSection');
        emailSection.style.display = 'flex';
        document.getElementById('edit_email_field').value = data.email || '';

        // Student-only fields
        const sf = document.getElementById('studentFields');
        const sInputs = sf.querySelectorAll('input, select');
        if (data.role === 'student') {
          sf.style.display = 'flex';
          sInputs.forEach(el => el.disabled = false);
          document.getElementById('edit_student_number').value = data.student_number || '';
          const gradeMatch = (data.grade_section || '').match(/^Grade\s+(7|8|9|10)(?:\s*-|$)/i);
          document.getElementById('edit_grade_level').value = gradeMatch ? gradeMatch[1] : '';
          document.getElementById('edit_grade_section').value = (data.grade_section || '').replace(/^Grade\s+(?:7|8|9|10)(?:\s*-\s*|$)/i, '');
        } else {
          sf.style.display = 'none';
          sInputs.forEach(el => el.disabled = true);
        }

        document.getElementById('modalLoading').style.display = 'none';
        document.getElementById('editForm').style.display = 'flex';
        document.getElementById('editForm').style.flexDirection = 'column';
        document.getElementById('edit_fullname').focus();
      })
      .catch((err) => {
        console.error('Fetch user error:', err);
        showModalFlash('Failed to load user data', 'error');
      });
  }

  function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
    document.body.style.overflow = '';
  }

  // ── Save main fields (name, username, password, student fields) ──
  function submitEditForm(e) {
    e.preventDefault();

    const fullname = document.getElementById('edit_fullname').value.trim();
    const username = document.getElementById('edit_username').value.trim();
    if (!fullname) {
      showModalFlash('Full name cannot be empty.', 'error');
      return;
    }
    if (!username) {
      showModalFlash('Username cannot be empty.', 'error');
      return;
    }

    if (document.getElementById('studentFields').style.display !== 'none') {
      const sn = document.getElementById('edit_student_number').value.trim();
      if (!/^\d{12}$/.test(sn)) {
        showModalFlash('Student number must contain exactly 12 digits.', 'error');
        return;
      }
      if (!document.getElementById('edit_grade_level').value) {
        showModalFlash('Please select the student’s grade level.', 'error');
        return;
      }
    }

    const pw = document.getElementById('edit_password').value;
    if (pw && (pw.length < 8 || !/[A-Z]/.test(pw) || !/[a-z]/.test(pw) || !/[0-9]/.test(pw))) {
      showModalFlash('Password must be at least 8 characters long and contain uppercase, lowercase, and a number', 'error');
      return;
    }

    const btn = document.getElementById('editSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving...';

    const form = document.getElementById('editForm');
    const fd = new FormData(form);

    fetch(BASE_URL + 'pages/admin/update_user.php', {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    })
      .then(async r => {
        const text = await r.text();
        try {
          return JSON.parse(text);
        } catch (jsonErr) {
          console.error('Non-JSON server response:', text);
          throw new Error('Server returned invalid response');
        }
      })
      .then(data => {
        if (data.success) {
          showModalFlash(data.message || 'Saved successfully', 'success');
          setTimeout(() => { closeEditModal(); location.reload(); }, 1000);
        } else {
          showModalFlash(data.message || 'An error occurred', 'error');
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        }
      })
      .catch((err) => {
        console.error('Save error:', err);
        showModalFlash('Error saving changes: ' + (err.message || 'Network error'), 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
      });
  }

  // ── Save email separately ──
  function submitEmailChange() {
    const newEmail = document.getElementById('edit_email_field').value.trim();
    const btn = document.getElementById('saveEmailBtn');
    const flash = document.getElementById('emailFlash');

    if (!newEmail) {
      showEmailFlash('Please enter an email address.', 'error');
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newEmail)) {
      showEmailFlash('Please enter a valid email address.', 'error');
      return;
    }
    if (newEmail.toLowerCase() === _editOriginalEmail.toLowerCase()) {
      showEmailFlash('That is already the current email — no change needed.', 'info');
      return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving...';

    const fd = new FormData();
    fd.append('id', _editUserId);
    fd.append('email', newEmail);

    fetch(BASE_URL + 'pages/admin/update_email.php', {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    })
      .then(async r => {
        const text = await r.text();
        try {
          return JSON.parse(text);
        } catch (jsonErr) {
          console.error('Non-JSON server response:', text);
          throw new Error('Server returned invalid response');
        }
      })
      .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-envelope"></i> Update Email';
        if (data.success) {
          _editOriginalEmail = newEmail; // update stored value
          showEmailFlash(data.message || 'Email updated.', 'success');
        } else {
          showEmailFlash(data.message || 'Could not update email.', 'error');
        }
      })
      .catch((err) => {
        console.error('Update email error:', err);
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-envelope"></i> Update Email';
        showEmailFlash('Error updating email: ' + (err.message || 'Network error'), 'error');
      });
  }

  function showEmailFlash(msg, type) {
    const el = document.getElementById('emailFlash');
    el.style.display = 'block';
    el.style.background = type === 'success' ? '#f0fdf4' : (type === 'info' ? '#eff6ff' : '#fef2f2');
    el.style.color = type === 'success' ? '#166534' : (type === 'info' ? '#1e40af' : '#b91c1c');
    el.style.border = type === 'success' ? '1px solid #bbf7d0' : (type === 'info' ? '1px solid #bfdbfe' : '1px solid #fecaca');
    el.textContent = msg;
  }

  function showModalFlash(msg, type) {
    const el = document.getElementById('modalFlash');
    el.style.display = 'flex';
    el.style.background = type === 'success' ? '#F3F0FF' : '#fef2f2';
    el.style.border = type === 'success' ? '1px solid #E6E9FF' : '1px solid #fecaca';
    el.style.color = type === 'success' ? '#6A5AE0' : '#b91c1c';
    el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    document.getElementById('modalLoading').style.display = 'none';
  }

  function toggleEditPw() {
    const inp = document.getElementById('edit_password');
    const icon = document.getElementById('editPwIcon');
    if (inp.type === 'password') { inp.type = 'text'; icon.className = 'fas fa-eye-slash'; }
    else { inp.type = 'password'; icon.className = 'fas fa-eye'; }
  }

  // Close on backdrop click
  document.getElementById('editBackdrop').addEventListener('click', closeEditModal);
  // Close on Escape
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });
</script>
