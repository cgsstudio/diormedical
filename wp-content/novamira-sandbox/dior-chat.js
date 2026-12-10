(() => {
  'use strict';
  const esc = (value) => String(value ?? '');
  const formatSize = (bytes) => {
    const n = Number(bytes || 0);
    if (n < 1024) return n + ' B';
    if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
    return (n / 1048576).toFixed(1) + ' MB';
  };
  const formatDate = (value) => {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
  };
  function init(root) {
    if (root.dataset.chatReady === '1') return;
    root.dataset.chatReady = '1';
    const role = root.dataset.role;
    const ajax = root.dataset.ajax;
    const nonce = root.dataset.nonce;
    const list = root.querySelector('.dior-chat-contact-list');
    const count = root.querySelector('.dior-chat-count');
    const empty = root.querySelector('.dior-chat-empty-list');
    const messages = root.querySelector('.dior-chat-messages');
    const form = root.querySelector('.dior-chat-compose');
    const input = form.querySelector('textarea');
    const send = form.querySelector('.dior-chat-send');
    const attach = form.querySelector('.dior-chat-attach');
    const fileInput = form.querySelector('.dior-chat-file-input');
    const conversationField = form.querySelector('[name="conversation_id"]');
    const feedback = root.querySelector('.dior-chat-feedback');
    const newButton = root.querySelector('.dior-chat-new');
    const modal = root.querySelector('.dior-chat-modal');
    const doctorSelect = root.querySelector('.dior-chat-doctor-select');
    let conversations = [];
    let activeId = 0;
    let polling = false;

    const request = async (action, data = {}) => {
      const body = new URLSearchParams({ action: 'dior_chat_' + action, nonce, ...data });
      const response = await fetch(ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
      const json = await response.json();
      if (!json.success) throw new Error(json.data?.message || 'The request could not be completed.');
      return json.data || {};
    };
    const setFeedback = (text, isError = false) => {
      feedback.textContent = text || '';
      feedback.classList.toggle('is-error', !!isError);
    };
    const getActive = () => conversations.find((item) => Number(item.id) === Number(activeId));
    const setComposer = (enabled) => {
      input.disabled = !enabled;
      send.disabled = !enabled;
      attach.disabled = !enabled;
      conversationField.value = enabled ? String(activeId) : '';
    };

    function renderList() {
      list.replaceChildren();
      list.hidden = conversations.length === 0;
      count.textContent = String(conversations.length);
      empty.hidden = conversations.length > 0;
      if (newButton) newButton.hidden = role !== 'patient' || !conversations.length;
      conversations.forEach((item) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dior-chat-contact' + (Number(item.id) === Number(activeId) ? ' is-active' : '');
        button.dataset.conversationId = String(item.id);
        const avatar = document.createElement('span');
        avatar.className = 'dior-chat-avatar';
        if (item.contact_avatar) {
          const image = document.createElement('img');
          image.src = item.contact_avatar;
          image.alt = '';
          image.loading = 'lazy';
          avatar.append(image);
        } else {
          avatar.textContent = (item.contact_name || 'D').trim().charAt(0).toUpperCase();
        }
        const copy = document.createElement('span');
        copy.className = 'dior-chat-contact-copy';
        const name = document.createElement('strong');
        name.textContent = esc(item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor'));
        const meta = document.createElement('small');
        const appt = item.latest_appointment;
        meta.textContent = appt ? [appt.appt_date, appt.appt_time].filter(Boolean).join(' · ') : 'Assigned care team';
        const preview = document.createElement('em');
        preview.textContent = esc(item.last_message || 'Start a conversation');
        copy.append(name, meta, preview);
        if (item.has_unread) {
          const unread = document.createElement('span');
          unread.className = 'dior-chat-unread-dot';
          unread.setAttribute('aria-label', 'Unread message');
          unread.title = 'Unread message';
          button.append(unread);
        }
        const arrow = document.createElement('span');
        arrow.className = 'dior-chat-contact-arrow';
        arrow.textContent = '›';
        button.append(avatar, copy, arrow);
        button.addEventListener('click', () => openConversation(Number(item.id)));
        list.append(button);
      });
    }

    function renderMessages(rows) {
      messages.replaceChildren();
      if (!rows.length) {
        const welcome = document.createElement('div');
        welcome.className = 'dior-chat-welcome';
        const icon = document.createElement('i');
        icon.className = 'far fa-comment-dots';
        const strong = document.createElement('strong');
        strong.textContent = 'No messages yet';
        const p = document.createElement('p');
        p.textContent = 'Send a message to start the conversation.';
        welcome.append(icon, strong, p);
        messages.append(welcome);
        return;
      }
      rows.forEach((item) => {
        const own = Number(item.sender_user_id) === Number(root.dataset.userId);
        const deleted = !!item.deleted_at;
        const bubble = document.createElement('article');
        bubble.className = 'dior-chat-bubble' + (own ? ' is-own' : '') + (deleted ? ' is-deleted' : '');
        bubble.dataset.messageId = String(item.id);
        if (item.message_type === 'file' && item.attachment_id && !deleted) {
          const file = document.createElement('a');
          file.className = 'dior-chat-file-card';
          file.href = item.download_url || '#';
          file.setAttribute('download', '');
          const icon = document.createElement('i');
          icon.className = 'far fa-file-lines';
          const details = document.createElement('span');
          const filename = document.createElement('strong');
          filename.textContent = esc(item.original_name || 'Shared document');
          const size = document.createElement('small');
          size.textContent = formatSize(item.file_size);
          details.append(filename, size);
          const download = document.createElement('i');
          download.className = 'fas fa-download';
          file.append(icon, details, download);
          bubble.append(file);
        } else {
          const p = document.createElement('p');
          p.textContent = esc(item.message || '');
          bubble.append(p);
        }
        const time = document.createElement('time');
        time.textContent = formatDate(item.created_at) + (item.edited_at && !deleted ? ' · edited' : '');
        bubble.append(time);
        if (own && !deleted) {
          const actions = document.createElement('div');
          actions.className = 'dior-chat-message-actions';
          if (item.message_type !== 'file') {
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.textContent = 'Edit';
            edit.dataset.action = 'edit';
            edit.dataset.messageId = String(item.id);
            actions.append(edit);
          }
          const remove = document.createElement('button');
          remove.type = 'button';
          remove.textContent = 'Delete';
          remove.dataset.action = 'delete';
          remove.dataset.messageId = String(item.id);
          actions.append(remove);
          bubble.append(actions);
        }
        messages.append(bubble);
      });
      messages.scrollTop = messages.scrollHeight;
    }

    async function loadMessages(silent = false) {
      if (!activeId) return;
      const requestedId = activeId;
      if (!silent) {
        messages.innerHTML = '<div class="dior-chat-loading">Loading conversation…</div>';
      }
      try {
        const data = await request('get', { conversation_id: requestedId });
        if (Number(activeId) !== Number(requestedId)) return;
        renderMessages(data.messages || []);
      } catch (error) {
        if (!silent) {
          messages.innerHTML = '';
          const note = document.createElement('div');
          note.className = 'dior-chat-error';
          note.textContent = error.message;
          messages.append(note);
        }
      }
    }

    async function openConversation(id) {
      activeId = Number(id);
      const item = getActive();
      if (!item) return;
      item.has_unread = false;
      renderList();
      root.querySelectorAll('.dior-chat-contact').forEach((button) => button.classList.toggle('is-active', Number(button.dataset.conversationId) === activeId));
      root.querySelector('.dior-chat-current-name').textContent = item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor');
      root.querySelector('.dior-chat-current-meta').textContent = item.latest_appointment ? [item.latest_appointment.appt_date, item.latest_appointment.appt_time, item.latest_appointment.status].filter(Boolean).join(' · ') : 'Assigned care team';
      setComposer(true);
      setFeedback('');
      await loadMessages(false);
    }

    async function refreshList() {
      if (polling) return;
      polling = true;
      try {
        const data = await request('list');
        conversations = data.conversations || [];
        if (doctorSelect) {
          const previous = doctorSelect.value;
          doctorSelect.replaceChildren(new Option('Select doctor', ''));
          (data.available_doctors || []).forEach((doctor) => doctorSelect.add(new Option(doctor.name, String(doctor.id))));
          if (previous) doctorSelect.value = previous;
        }
        if (!conversations.some((item) => Number(item.id) === Number(activeId))) activeId = 0;
        renderList();
        if (!activeId && conversations.length) await openConversation(Number(conversations[0].id));
        if (!conversations.length) {
          setComposer(false);
          root.querySelector('.dior-chat-current-name').textContent = role === 'doctor' ? 'No patient selected' : 'No doctor assigned';
          root.querySelector('.dior-chat-current-meta').textContent = '';
          messages.innerHTML = '<div class="dior-chat-welcome"><i class="far fa-comments"></i><strong>No conversations yet</strong><p>' + (role === 'doctor' ? 'Patients will appear here when an appointment or assignment is available.' : 'Your doctor must be assigned before you can start a conversation.') + '</p></div>';
        }
      } catch (error) {
        if (!conversations.length) {
          list.textContent = error.message;
          empty.hidden = true;
        }
      } finally {
        polling = false;
      }
    }

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = input.value.trim();
      if (!activeId || !message) return;
      send.disabled = true;
      setFeedback('Sending…');
      try {
        await request('send', { conversation_id: String(activeId), message });
        input.value = '';
        setFeedback('Message sent.');
        await loadMessages(true);
        await refreshList();
      } catch (error) {
        setFeedback(error.message, true);
      } finally {
        send.disabled = !activeId;
        input.focus();
      }
    });

    messages.addEventListener('click', async (event) => {
      const button = event.target.closest('[data-action]');
      if (!button || !activeId) return;
      const id = button.dataset.messageId;
      const action = button.dataset.action;
      const bubble = button.closest('.dior-chat-bubble');
      if (action === 'edit') {
        const oldText = bubble?.querySelector('p')?.textContent || '';
        const updated = window.prompt('Edit your message:', oldText);
        if (updated === null || !updated.trim() || updated.trim() === oldText) return;
        button.disabled = true;
        try {
          await request('edit', { conversation_id: String(activeId), message_id: id, message: updated.trim() });
          setFeedback('Message updated.');
          await loadMessages(true);
        } catch (error) { setFeedback(error.message, true); }
        finally { button.disabled = false; }
      } else if (action === 'delete' && window.confirm('Delete this message? The conversation history will show a deleted-message notice.')) {
        button.disabled = true;
        try {
          await request('delete', { conversation_id: String(activeId), message_id: id });
          setFeedback('Message deleted.');
          await loadMessages(true);
        } catch (error) { setFeedback(error.message, true); }
        finally { button.disabled = false; }
      }
    });

    attach.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', async () => {
      if (!fileInput.files || !fileInput.files[0] || !activeId) return;
      const file = fileInput.files[0];
      if (file.size > 10 * 1024 * 1024) {
        setFeedback('File must be smaller than 10 MB.', true);
        fileInput.value = '';
        return;
      }
      const body = new FormData();
      body.append('action', 'dior_chat_upload');
      body.append('nonce', nonce);
      body.append('conversation_id', String(activeId));
      body.append('chat_file', file);
      attach.disabled = true;
      setFeedback('Uploading document…');
      try {
        const response = await fetch(ajax, { method: 'POST', credentials: 'same-origin', body });
        const result = await response.json();
        if (!result.success) throw new Error(result.data?.message || 'Document upload failed.');
        setFeedback('Document shared.');
        await loadMessages(true);
        await refreshList();
      } catch (error) { setFeedback(error.message, true); }
      finally { attach.disabled = !activeId; fileInput.value = ''; }
    });

    if (newButton && modal) {
      const closeModal = () => { modal.hidden = true; };
      newButton.addEventListener('click', () => {
        if (!doctorSelect || !doctorSelect.options.length || doctorSelect.options.length <= 1) {
          setFeedback('No doctor is currently assigned to your account.', true);
          return;
        }
        modal.hidden = false;
      });
      modal.querySelector('.dior-chat-modal-close').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-cancel').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-backdrop').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-start').addEventListener('click', async () => {
        const doctorId = doctorSelect.value;
        if (!doctorId) { setFeedback('Select a doctor first.', true); return; }
        try {
          const result = await request('start', { doctor_id: doctorId });
          closeModal();
          await refreshList();
          await openConversation(Number(result.conversation_id));
        } catch (error) { setFeedback(error.message, true); }
      });
    }

    setComposer(false);
    refreshList();
    const messageTimer = window.setInterval(() => { if (activeId && !document.hidden) loadMessages(true); }, 5000);
    const listTimer = window.setInterval(() => { if (!document.hidden) refreshList(); }, 20000);
    root.addEventListener('dior-chat-destroy', () => { clearInterval(messageTimer); clearInterval(listTimer); }, { once: true });
  }

  function boot() { document.querySelectorAll('.dior-chat-page').forEach(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-tab="chat"],[data-tab="doc-chat"]')) window.setTimeout(boot, 100);
  });
})();